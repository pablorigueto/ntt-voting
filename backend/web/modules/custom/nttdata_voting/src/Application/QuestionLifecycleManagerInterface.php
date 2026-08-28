<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Defines administrative question lifecycle operations.
 */
interface QuestionLifecycleManagerInterface {

  /**
   * Archives a question.
   *
   * @return bool
   *   TRUE when the state changed, FALSE when it was already archived.
   */
  public function archive(QuestionInterface $question): bool;

}
