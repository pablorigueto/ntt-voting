<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\nttdata_voting\Database\UniqueConstraintViolationDetectorInterface;
use Drupal\nttdata_voting\Database\VotingAvailabilityLockInterface;
use Drupal\nttdata_voting\Database\VotingContentLockInterface;
use Drupal\nttdata_voting\Database\VotingSelectionLockResult;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Entity\VoteInterface;
use Drupal\nttdata_voting\Exception\DuplicateVoteException;
use Drupal\nttdata_voting\Exception\IdempotencyConflictException;
use Drupal\nttdata_voting\Exception\InvalidVotingOptionException;
use Drupal\nttdata_voting\Exception\VotingUnavailableException;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;

/**
 * Owns database locks, validation, idempotency, and vote persistence.
 */
final readonly class VoteTransactionExecutor implements VoteTransactionExecutorInterface {

  /**
   * Constructs the transaction executor.
   */
  public function __construct(
    private Connection $database,
    private VotingAvailabilityLockInterface $availabilityLock,
    private VotingContentLockInterface $contentLock,
    private EntityTypeManagerInterface $entityTypeManager,
    private VoteRepositoryInterface $voteRepository,
    private UniqueConstraintViolationDetectorInterface $violationDetector,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function execute(
    int $question_id,
    int $option_id,
    int $voter_id,
    VoteRequestContext $request_context,
  ): CastVoteOutcome {
    $transaction = $this->database->startTransaction();
    try {
      if (!$this->availabilityLock->isEnabledForVote()) {
        throw VotingUnavailableException::globallyDisabled();
      }
      $this->lockAndValidateSelection($question_id, $option_id);
      $outcome = $this->persistVote(
        $question_id,
        $option_id,
        $voter_id,
        $request_context,
      );
      $transaction->commitOrRelease();

      return $outcome;
    }
    catch (\Throwable $exception) {
      $transaction->rollBack();
      throw $exception;
    }
  }

  /**
   * Locks and reloads the selected content to avoid stale request entities.
   */
  private function lockAndValidateSelection(int $question_id, int $option_id): void {
    $lock_result = $this->contentLock->lockForVote($question_id, $option_id);
    if ($lock_result === VotingSelectionLockResult::QuestionMissing) {
      throw VotingUnavailableException::forInactiveQuestion($question_id);
    }
    if ($lock_result === VotingSelectionLockResult::OptionMissing) {
      throw InvalidVotingOptionException::forSelection($question_id, $option_id);
    }

    $question_storage = $this->entityTypeManager->getStorage('nttdata_question');
    $question_storage->resetCache([$question_id]);
    $question = $question_storage->load($question_id);
    if (!$question instanceof QuestionInterface || !$question->isActive()) {
      throw VotingUnavailableException::forInactiveQuestion($question_id);
    }

    $option_storage = $this->entityTypeManager->getStorage('nttdata_question_option');
    $option_storage->resetCache([$option_id]);
    $option = $option_storage->load($option_id);
    if (!$option instanceof QuestionOptionInterface || !$option->isActive()) {
      throw InvalidVotingOptionException::forSelection($question_id, $option_id);
    }
    if ($option->getQuestionId() !== $question_id) {
      throw InvalidVotingOptionException::forSelection($question_id, $option_id);
    }
  }

  /**
   * Persists or resolves a request while holding its voter-scoped lock.
   */
  private function persistVote(
    int $question_id,
    int $option_id,
    int $voter_id,
    VoteRequestContext $request_context,
  ): CastVoteOutcome {
    $existing_vote = $this->resolveIdempotentReplay(
      $voter_id,
      $request_context,
    );
    if ($existing_vote !== NULL) {
      return $existing_vote;
    }

    $this->guardAgainstDuplicate($question_id, $voter_id);
    $vote = $this->createVote(
      $question_id,
      $option_id,
      $voter_id,
      $request_context,
    );
    try {
      $vote->save();
    }
    catch (EntityStorageException $exception) {
      if (!$this->violationDetector->isViolation($exception)) {
        throw $exception;
      }

      $existing_vote = $this->resolveIdempotentReplay(
        $voter_id,
        $request_context,
      );
      if ($existing_vote !== NULL) {
        return $existing_vote;
      }

      if ($this->voteRepository->existsForQuestionAndVoter($question_id, $voter_id)) {
        throw DuplicateVoteException::forVoter(
          $question_id,
          $voter_id,
          $exception,
        );
      }

      throw $exception;
    }

    return CastVoteOutcome::created($vote);
  }

  /**
   * Returns an identical replay or rejects conflicting key reuse.
   */
  private function resolveIdempotentReplay(
    int $voter_id,
    VoteRequestContext $request_context,
  ): ?CastVoteOutcome {
    $existing_vote = $this->voteRepository->findByIdempotencyKey(
      $voter_id,
      $request_context->idempotencyKey,
    );
    if ($existing_vote === NULL) {
      return NULL;
    }

    if (hash_equals($existing_vote->getRequestHash(), $request_context->requestHash)) {
      return CastVoteOutcome::replayed($existing_vote);
    }

    throw IdempotencyConflictException::forReusedKey();
  }

  /**
   * Rejects a second vote before attempting persistence.
   */
  private function guardAgainstDuplicate(int $question_id, int $voter_id): void {
    if (!$this->voteRepository->existsForQuestionAndVoter($question_id, $voter_id)) {
      return;
    }

    throw DuplicateVoteException::forVoter($question_id, $voter_id);
  }

  /**
   * Creates the unsaved vote entity.
   */
  private function createVote(
    int $question_id,
    int $option_id,
    int $voter_id,
    VoteRequestContext $request_context,
  ): VoteInterface {
    $vote = $this->entityTypeManager
      ->getStorage('nttdata_vote')
      ->create([
        'question_id' => $question_id,
        'option_id' => $option_id,
        'voter_id' => $voter_id,
        'idempotency_key' => $request_context->idempotencyKey,
        'request_hash' => $request_context->requestHash,
      ]);

    if (!$vote instanceof VoteInterface) {
      throw new \LogicException('Unexpected vote storage entity.');
    }

    return $vote;
  }

}
