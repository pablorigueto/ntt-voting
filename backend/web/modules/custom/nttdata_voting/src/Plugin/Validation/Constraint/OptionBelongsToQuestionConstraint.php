<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Plugin\Validation\Constraint;

use Drupal\Core\Entity\Plugin\Validation\Constraint\CompositeConstraintBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Attribute\HasNamedArguments;

/**
 * Ensures that a selected option belongs to the voted question.
 */
#[Constraint(
  id: 'OptionBelongsToQuestion',
  label: new TranslatableMarkup('Option belongs to question', [], ['context' => 'Validation']),
  type: 'entity:nttdata_vote'
)]
final class OptionBelongsToQuestionConstraint extends CompositeConstraintBase {

  /**
   * Constructs the constraint.
   */
  #[HasNamedArguments]
  public function __construct(
    mixed $options = NULL,
    public string $message = 'The selected option does not belong to the question.',
    ?array $groups = NULL,
    mixed $payload = NULL,
  ) {
    parent::__construct($options, $groups, $payload);
  }

  /**
   * {@inheritdoc}
   */
  public function coversFields(): array {
    return ['question_id', 'option_id'];
  }

}
