<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Exception;

/**
 * Signals reuse of an idempotency key for a different request.
 */
final class IdempotencyConflictException extends \DomainException {

  /**
   * Creates a conflict without exposing the client key.
   */
  public static function forReusedKey(): self {
    return new self('The idempotency key was already used for another request.');
  }

}
