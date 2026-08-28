<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Represents validated offset pagination query parameters.
 */
final readonly class QuestionListQueryDto {

  public const DEFAULT_LIMIT = 20;

  public const MAX_LIMIT = 50;

  /**
   * Constructs the pagination DTO.
   */
  public function __construct(
    #[Assert\Regex(
      pattern: '/^\d+$/',
      message: 'The page[offset] parameter must be a non-negative integer.',
    )]
    public string $offset,
    #[Assert\Regex(
      pattern: '/^[1-9]\d*$/',
      message: 'The page[limit] parameter must be a positive integer.',
    )]
    #[Assert\Range(
      min: 1,
      max: self::MAX_LIMIT,
      notInRangeMessage: 'The page[limit] parameter must be between {{ min }} and {{ max }}.',
    )]
    public string $limit,
  ) {}

  /**
   * Gets the offset as a storage query integer.
   */
  public function offsetAsInt(): int {
    return (int) $this->offset;
  }

  /**
   * Gets the limit as a storage query integer.
   */
  public function limitAsInt(): int {
    return (int) $this->limit;
  }

}
