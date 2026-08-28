<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents aggregated results for a visible question.
 */
final readonly class QuestionResultsDto implements \JsonSerializable {

  /**
   * Constructs the results document.
   *
   * @param string $questionId
   *   Public question UUID.
   * @param int $totalVotes
   *   Total recorded votes.
   * @param list<\Drupal\nttdata_voting_api\Dto\Response\VoteResultOptionDto> $options
   *   Aggregated rows in display order.
   */
  public function __construct(
    public string $questionId,
    public int $totalVotes,
    public array $options,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{question_id: string, total_votes: int, options: list<VoteResultOptionDto>}
   *   The serialized results.
   */
  public function jsonSerialize(): array {
    return [
      'question_id' => $this->questionId,
      'total_votes' => $this->totalVotes,
      'options' => $this->options,
    ];
  }

}
