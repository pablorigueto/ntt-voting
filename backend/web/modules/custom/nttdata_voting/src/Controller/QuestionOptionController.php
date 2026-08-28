<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Controller;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\ListBuilder\QuestionOptionListBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Adapts contextual option administration requests to the list builder.
 */
final readonly class QuestionOptionController implements ContainerInjectionInterface {

  /**
   * Constructs the controller.
   */
  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('entity_type.manager'));
  }

  /**
   * Renders options belonging to the selected question.
   *
   * @return array<string, mixed>
   *   The contextual option list render array.
   */
  public function collection(QuestionInterface $nttdata_question): array {
    $list_builder = $this->entityTypeManager
      ->getListBuilder('nttdata_question_option');
    if (!$list_builder instanceof QuestionOptionListBuilder) {
      throw new \LogicException('Unexpected question option list builder.');
    }

    return $list_builder->renderForQuestion($nttdata_question);
  }

  /**
   * Builds the contextual page title.
   */
  public function title(QuestionInterface $nttdata_question): TranslatableMarkup {
    return new TranslatableMarkup('Options for @question', [
      '@question' => $nttdata_question->getQuestion(),
    ]);
  }

}
