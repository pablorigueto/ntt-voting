<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Event;

use Drupal\nttdata_voting\Entity\VoteInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Announces the successful persistence of a vote.
 */
final class VoteCastEvent extends Event {

  public const NAME = 'nttdata_voting.vote_cast';

  /**
   * Constructs the event.
   */
  public function __construct(
    public readonly VoteInterface $vote,
    public readonly ?string $correlationId = NULL,
  ) {}

}
