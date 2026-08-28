<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents a question in the paginated collection.
 */
final readonly class QuestionSummaryDto implements \JsonSerializable {

  /**
   * Constructs the summary DTO.
   */
  public function __construct(
    public string $id,
    public string $question,
    public bool $showResults,
    public bool $acceptingVotes,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{id: string, question: string, show_results: bool, accepting_votes: bool}
   *   The serialized question summary.
   */
  public function jsonSerialize(): array {
    return [
      'id' => $this->id,
      'question' => $this->question,
      'show_results' => $this->showResults,
      'accepting_votes' => $this->acceptingVotes,
    ];
  }

}
