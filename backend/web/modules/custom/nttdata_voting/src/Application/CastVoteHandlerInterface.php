<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Entity\VoteInterface;

/**
 * Defines the central use case for recording a vote.
 */
interface CastVoteHandlerInterface {

  /**
   * Records one immutable vote for an authenticated account.
   *
   * @throws \Drupal\nttdata_voting\Exception\DuplicateVoteException
   * @throws \Drupal\nttdata_voting\Exception\InvalidVotingOptionException
   * @throws \Drupal\nttdata_voting\Exception\VotingUnavailableException
   */
  public function cast(
    QuestionInterface $question,
    QuestionOptionInterface $option,
    AccountInterface $voter,
    ?VoteRequestContext $request_context = NULL,
  ): VoteInterface;

  /**
   * Records a vote and reports whether the request was replayed.
   *
   * @throws \Drupal\nttdata_voting\Exception\DuplicateVoteException
   * @throws \Drupal\nttdata_voting\Exception\IdempotencyConflictException
   * @throws \Drupal\nttdata_voting\Exception\InvalidVotingOptionException
   * @throws \Drupal\nttdata_voting\Exception\VotingUnavailableException
   */
  public function castWithOutcome(
    QuestionInterface $question,
    QuestionOptionInterface $option,
    AccountInterface $voter,
    ?VoteRequestContext $request_context = NULL,
  ): CastVoteOutcome;

}
