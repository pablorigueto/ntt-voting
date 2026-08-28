<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

/**
 * Coordinates vote and deletion transactions without serializing voters.
 */
interface VotingContentLockInterface {

  /**
   * Acquires shared row locks for one question and its selected option.
   */
  public function lockForVote(
    int $question_id,
    int $option_id,
  ): VotingSelectionLockResult;

  /**
   * Acquires an exclusive row lock before deleting one question.
   */
  public function lockQuestionForDeletion(int $question_id): bool;

  /**
   * Acquires an exclusive row lock before deleting one option.
   */
  public function lockOptionForDeletion(int $option_id): bool;

}
