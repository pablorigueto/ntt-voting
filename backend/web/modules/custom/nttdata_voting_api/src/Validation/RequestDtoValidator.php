<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Validation;

use Drupal\nttdata_voting_api\Exception\ApiValidationException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Converts Symfony constraint violations into the API error contract.
 */
final readonly class RequestDtoValidator implements RequestDtoValidatorInterface {

  /**
   * Constructs the validator adapter.
   */
  public function __construct(
    private ValidatorInterface $validator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function validate(object $dto): void {
    $violations = $this->validator->validate($dto);
    if ($violations->count() === 0) {
      return;
    }

    $errors = [];
    foreach ($violations as $violation) {
      $field = $violation->getPropertyPath();
      $field = $field === '' ? 'request' : $field;
      $errors[$field][] = (string) $violation->getMessage();
    }

    throw new ApiValidationException($errors);
  }

}
