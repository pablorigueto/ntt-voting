<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\EventSubscriber;

use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\nttdata_voting\Cache\VotingCacheTags;
use Drupal\nttdata_voting\Event\QuestionOptionChangedEvent;
use Drupal\nttdata_voting\Event\VoteCastEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Invalidates only projections affected by domain events.
 */
final readonly class VotingCacheInvalidationSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the subscriber.
   */
  public function __construct(
    private CacheTagsInvalidatorInterface $cacheTagsInvalidator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      QuestionOptionChangedEvent::NAME => 'onQuestionOptionChanged',
      VoteCastEvent::NAME => 'onVoteCast',
    ];
  }

  /**
   * Invalidates one question's option projection.
   */
  public function onQuestionOptionChanged(QuestionOptionChangedEvent $event): void {
    $this->cacheTagsInvalidator->invalidateTags([
      VotingCacheTags::questionOptions($event->questionId),
    ]);
  }

  /**
   * Invalidates one question's result projection.
   */
  public function onVoteCast(VoteCastEvent $event): void {
    $question_id = $event->vote->getQuestionId();
    if ($question_id === NULL) {
      return;
    }

    $this->cacheTagsInvalidator->invalidateTags([
      VotingCacheTags::questionResults($question_id),
    ]);
  }

}
