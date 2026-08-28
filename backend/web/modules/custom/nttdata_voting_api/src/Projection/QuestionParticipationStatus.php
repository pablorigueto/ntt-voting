<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Projection;

/**
 * Represents the authenticated user's participation in one question.
 */
final readonly class QuestionParticipationStatus {

  /**
   * Constructs the participation status.
   */
  public function __construct(
    public bool $acceptingVotes,
    public bool $hasVoted,
    public bool $canVote,
  ) {}

}
