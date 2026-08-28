<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Validation;

use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Creates the attribute-aware Symfony validator used by request DTOs.
 */
final readonly class ApiValidatorFactory {

  /**
   * Creates a validator configured for PHP constraint attributes.
   */
  public static function create(): ValidatorInterface {
    return Validation::createValidatorBuilder()
      ->enableAttributeMapping()
      ->getValidator();
  }

}
