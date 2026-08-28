<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Defines the policy for accepting votes in the current system state.
 */
interface VotingAvailabilityInterface {

  /**
   * Determines whether voting is enabled globally.
   */
  public function isGloballyEnabled(): bool;

  /**
   * Determines whether the question can currently accept votes.
   */
  public function isAvailable(QuestionInterface $question): bool;

}
