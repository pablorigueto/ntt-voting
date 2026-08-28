<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Entity\VoteInterface;
use Drupal\nttdata_voting\Event\VoteCastEvent;
use Drupal\nttdata_voting\Exception\VotingUnavailableException;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Validates and persists an immutable vote.
 */
final readonly class CastVoteHandler implements CastVoteHandlerInterface {

  /**
   * Constructs the handler.
   */
  public function __construct(
    private VotingAvailabilityInterface $availability,
    private UuidInterface $uuid,
    private EventDispatcherInterface $eventDispatcher,
    private LockBackendInterface $lock,
    private VoteTransactionExecutorInterface $transactionExecutor,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function cast(
    QuestionInterface $question,
    QuestionOptionInterface $option,
    AccountInterface $voter,
    ?VoteRequestContext $request_context = NULL,
  ): VoteInterface {
    return $this->castWithOutcome(
      $question,
      $option,
      $voter,
      $request_context,
    )->vote;
  }

  /**
   * {@inheritdoc}
   */
  public function castWithOutcome(
    QuestionInterface $question,
    QuestionOptionInterface $option,
    AccountInterface $voter,
    ?VoteRequestContext $request_context = NULL,
  ): CastVoteOutcome {
    $voter_id = (int) $voter->id();
    if ($voter->isAnonymous() || $voter_id <= 0) {
      throw VotingUnavailableException::forAnonymousAccount();
    }

    $question_id = $this->getQuestionId($question);
    if (!$this->availability->isGloballyEnabled()) {
      throw VotingUnavailableException::globallyDisabled();
    }

    $option_id = $this->getOptionId($option);
    $request_context ??= VoteRequestContext::fromSelection(
      $question_id,
      $option_id,
      $voter_id,
      $this->uuid->generate(),
    );
    if (!$request_context->matchesSelection($question_id, $option_id, $voter_id)) {
      throw new \InvalidArgumentException(
        'The vote request context does not match the selected vote.',
      );
    }

    $lock_name = $this->lockName($question_id, $voter_id);
    $this->acquireLock($lock_name);
    try {
      $outcome = $this->transactionExecutor->execute(
        $question_id,
        $option_id,
        $voter_id,
        $request_context,
      );
      if (!$outcome->replayed) {
        $this->eventDispatcher->dispatch(
          new VoteCastEvent($outcome->vote, $request_context->correlationId),
          VoteCastEvent::NAME,
        );
      }

      return $outcome;
    }
    finally {
      $this->lock->release($lock_name);
    }
  }

  /**
   * Acquires a bounded cooperative lock for one voter and question.
   */
  private function acquireLock(string $lock_name): void {
    if ($this->lock->acquire($lock_name, 10.0)) {
      return;
    }

    $this->lock->wait($lock_name, 10);
    if ($this->lock->acquire($lock_name, 10.0)) {
      return;
    }

    throw new \RuntimeException('Unable to acquire the vote concurrency lock.');
  }

  /**
   * Builds a bounded lock name without exposing request input.
   */
  private function lockName(int $question_id, int $voter_id): string {
    return sprintf(
      'nttdata_voting.cast.%d.%d',
      $question_id,
      $voter_id,
    );
  }

  /**
   * Gets the persisted question identifier.
   */
  private function getQuestionId(QuestionInterface $question): int {
    $question_id = (int) $question->id();
    if ($question_id <= 0) {
      throw new \LogicException('A persisted question is required to cast a vote.');
    }

    return $question_id;
  }

  /**
   * Gets a valid option identifier for the selected question.
   */
  private function getOptionId(QuestionOptionInterface $option): int {
    $option_id = (int) $option->id();
    if ($option_id <= 0) {
      throw new \LogicException('A persisted option is required to cast a vote.');
    }

    return $option_id;
  }

}
