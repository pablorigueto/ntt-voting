<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Plugin\Validation\Constraint;

use Drupal\nttdata_voting\Entity\VoteInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the relationship between a vote, question, and option.
 */
final class OptionBelongsToQuestionConstraintValidator extends ConstraintValidator {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    if (!$value instanceof VoteInterface) {
      return;
    }

    if (!$constraint instanceof OptionBelongsToQuestionConstraint) {
      return;
    }

    $question_id = $value->getQuestionId();
    $option = $value->getOption();
    if ($question_id === NULL || $option === NULL) {
      return;
    }

    if ($option->getQuestionId() === $question_id) {
      return;
    }

    $this->context
      ->buildViolation($constraint->message)
      ->atPath('option_id')
      ->addViolation();
  }

}
