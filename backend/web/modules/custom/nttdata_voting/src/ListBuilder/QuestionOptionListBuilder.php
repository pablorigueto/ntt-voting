<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\ListBuilder;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Entity\Query\QueryInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;

/**
 * Builds the contextual administrative list of question options.
 */
final class QuestionOptionListBuilder extends EntityListBuilder {

  /**
   * The parent question used to scope the list.
   */
  protected ?QuestionInterface $question = NULL;

  /**
   * Renders the list for a specific question.
   *
   * @return array<string, mixed>
   *   The contextual list render array.
   */
  public function renderForQuestion(QuestionInterface $question): array {
    $this->question = $question;
    return parent::render();
  }

  /**
   * {@inheritdoc}
   *
   * @return array<string, mixed>
   *   The table header.
   */
  public function buildHeader(): array {
    return [
      'title' => $this->t('Title'),
      'image' => $this->t('Image'),
      'weight' => $this->t('Weight'),
      'status' => $this->t('Status'),
    ] + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   *
   * @return array<string, mixed>
   *   The table row.
   */
  public function buildRow(EntityInterface $entity): array {
    if (!$entity instanceof QuestionOptionInterface) {
      return parent::buildRow($entity);
    }

    return [
      'title' => $entity->toLink($entity->getTitle(), 'edit-form'),
      'image' => $entity->getImage() === NULL ? $this->t('No') : $this->t('Yes'),
      'weight' => $entity->getWeight(),
      'status' => $entity->isActive() ? $this->t('Active') : $this->t('Inactive'),
    ] + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  protected function getEntityListQuery(): QueryInterface {
    $query = $this->getStorage()->getQuery()->accessCheck(TRUE);
    if ($this->question === NULL) {
      return $query->condition('id', 0);
    }

    $query
      ->condition('question_id', $this->question->id())
      ->sort('weight')
      ->sort('id');

    if ($this->limit) {
      $query->pager($this->limit);
    }

    return $query;
  }

}
