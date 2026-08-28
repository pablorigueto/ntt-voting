<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

use Drupal\Core\Database\Connection;

/**
 * Holds a shared config-row lock until the vote transaction finishes.
 */
final readonly class VotingAvailabilityLock implements VotingAvailabilityLockInterface {

  private const CONFIG_NAME = 'nttdata_voting.settings';

  /**
   * Constructs the availability lock.
   */
  public function __construct(
    private Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function isEnabledForVote(): bool {
    $statement = $this->database->query(
      'SELECT [data] FROM {config} WHERE [collection] = :collection AND [name] = :name FOR SHARE',
      [
        ':collection' => '',
        ':name' => self::CONFIG_NAME,
      ],
    );
    if ($statement === NULL) {
      return FALSE;
    }

    $raw = $statement->fetchField();
    if (!is_string($raw)) {
      return FALSE;
    }

    $data = @unserialize($raw, ['allowed_classes' => FALSE]);
    return is_array($data) && ($data['enabled'] ?? NULL) === TRUE;
  }

}
