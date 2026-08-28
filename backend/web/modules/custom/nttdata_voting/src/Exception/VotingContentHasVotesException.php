<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Exception;

/**
 * Thrown when deleting content that already has recorded votes.
 */
final class VotingContentHasVotesException extends \DomainException {

  /**
   * Creates an exception for a question.
   */
  public static function forQuestion(int $question_id): self {
    return new self(sprintf(
      'Question %d cannot be deleted because it has recorded votes.',
      $question_id,
    ));
  }

  /**
   * Creates an exception for an option.
   */
  public static function forOption(int $option_id): self {
    return new self(sprintf(
      'Option %d cannot be deleted because it has recorded votes.',
      $option_id,
    ));
  }

}
