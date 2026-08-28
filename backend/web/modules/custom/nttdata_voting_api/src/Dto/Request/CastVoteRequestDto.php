<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Represents the validated input needed to cast an API vote.
 */
final readonly class CastVoteRequestDto {

  /**
   * Constructs the request DTO.
   */
  public function __construct(
    #[Assert\NotBlank(message: 'The option_uuid field is required.')]
    #[Assert\Uuid(message: 'The option_uuid field must be a valid UUID.')]
    public string $optionUuid,
    #[Assert\NotBlank(message: 'The Idempotency-Key header is required.')]
    #[Assert\Length(
      min: 8,
      max: 64,
      minMessage: 'The Idempotency-Key header must contain at least {{ limit }} characters.',
      maxMessage: 'The Idempotency-Key header cannot exceed {{ limit }} characters.',
    )]
    #[Assert\Regex(
      pattern: '/^[\x21-\x7E]+$/',
      message: 'The Idempotency-Key header must contain visible ASCII characters only.',
    )]
    public string $idempotencyKey,
  ) {}

}
