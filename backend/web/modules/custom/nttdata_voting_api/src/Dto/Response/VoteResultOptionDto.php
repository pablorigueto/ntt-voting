<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents one aggregated result row.
 */
final readonly class VoteResultOptionDto implements \JsonSerializable {

  /**
   * Constructs the result row.
   */
  public function __construct(
    public string $id,
    public string $title,
    public int $votes,
    public float $percentage,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{id: string, title: string, votes: int, percentage: float}
   *   The serialized result row.
   */
  public function jsonSerialize(): array {
    return [
      'id' => $this->id,
      'title' => $this->title,
      'votes' => $this->votes,
      'percentage' => $this->percentage,
    ];
  }

}
