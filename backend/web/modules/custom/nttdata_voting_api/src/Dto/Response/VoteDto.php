<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents a recorded vote without exposing internal or voter identifiers.
 */
final readonly class VoteDto implements \JsonSerializable {

  /**
   * Constructs the vote DTO.
   */
  public function __construct(
    public string $id,
    public string $questionId,
    public string $optionId,
    public string $createdAt,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{id: string, question_id: string, option_id: string, created_at: string}
   *   The serialized vote.
   */
  public function jsonSerialize(): array {
    return [
      'id' => $this->id,
      'question_id' => $this->questionId,
      'option_id' => $this->optionId,
      'created_at' => $this->createdAt,
    ];
  }

}
