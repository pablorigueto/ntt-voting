<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Transformer;

use Drupal\nttdata_voting\Application\VotingAvailabilityInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Repository\QuestionOptionRepositoryInterface;
use Drupal\nttdata_voting_api\Dto\Response\QuestionDetailDto;
use Drupal\nttdata_voting_api\Dto\Response\QuestionSummaryDto;
use Drupal\nttdata_voting_api\Projection\QuestionParticipationStatus;

/**
 * Maps questions to deliberately bounded public DTOs.
 */
final readonly class QuestionResponseTransformer {

  /**
   * Constructs the transformer.
   */
  public function __construct(
    private QuestionOptionRepositoryInterface $optionRepository,
    private QuestionOptionResponseTransformer $optionTransformer,
    private VotingAvailabilityInterface $availability,
  ) {}

  /**
   * Transforms one collection item.
   */
  public function transformSummary(
    QuestionInterface $question,
  ): QuestionSummaryDto {
    return new QuestionSummaryDto(
      $this->questionUuid($question),
      $question->getQuestion(),
      $question->shouldShowResults(),
      $this->availability->isAvailable($question),
    );
  }

  /**
   * Transforms one detailed question and only its active options.
   */
  public function transformDetail(
    QuestionInterface $question,
    QuestionParticipationStatus $participation,
  ): QuestionDetailDto {
    $options = $this->optionRepository->findActiveByQuestion(
      $this->questionId($question),
    );

    return new QuestionDetailDto(
      $this->questionUuid($question),
      $question->getQuestion(),
      $question->shouldShowResults(),
      $participation->acceptingVotes,
      $participation->hasVoted,
      $participation->canVote && $options !== [],
      array_map($this->optionTransformer->transform(...), $options),
    );
  }

  /**
   * Gets a required persisted question identifier.
   */
  private function questionId(QuestionInterface $question): int {
    $question_id = (int) $question->id();
    if ($question_id <= 0) {
      throw new \LogicException('A persisted question is required.');
    }

    return $question_id;
  }

  /**
   * Gets a required public question UUID.
   */
  private function questionUuid(QuestionInterface $question): string {
    $uuid = $question->uuid();
    if ($uuid === NULL || $uuid === '') {
      throw new \LogicException('A persisted question UUID is required.');
    }

    return $uuid;
  }

}
