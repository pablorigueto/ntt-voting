<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Transformer;

use Drupal\nttdata_voting\Application\VoteResult;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting_api\Dto\Response\QuestionResultsDto;
use Drupal\nttdata_voting_api\Dto\Response\VoteResultOptionDto;

/**
 * Maps aggregate domain results to the public API contract.
 */
final readonly class QuestionResultsResponseTransformer {

  /**
   * Transforms all result rows for one question.
   *
   * @param \Drupal\nttdata_voting\Entity\QuestionInterface $question
   *   Result question.
   * @param list<\Drupal\nttdata_voting\Application\VoteResult> $results
   *   Aggregated result rows.
   */
  public function transform(
    QuestionInterface $question,
    array $results,
  ): QuestionResultsDto {
    return new QuestionResultsDto(
      $this->requiredUuid($question->uuid()),
      $this->totalVotes($results),
      array_map($this->transformOption(...), $results),
    );
  }

  /**
   * Transforms one result row.
   */
  private function transformOption(VoteResult $result): VoteResultOptionDto {
    return new VoteResultOptionDto(
      $this->requiredUuid($result->option->uuid()),
      $result->option->getTitle(),
      $result->votes,
      $result->percentage(),
    );
  }

  /**
   * Gets the shared total from the aggregate result rows.
   *
   * @param list<\Drupal\nttdata_voting\Application\VoteResult> $results
   *   Aggregated result rows.
   */
  private function totalVotes(array $results): int {
    return $results[0]->totalVotes ?? 0;
  }

  /**
   * Gets a required public UUID.
   */
  private function requiredUuid(?string $uuid): string {
    if ($uuid === NULL || $uuid === '') {
      throw new \LogicException('A persisted entity UUID is required.');
    }

    return $uuid;
  }

}
