<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents the complete question collection response document.
 */
final readonly class QuestionCollectionDto implements \JsonSerializable {

  /**
   * Constructs the collection document.
   *
   * @param list<\Drupal\nttdata_voting_api\Dto\Response\QuestionSummaryDto> $data
   *   Question summaries.
   * @param \Drupal\nttdata_voting_api\Dto\Response\PaginationDto $meta
   *   Pagination metadata.
   */
  public function __construct(
    public array $data,
    public PaginationDto $meta,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{data: list<QuestionSummaryDto>, meta: PaginationDto}
   *   The serialized collection document.
   */
  public function jsonSerialize(): array {
    return [
      'data' => $this->data,
      'meta' => $this->meta,
    ];
  }

}
