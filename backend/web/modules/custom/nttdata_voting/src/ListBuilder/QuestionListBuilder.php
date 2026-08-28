<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\ListBuilder;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Url;
use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Builds the administrative list of voting questions.
 */
final class QuestionListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   *
   * @return array<string, mixed>
   *   The table header.
   */
  public function buildHeader(): array {
    return [
      'code' => $this->t('Code'),
      'question' => $this->t('Question'),
      'status' => $this->t('Status'),
      'results' => $this->t('Results'),
    ] + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   *
   * @return array<string, mixed>
   *   The table row.
   */
  public function buildRow(EntityInterface $entity): array {
    if (!$entity instanceof QuestionInterface) {
      return parent::buildRow($entity);
    }

    return [
      'code' => $entity->getCode(),
      'question' => $entity->toLink($entity->getQuestion(), 'edit-form'),
      'status' => $entity->isActive() ? $this->t('Active') : $this->t('Archived'),
      'results' => $entity->shouldShowResults() ? $this->t('Visible') : $this->t('Hidden'),
    ] + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   *
   * @return array<string, mixed>
   *   The entity operations.
   */
  public function getOperations(
    EntityInterface $entity,
    ?CacheableMetadata $cacheability = NULL,
  ): array {
    $operations = parent::getOperations($entity, $cacheability);
    if (!$entity instanceof QuestionInterface || !$entity->access('update')) {
      return $operations;
    }

    $operations['options'] = [
      'title' => $this->t('Manage options'),
      'weight' => 20,
      'url' => Url::fromRoute('nttdata_voting.question_options', [
        'nttdata_question' => $entity->id(),
      ]),
    ];

    if (!$entity->isActive()) {
      return $operations;
    }

    $operations['vote'] = [
      'title' => $this->t('Open voting page'),
      'weight' => 25,
      'url' => Url::fromRoute('entity.nttdata_question.canonical', [
        'nttdata_question' => $entity->id(),
      ]),
    ];

    $operations['archive'] = [
      'title' => $this->t('Archive'),
      'weight' => 30,
      'url' => Url::fromRoute('nttdata_voting.question_archive', [
        'nttdata_question' => $entity->id(),
      ]),
    ];

    return $operations;
  }

}
