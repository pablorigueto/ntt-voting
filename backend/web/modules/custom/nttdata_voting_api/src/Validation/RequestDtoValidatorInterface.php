<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Validation;

/**
 * Defines validation for immutable API request DTOs.
 */
interface RequestDtoValidatorInterface {

  /**
   * Validates a request DTO or throws a structured exception.
   */
  public function validate(object $dto): void;

}
