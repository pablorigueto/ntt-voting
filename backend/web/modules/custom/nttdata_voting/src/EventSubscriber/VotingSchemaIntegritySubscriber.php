<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\EventSubscriber;

use Drupal\Core\Entity\EntityTypeEvent;
use Drupal\Core\Entity\EntityTypeEvents;
use Drupal\nttdata_voting\Database\VotingIntegrityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Applies physical constraints after voting entity schemas change.
 */
final readonly class VotingSchemaIntegritySubscriber implements EventSubscriberInterface {

  private const array ENTITY_TYPES = [
    'nttdata_question',
    'nttdata_question_option',
    'nttdata_vote',
  ];

  /**
   * Constructs the subscriber.
   */
  public function __construct(
    private VotingIntegrityManagerInterface $integrityManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      EntityTypeEvents::CREATE => 'ensureIntegrity',
      EntityTypeEvents::UPDATE => 'ensureIntegrity',
    ];
  }

  /**
   * Reconciles constraints after a relevant schema operation.
   */
  public function ensureIntegrity(EntityTypeEvent $event): void {
    if (!in_array($event->getEntityType()->id(), self::ENTITY_TYPES, TRUE)) {
      return;
    }

    $this->integrityManager->ensure();
  }

}
