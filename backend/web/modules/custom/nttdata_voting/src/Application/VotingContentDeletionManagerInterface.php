<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;

/**
 * Defines safe deletion operations for voting content.
 */
interface VotingContentDeletionManagerInterface {

  /**
   * Deletes a question and its unvoted options.
   */
  public function deleteQuestion(QuestionInterface $question): void;

  /**
   * Deletes an unvoted option.
   */
  public function deleteOption(QuestionOptionInterface $option): void;

}
