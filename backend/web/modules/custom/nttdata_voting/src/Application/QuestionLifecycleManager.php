<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Event\QuestionArchivedEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Applies administrative lifecycle transitions to questions.
 */
final readonly class QuestionLifecycleManager implements QuestionLifecycleManagerInterface {

  /**
   * Constructs the lifecycle manager.
   */
  public function __construct(
    private EventDispatcherInterface $eventDispatcher,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function archive(QuestionInterface $question): bool {
    if (!$question->isActive()) {
      return FALSE;
    }

    $question->setActive(FALSE)->save();
    $this->eventDispatcher->dispatch(
      new QuestionArchivedEvent($question),
      QuestionArchivedEvent::NAME,
    );

    return TRUE;
  }

}
