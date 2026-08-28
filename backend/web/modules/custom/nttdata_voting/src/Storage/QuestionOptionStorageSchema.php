<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Storage;

use Drupal\Core\Entity\ContentEntityTypeInterface;
use Drupal\Core\Entity\Sql\SqlContentEntityStorageSchema;
use Drupal\nttdata_voting\Database\VotingIntegrityCatalog;

/**
 * Defines query indexes for voting options.
 */
final class QuestionOptionStorageSchema extends SqlContentEntityStorageSchema {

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

    $schema[$base_table]['indexes']['nttdata_option__question_order'] = [
      'question_id',
      'active',
      'weight',
      'id',
    ];
    $schema[$base_table]['unique keys'][VotingIntegrityCatalog::OPTION_QUESTION_UNIQUE_KEY] = [
      'id',
      'question_id',
    ];
    $schema[$base_table]['fields']['question_id']['not null'] = TRUE;

    return $schema;
  }

}
