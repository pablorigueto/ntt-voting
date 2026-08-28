<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Exception;

/**
 * Signals an inactive option or one from a different question.
 */
final class InvalidVotingOptionException extends \DomainException {

  /**
   * Creates the exception for an invalid selection.
   */
  public static function forSelection(int $question_id, int $option_id): self {
    return new self(sprintf(
      'Option %d is not available for question %d.',
      $option_id,
      $question_id,
    ));
  }

}
