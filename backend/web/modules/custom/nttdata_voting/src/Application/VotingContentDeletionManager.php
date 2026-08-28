<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Database\VotingContentLockInterface;
use Drupal\nttdata_voting\Exception\VotingContentHasVotesException;
use Drupal\nttdata_voting\Repository\QuestionOptionRepositoryInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;

/**
 * Deletes voting content while preserving recorded-vote integrity.
 */
final readonly class VotingContentDeletionManager implements VotingContentDeletionManagerInterface {

  /**
   * Constructs the deletion manager.
   */
  public function __construct(
    private Connection $database,
    private EntityTypeManagerInterface $entityTypeManager,
    private QuestionOptionRepositoryInterface $optionRepository,
    private VoteRepositoryInterface $voteRepository,
    private VotingContentLockInterface $contentLock,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function deleteQuestion(QuestionInterface $question): void {
    $question_id = (int) $question->id();
    $transaction = $this->database->startTransaction();
    try {
      if (!$this->contentLock->lockQuestionForDeletion($question_id)) {
        $transaction->commitOrRelease();
        return;
      }
      if ($this->voteRepository->hasVotesForQuestion($question_id)) {
        throw VotingContentHasVotesException::forQuestion($question_id);
      }

      $options = $this->optionRepository->findByQuestion($question_id);
      if ($options !== []) {
        $this->entityTypeManager
          ->getStorage('nttdata_question_option')
          ->delete($options);
      }
      $question->delete();
      $transaction->commitOrRelease();
    }
    catch (\Throwable $exception) {
      $transaction->rollBack();
      throw $exception;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function deleteOption(QuestionOptionInterface $option): void {
    $option_id = (int) $option->id();
    $transaction = $this->database->startTransaction();
    try {
      if (!$this->contentLock->lockOptionForDeletion($option_id)) {
        $transaction->commitOrRelease();
        return;
      }
      if ($this->voteRepository->hasVotesForOption($option_id)) {
        throw VotingContentHasVotesException::forOption($option_id);
      }

      $option->delete();
      $transaction->commitOrRelease();
    }
    catch (\Throwable $exception) {
      $transaction->rollBack();
      throw $exception;
    }
  }

}
