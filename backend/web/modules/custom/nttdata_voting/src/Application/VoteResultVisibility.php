<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;

/**
 * Exposes results only after voting and when enabled on the question.
 */
final readonly class VoteResultVisibility implements VoteResultVisibilityInterface {

  /**
   * Constructs the result visibility policy.
   */
  public function __construct(
    private VoteRepositoryInterface $voteRepository,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function canView(
    QuestionInterface $question,
    AccountInterface $account,
  ): bool {
    $question_id = (int) $question->id();
    $account_id = (int) $account->id();
    if (
      $account->isAnonymous()
      || !$question->shouldShowResults()
      || $question_id <= 0
      || $account_id <= 0
    ) {
      return FALSE;
    }

    return $this->voteRepository
      ->existsForQuestionAndVoter($question_id, $account_id);
  }

}
