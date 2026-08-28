<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Repository;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;

/**
 * Loads voting options from Drupal entity storage.
 */
final readonly class QuestionOptionRepository implements QuestionOptionRepositoryInterface {

  /**
   * Constructs the repository.
   */
  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function findById(int $option_id): ?QuestionOptionInterface {
    $option = $this->entityTypeManager
      ->getStorage('nttdata_question_option')
      ->load($option_id);

    return $option instanceof QuestionOptionInterface ? $option : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function findByUuid(string $uuid): ?QuestionOptionInterface {
    $options = $this->entityTypeManager
      ->getStorage('nttdata_question_option')
      ->loadByProperties(['uuid' => $uuid]);
    $option = reset($options);

    return $option instanceof QuestionOptionInterface ? $option : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function findByQuestion(int $question_id): array {
    return $this->findByQuestionAndStatus($question_id);
  }

  /**
   * {@inheritdoc}
   */
  public function findActiveByQuestion(int $question_id): array {
    return $this->findByQuestionAndStatus($question_id, TRUE);
  }

  /**
   * Finds options by question and optional status.
   *
   * @return list<\Drupal\nttdata_voting\Entity\QuestionOptionInterface>
   *   The matching options.
   */
  private function findByQuestionAndStatus(
    int $question_id,
    ?bool $active = NULL,
  ): array {
    $storage = $this->entityTypeManager->getStorage('nttdata_question_option');
    $query = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('question_id', $question_id)
      ->sort('weight')
      ->sort('id');

    if ($active !== NULL) {
      $query->condition('active', $active);
    }

    $ids = $query->execute();

    if ($ids === []) {
      return [];
    }

    $options = $storage->loadMultiple($ids);
    return array_values(array_filter(
      $options,
      static fn (object $option): bool => $option instanceof QuestionOptionInterface,
    ));
  }

}
