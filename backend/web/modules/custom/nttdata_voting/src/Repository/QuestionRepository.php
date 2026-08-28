<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Repository;

use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Loads voting questions from Drupal entity storage.
 */
final readonly class QuestionRepository implements QuestionRepositoryInterface {

  /**
   * Constructs the repository.
   */
  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function findActivePage(int $offset, int $limit): array {
    if ($offset < 0 || $limit <= 0) {
      return [];
    }

    $storage = $this->storage();
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('active', TRUE)
      ->sort('created', 'DESC')
      ->sort('id', 'DESC')
      ->range($offset, $limit)
      ->execute();

    if ($ids === []) {
      return [];
    }

    $questions = $storage->loadMultiple($ids);
    return array_values(array_filter(
      $questions,
      static fn (object $question): bool => $question instanceof QuestionInterface,
    ));
  }

  /**
   * {@inheritdoc}
   */
  public function countActive(): int {
    return (int) $this->storage()
      ->getQuery()
      ->accessCheck(FALSE)
      ->condition('active', TRUE)
      ->count()
      ->execute();
  }

  /**
   * {@inheritdoc}
   */
  public function findById(int $question_id): ?QuestionInterface {
    $question = $this->storage()->load($question_id);
    return $question instanceof QuestionInterface ? $question : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function findByUuid(string $uuid): ?QuestionInterface {
    return $this->findOneBy(['uuid' => $uuid]);
  }

  /**
   * {@inheritdoc}
   */
  public function findActiveByUuid(string $uuid): ?QuestionInterface {
    return $this->findOneBy([
      'uuid' => $uuid,
      'active' => TRUE,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function findActiveByCode(string $code): ?QuestionInterface {
    return $this->findOneBy([
      'code' => strtolower(trim($code)),
      'active' => TRUE,
    ]);
  }

  /**
   * Finds one question by exact field values.
   *
   * @param array<string, mixed> $values
   *   Field values keyed by field name.
   */
  private function findOneBy(array $values): ?QuestionInterface {
    $questions = $this->storage()->loadByProperties($values);
    $question = reset($questions);

    return $question instanceof QuestionInterface ? $question : NULL;
  }

  /**
   * Gets question storage.
   */
  private function storage(): EntityStorageInterface {
    return $this->entityTypeManager->getStorage('nttdata_question');
  }

}
