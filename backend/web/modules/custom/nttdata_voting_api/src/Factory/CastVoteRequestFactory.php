<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Factory;

use Drupal\nttdata_voting_api\Dto\Request\CastVoteRequestDto;
use Drupal\nttdata_voting_api\Exception\ApiValidationException;
use Symfony\Component\HttpFoundation\Request;

/**
 * Builds a vote request DTO from transport input.
 */
final readonly class CastVoteRequestFactory {

  /**
   * Creates the immutable request DTO.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   Current HTTP request.
   * @param array<string, mixed> $payload
   *   Decoded JSON object.
   */
  public function create(Request $request, array $payload): CastVoteRequestDto {
    $this->guardKnownFields($payload);
    $option_uuid = $payload['option_uuid'] ?? '';

    return new CastVoteRequestDto(
      is_string($option_uuid) ? trim($option_uuid) : '',
      trim((string) $request->headers->get('Idempotency-Key', '')),
    );
  }

  /**
   * Rejects fields outside the documented request contract.
   *
   * @param array<string, mixed> $payload
   *   Decoded JSON object.
   */
  private function guardKnownFields(array $payload): void {
    $unknown_fields = array_diff(array_keys($payload), ['option_uuid']);
    if ($unknown_fields === []) {
      return;
    }

    sort($unknown_fields);
    throw new ApiValidationException([
      'request' => [
        sprintf(
          'Unknown field(s): %s.',
          implode(', ', $unknown_fields),
        ),
      ],
    ]);
  }

}
