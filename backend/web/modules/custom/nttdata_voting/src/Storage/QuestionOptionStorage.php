<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Storage;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Cache\MemoryCache\MemoryCacheInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\Sql\SqlContentEntityStorage;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Event\QuestionOptionChangedEvent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Dispatches option projection events after successful persistence.
 */
final class QuestionOptionStorage extends SqlContentEntityStorage {

  /**
   * Constructs the option storage.
   */
  public function __construct(
    EntityTypeInterface $entity_type,
    Connection $database,
    EntityFieldManagerInterface $entity_field_manager,
    CacheBackendInterface $cache,
    LanguageManagerInterface $language_manager,
    MemoryCacheInterface $memory_cache,
    EntityTypeBundleInfoInterface $entity_type_bundle_info,
    EntityTypeManagerInterface $entity_type_manager,
    protected readonly EventDispatcherInterface $eventDispatcher,
  ) {
    parent::__construct(
      $entity_type,
      $database,
      $entity_field_manager,
      $cache,
      $language_manager,
      $memory_cache,
      $entity_type_bundle_info,
      $entity_type_manager,
    );
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(ContainerInterface $container, EntityTypeInterface $entity_type): static {
    return new static(
      $entity_type,
      $container->get('database'),
      $container->get('entity_field.manager'),
      $container->get('cache.entity'),
      $container->get('language_manager'),
      $container->get('entity.memory_cache'),
      $container->get('entity_type.bundle.info'),
      $container->get('entity_type.manager'),
      $container->get('event_dispatcher'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function save(EntityInterface $entity) {
    $question_ids = $this->questionIdsBeforeSave($entity);
    $result = parent::save($entity);

    if ($entity instanceof QuestionOptionInterface) {
      $question_ids[] = $entity->getQuestionId();
    }
    $this->dispatchChanges($question_ids);

    return $result;
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\Core\Entity\EntityInterface[] $entities
   *   Options to delete.
   */
  public function delete(array $entities): void {
    $question_ids = array_map(
      static fn (EntityInterface $entity): ?int => $entity instanceof QuestionOptionInterface
        ? $entity->getQuestionId()
        : NULL,
      $entities,
    );
    parent::delete($entities);
    $this->dispatchChanges($question_ids);
  }

  /**
   * Finds both old and current parents before an option update.
   *
   * @return list<int|null>
   *   Parent question identifiers.
   */
  private function questionIdsBeforeSave(EntityInterface $entity): array {
    if (!$entity instanceof QuestionOptionInterface || $entity->isNew()) {
      return [];
    }

    $original = $this->loadUnchanged($entity->id());
    if (!$original instanceof QuestionOptionInterface) {
      return [];
    }

    return [$original->getQuestionId()];
  }

  /**
   * Dispatches one event per affected question.
   *
   * @param array<int, int|null> $question_ids
   *   Candidate parent question identifiers.
   */
  private function dispatchChanges(array $question_ids): void {
    $valid_ids = array_filter(
      $question_ids,
      static fn (?int $question_id): bool => $question_id !== NULL && $question_id > 0,
    );
    foreach (array_unique($valid_ids) as $question_id) {
      $this->eventDispatcher->dispatch(
        new QuestionOptionChangedEvent($question_id),
        QuestionOptionChangedEvent::NAME,
      );
    }
  }

}
