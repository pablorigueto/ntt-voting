<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\nttdata_voting\Entity\QuestionOptionInterface;

/**
 * Represents one option in an aggregated voting result.
 */
final readonly class VoteResult {

  /**
   * Constructs a result row.
   */
  public function __construct(
    public QuestionOptionInterface $option,
    public int $votes,
    public int $totalVotes,
  ) {}

  /**
   * Gets the percentage of all votes assigned to this option.
   */
  public function percentage(): float {
    if ($this->totalVotes === 0) {
      return 0.0;
    }

    return round(($this->votes / $this->totalVotes) * 100, 2);
  }

}
