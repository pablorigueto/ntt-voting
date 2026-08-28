<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Exception;

/**
 * Signals that a voter already has a vote for a question.
 */
final class DuplicateVoteException extends \DomainException {

  /**
   * Creates the exception for the conflicting vote.
   */
  public static function forVoter(
    int $question_id,
    int $voter_id,
    ?\Throwable $previous = NULL,
  ): self {
    return new self(sprintf(
      'Voter %d has already voted on question %d.',
      $voter_id,
      $question_id,
    ), previous: $previous);
  }

}
