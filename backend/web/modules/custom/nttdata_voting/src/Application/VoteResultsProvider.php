<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Repository\QuestionOptionRepositoryInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;

/**
 * Builds immutable result rows from repositories.
 */
final readonly class VoteResultsProvider implements VoteResultsProviderInterface {

  /**
   * Constructs the result provider.
   */
  public function __construct(
    private QuestionOptionRepositoryInterface $optionRepository,
    private VoteRepositoryInterface $voteRepository,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function forQuestion(QuestionInterface $question): array {
    $question_id = (int) $question->id();
    if ($question_id <= 0) {
      return [];
    }

    $counts = $this->voteRepository->countByQuestion($question_id);
    $total = array_sum($counts);
    $results = [];
    foreach ($this->optionRepository->findByQuestion($question_id) as $option) {
      $option_id = (int) $option->id();
      $results[] = new VoteResult(
        $option,
        $counts[$option_id] ?? 0,
        $total,
      );
    }

    return $results;
  }

}
