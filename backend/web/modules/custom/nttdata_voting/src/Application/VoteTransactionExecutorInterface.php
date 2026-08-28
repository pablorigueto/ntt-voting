<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

/**
 * Executes the authoritative transactional portion of casting one vote.
 */
interface VoteTransactionExecutorInterface {

  /**
   * Validates current state and persists or replays a vote atomically.
   */
  public function execute(
    int $question_id,
    int $option_id,
    int $voter_id,
    VoteRequestContext $request_context,
  ): CastVoteOutcome;

}
