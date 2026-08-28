<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Unit\Plugin\Validation\Constraint;

use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Entity\VoteInterface;
use Drupal\nttdata_voting\Plugin\Validation\Constraint\OptionBelongsToQuestionConstraint;
use Drupal\nttdata_voting\Plugin\Validation\Constraint\OptionBelongsToQuestionConstraintValidator;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;

/**
 * Tests the option and question relationship validator.
 */
#[CoversClass(OptionBelongsToQuestionConstraintValidator::class)]
#[Group('nttdata_voting')]
final class OptionBelongsToQuestionConstraintValidatorTest extends UnitTestCase {

  /**
   * Tests a valid option and question relationship.
   */
  public function testMatchingQuestionDoesNotAddViolation(): void {
    $option = $this->createMock(QuestionOptionInterface::class);
    $option->method('getQuestionId')->willReturn(10);

    $vote = $this->createMock(VoteInterface::class);
    $vote->method('getQuestionId')->willReturn(10);
    $vote->method('getOption')->willReturn($option);

    $context = $this->createMock(ExecutionContextInterface::class);
    $context->expects($this->never())->method('buildViolation');

    $validator = new OptionBelongsToQuestionConstraintValidator();
    $validator->initialize($context);
    $validator->validate($vote, new OptionBelongsToQuestionConstraint());
  }

  /**
   * Tests an option from another question.
   */
  public function testMismatchedQuestionAddsViolationAtOption(): void {
    $option = $this->createMock(QuestionOptionInterface::class);
    $option->method('getQuestionId')->willReturn(20);

    $vote = $this->createMock(VoteInterface::class);
    $vote->method('getQuestionId')->willReturn(10);
    $vote->method('getOption')->willReturn($option);

    $builder = $this->createMock(ConstraintViolationBuilderInterface::class);
    $builder->expects($this->once())
      ->method('atPath')
      ->with('option_id')
      ->willReturnSelf();
    $builder->expects($this->once())->method('addViolation');

    $constraint = new OptionBelongsToQuestionConstraint();
    $context = $this->createMock(ExecutionContextInterface::class);
    $context->expects($this->once())
      ->method('buildViolation')
      ->with($constraint->message)
      ->willReturn($builder);

    $validator = new OptionBelongsToQuestionConstraintValidator();
    $validator->initialize($context);
    $validator->validate($vote, $constraint);
  }

}
