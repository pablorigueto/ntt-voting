<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\nttdata_voting\Entity\VoteInterface;

/**
 * Describes whether a vote was created or safely replayed.
 */
final readonly class CastVoteOutcome {

  /**
   * Constructs the immutable outcome.
   */
  public function __construct(
    public VoteInterface $vote,
    public bool $replayed,
  ) {}

  /**
   * Creates an outcome for a newly persisted vote.
   */
  public static function created(VoteInterface $vote): self {
    return new self($vote, FALSE);
  }

  /**
   * Creates an outcome for an identical request replay.
   */
  public static function replayed(VoteInterface $vote): self {
    return new self($vote, TRUE);
  }

}
