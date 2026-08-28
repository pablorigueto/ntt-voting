<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Repository;

use Drupal\nttdata_voting\Entity\VoteInterface;

/**
 * Defines read operations for recorded votes.
 */
interface VoteRepositoryInterface {

  /**
   * Counts votes grouped by option for one question.
   *
   * @return array<int, int>
   *   Vote totals keyed by option ID.
   */
  public function countByQuestion(int $question_id): array;

  /**
   * Determines whether a question has recorded votes.
   */
  public function hasVotesForQuestion(int $question_id): bool;

  /**
   * Determines whether an option has recorded votes.
   */
  public function hasVotesForOption(int $option_id): bool;

  /**
   * Determines whether a user has voted on a question.
   */
  public function existsForQuestionAndVoter(int $question_id, int $voter_id): bool;

  /**
   * Finds a vote by the voter-scoped idempotency key.
   */
  public function findByIdempotencyKey(int $voter_id, string $key): ?VoteInterface;

}
