<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Exception;

/**
 * Signals one or more client input validation failures.
 */
final class ApiValidationException extends \InvalidArgumentException {

  /**
   * Constructs a structured validation exception.
   *
   * @param array<string, list<string>> $errors
   *   Validation messages grouped by input field.
   */
  public function __construct(
    public readonly array $errors,
  ) {
    parent::__construct('The request data is invalid.');
  }

}
