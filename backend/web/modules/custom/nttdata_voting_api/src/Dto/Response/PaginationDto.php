<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents bounded offset pagination metadata.
 */
final readonly class PaginationDto implements \JsonSerializable {

  /**
   * Constructs pagination metadata.
   */
  public function __construct(
    public int $offset,
    public int $limit,
    public int $total,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{offset: int, limit: int, total: int}
   *   The serialized pagination metadata.
   */
  public function jsonSerialize(): array {
    return [
      'offset' => $this->offset,
      'limit' => $this->limit,
      'total' => $this->total,
    ];
  }

}
