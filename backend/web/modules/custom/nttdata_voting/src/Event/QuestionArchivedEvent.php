<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Event;

use Drupal\nttdata_voting\Entity\QuestionInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched after a voting question is archived.
 */
final class QuestionArchivedEvent extends Event {

  /**
   * The event name.
   */
  public const NAME = 'nttdata_voting.question_archived';

  /**
   * Constructs the event.
   */
  public function __construct(
    public readonly QuestionInterface $question,
  ) {}

}
