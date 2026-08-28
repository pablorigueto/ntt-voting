<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Storage;

use Drupal\Core\Entity\ContentEntityTypeInterface;
use Drupal\Core\Entity\Sql\SqlContentEntityStorageSchema;
use Drupal\nttdata_voting\Database\VotingIntegrityCatalog;

/**
 * Defines database-level integrity constraints for recorded votes.
 */
final class VoteStorageSchema extends SqlContentEntityStorageSchema {

  use VotingIntegrityStorageSchemaTrait;

  /**
   * {@inheritdoc}
   *
   * @return array<string, array<string, mixed>>
   *   The entity schema.
   */
  protected function getEntitySchema(ContentEntityTypeInterface $entity_type, $reset = FALSE): array {
    $schema = parent::getEntitySchema($entity_type, $reset);
    $base_table = $this->storage->getBaseTable();

    $schema[$base_table]['unique keys']['nttdata_vote__question_voter'] = [
      'question_id',
      'voter_id',
    ];
    $schema[$base_table]['unique keys']['nttdata_vote__voter_idempotency'] = [
      'voter_id',
      'idempotency_key',
    ];
    $schema[$base_table]['indexes']['nttdata_vote__question_option'] = [
      'question_id',
      'option_id',
    ];
    $schema[$base_table]['indexes'][VotingIntegrityCatalog::VOTE_OPTION_QUESTION_INDEX] = [
      'option_id',
      'question_id',
    ];
    $schema[$base_table]['indexes']['nttdata_vote__created'] = ['created'];
    foreach (['question_id', 'option_id', 'voter_id'] as $field_name) {
      $schema[$base_table]['fields'][$field_name]['not null'] = TRUE;
    }

    return $schema;
  }

}
