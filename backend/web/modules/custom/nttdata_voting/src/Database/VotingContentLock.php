<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

use Drupal\Core\Database\Connection;

/**
 * Uses database row locks to coordinate votes with content deletion.
 */
final readonly class VotingContentLock implements VotingContentLockInterface {

  /**
   * Constructs the content lock.
   */
  public function __construct(
    private Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function lockForVote(
    int $question_id,
    int $option_id,
  ): VotingSelectionLockResult {
    if (!$this->rowExists(
      'SELECT [id] FROM {nttdata_question} WHERE [id] = :id FOR SHARE',
      [':id' => $question_id],
    )) {
      return VotingSelectionLockResult::QuestionMissing;
    }

    if (!$this->rowExists(
      'SELECT [id] FROM {nttdata_question_option} WHERE [id] = :id FOR SHARE',
      [':id' => $option_id],
    )) {
      return VotingSelectionLockResult::OptionMissing;
    }

    return VotingSelectionLockResult::Acquired;
  }

  /**
   * {@inheritdoc}
   */
  public function lockQuestionForDeletion(int $question_id): bool {
    return $this->rowExists(
      'SELECT [id] FROM {nttdata_question} WHERE [id] = :id FOR UPDATE',
      [':id' => $question_id],
    );
  }

  /**
   * {@inheritdoc}
   */
  public function lockOptionForDeletion(int $option_id): bool {
    return $this->rowExists(
      'SELECT [id] FROM {nttdata_question_option} WHERE [id] = :id FOR UPDATE',
      [':id' => $option_id],
    );
  }

  /**
   * Executes one row-locking query within the caller-owned transaction.
   *
   * @param string $query
   *   The parameterized locking query.
   * @param array<string, int> $arguments
   *   Query arguments.
   */
  private function rowExists(string $query, array $arguments): bool {
    $statement = $this->database->query($query, $arguments);
    if ($statement === NULL) {
      throw new \RuntimeException('The database returned no lock statement.');
    }

    return $statement->fetchField() !== FALSE;
  }

}
