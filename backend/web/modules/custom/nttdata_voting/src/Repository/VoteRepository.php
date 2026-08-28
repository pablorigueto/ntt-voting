<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Repository;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\nttdata_voting\Entity\VoteInterface;

/**
 * Loads recorded votes from Drupal entity storage.
 */
final readonly class VoteRepository implements VoteRepositoryInterface {

  /**
   * Constructs the repository.
   */
  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function countByQuestion(int $question_id): array {
    $query = $this->database->select('nttdata_vote', 'vote');
    $query->addField('vote', 'option_id');
    $query->addExpression('COUNT(vote.id)', 'vote_count');
    $query
      ->condition('question_id', $question_id)
      ->groupBy('option_id');

    $statement = $query->execute();
    if ($statement === NULL) {
      return [];
    }

    $counts = [];
    foreach ($statement->fetchAllKeyed() as $option_id => $count) {
      $counts[(int) $option_id] = (int) $count;
    }

    return $counts;
  }

  /**
   * {@inheritdoc}
   */
  public function hasVotesForQuestion(int $question_id): bool {
    return $this->existsBy(['question_id' => $question_id]);
  }

  /**
   * {@inheritdoc}
   */
  public function hasVotesForOption(int $option_id): bool {
    return $this->existsBy(['option_id' => $option_id]);
  }

  /**
   * {@inheritdoc}
   */
  public function existsForQuestionAndVoter(int $question_id, int $voter_id): bool {
    return $this->existsBy([
      'question_id' => $question_id,
      'voter_id' => $voter_id,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function findByIdempotencyKey(int $voter_id, string $key): ?VoteInterface {
    $votes = $this->storage()->loadByProperties([
      'voter_id' => $voter_id,
      'idempotency_key' => trim($key),
    ]);
    $vote = reset($votes);

    return $vote instanceof VoteInterface ? $vote : NULL;
  }

  /**
   * Gets vote storage.
   */
  private function storage(): EntityStorageInterface {
    return $this->entityTypeManager->getStorage('nttdata_vote');
  }

  /**
   * Determines whether a vote exists for exact field values.
   *
   * @param array<string, int|string> $conditions
   *   Conditions keyed by field name.
   */
  private function existsBy(array $conditions): bool {
    $query = $this->storage()->getQuery()->accessCheck(FALSE);
    foreach ($conditions as $field => $value) {
      $query->condition($field, $value);
    }

    return $query->count()->execute() > 0;
  }

}
