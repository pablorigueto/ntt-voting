<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Projection;

use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Application\VotingAvailabilityInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;

/**
 * Builds the user-specific voting status for a question detail response.
 */
final readonly class QuestionParticipationStatusProvider {

  private const VOTE_PERMISSION = 'cast nttdata voting api vote';

  /**
   * Constructs the status provider.
   */
  public function __construct(
    private VoteRepositoryInterface $voteRepository,
    private VotingAvailabilityInterface $availability,
  ) {}

  /**
   * Resolves participation without exposing internal identifiers.
   */
  public function for(
    QuestionInterface $question,
    AccountInterface $account,
  ): QuestionParticipationStatus {
    $accepting_votes = $this->availability->isAvailable($question);
    $question_id = (int) $question->id();
    $voter_id = (int) $account->id();
    if ($account->isAnonymous() || $question_id <= 0 || $voter_id <= 0) {
      return new QuestionParticipationStatus($accepting_votes, FALSE, FALSE);
    }

    $has_voted = $this->voteRepository->existsForQuestionAndVoter(
      $question_id,
      $voter_id,
    );

    return new QuestionParticipationStatus(
      $accepting_votes,
      $has_voted,
      $accepting_votes
        && !$has_voted
        && $account->hasPermission(self::VOTE_PERMISSION),
    );
  }

}
