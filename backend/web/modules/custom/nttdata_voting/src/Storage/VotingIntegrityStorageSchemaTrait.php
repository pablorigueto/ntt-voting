<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Storage;

use Drupal\Core\Entity\ContentEntityTypeInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\nttdata_voting\Database\VotingIntegrityManager;

/**
 * Removes physical cross-entity constraints before schema uninstallation.
 */
trait VotingIntegrityStorageSchemaTrait {

  /**
   * {@inheritdoc}
   */
  public function onEntityTypeDelete(EntityTypeInterface $entity_type): void {
    // Entity schema handlers are not container-created. Core documents this as
    // a pending improvement, so the already-injected connection is reused.
    $this->checkEntityType($entity_type);
    if ($entity_type instanceof ContentEntityTypeInterface) {
      $base_table = $entity_type->getBaseTable();
      if (is_string($base_table) && $base_table !== '') {
        (new VotingIntegrityManager($this->database))->dropForTable($base_table);
      }
    }

    parent::onEntityTypeDelete($entity_type);
  }

}
