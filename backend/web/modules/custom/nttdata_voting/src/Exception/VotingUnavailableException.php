<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Exception;

/**
 * Signals that a vote cannot be accepted in the current system state.
 */
final class VotingUnavailableException extends \DomainException {

  /**
   * Creates the exception for an unauthenticated account.
   */
  public static function forAnonymousAccount(): self {
    return new self('An authenticated account is required to vote.');
  }

  /**
   * Creates the exception for global voting shutdown.
   */
  public static function globallyDisabled(): self {
    return new self('Voting is globally disabled.');
  }

  /**
   * Creates the exception for an inactive question.
   */
  public static function forInactiveQuestion(int $question_id): self {
    return new self(sprintf('Question %d is not accepting votes.', $question_id));
  }

}
