<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Storage;

use Drupal\Core\Entity\ContentEntityTypeInterface;
use Drupal\Core\Entity\Sql\SqlContentEntityStorageSchema;

/**
 * Defines database-level constraints for voting questions.
 */
final class QuestionStorageSchema extends SqlContentEntityStorageSchema {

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

    $schema[$base_table]['unique keys']['nttdata_question__code'] = ['code'];
    $schema[$base_table]['indexes']['nttdata_question__active'] = ['active'];

    return $schema;
  }

}
