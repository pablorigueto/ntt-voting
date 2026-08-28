<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Announces a persisted change to one question's options.
 */
final class QuestionOptionChangedEvent extends Event {

  public const NAME = 'nttdata_voting.question_option_changed';

  /**
   * Constructs the event.
   */
  public function __construct(
    public readonly int $questionId,
  ) {}

}
