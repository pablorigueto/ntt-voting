<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

/**
 * Carries the idempotency identity of one vote request.
 */
final readonly class VoteRequestContext {

  /**
   * Constructs a validated request context.
   */
  private function __construct(
    public string $idempotencyKey,
    public string $requestHash,
    public ?string $correlationId,
  ) {}

  /**
   * Creates a deterministic context for a vote selection.
   */
  public static function fromSelection(
    int $question_id,
    int $option_id,
    int $voter_id,
    string $idempotency_key,
    ?string $correlation_id = NULL,
  ): self {
    $normalized_key = trim($idempotency_key);
    if ($normalized_key === '') {
      throw new \InvalidArgumentException('An idempotency key is required.');
    }

    return new self(
      $normalized_key,
      self::selectionHash($question_id, $option_id, $voter_id),
      self::normalizeCorrelationId($correlation_id),
    );
  }

  /**
   * Determines whether this context was created for the given selection.
   */
  public function matchesSelection(
    int $question_id,
    int $option_id,
    int $voter_id,
  ): bool {
    return hash_equals(
      $this->requestHash,
      self::selectionHash($question_id, $option_id, $voter_id),
    );
  }

  /**
   * Builds the request identity without retaining the raw selection values.
   */
  private static function selectionHash(
    int $question_id,
    int $option_id,
    int $voter_id,
  ): string {
    return hash('sha256', implode(':', [
      $question_id,
      $option_id,
      $voter_id,
    ]));
  }

  /**
   * Normalizes an optional transport correlation identifier.
   */
  private static function normalizeCorrelationId(?string $correlation_id): ?string {
    if ($correlation_id === NULL) {
      return NULL;
    }

    $normalized_id = trim($correlation_id);
    return $normalized_id === '' ? NULL : $normalized_id;
  }

}
