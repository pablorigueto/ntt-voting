<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Defines when aggregated results may be exposed to a voter.
 */
interface VoteResultVisibilityInterface {

  /**
   * Determines whether the account may see this question's results.
   */
  public function canView(
    QuestionInterface $question,
    AccountInterface $account,
  ): bool;

}
