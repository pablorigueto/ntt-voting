<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Observability;

use Drupal\Component\Uuid\UuidInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Manages request-scoped correlation and duration attributes.
 */
final readonly class ApiRequestTelemetry {

  public const REQUEST_ID_ATTRIBUTE = '_nttdata_voting_api_request_id';

  private const START_ATTRIBUTE = '_nttdata_voting_api_started_at';

  /**
   * Constructs the telemetry helper.
   */
  public function __construct(
    private UuidInterface $uuid,
  ) {}

  /**
   * Initializes telemetry attributes once per request.
   */
  public function start(Request $request): void {
    if ($request->attributes->has(self::REQUEST_ID_ATTRIBUTE)) {
      return;
    }

    $request->attributes->set(
      self::REQUEST_ID_ATTRIBUTE,
      $this->resolveRequestId($request),
    );
    $request->attributes->set(self::START_ATTRIBUTE, hrtime(TRUE));
  }

  /**
   * Gets the initialized request identifier.
   */
  public function requestId(Request $request): string {
    $this->start($request);
    return (string) $request->attributes->get(self::REQUEST_ID_ATTRIBUTE);
  }

  /**
   * Gets elapsed request time in milliseconds.
   */
  public function durationMilliseconds(Request $request): float {
    $started_at = $request->attributes->get(self::START_ATTRIBUTE);
    if (!is_int($started_at)) {
      return 0.0;
    }

    return round((hrtime(TRUE) - $started_at) / 1_000_000, 2);
  }

  /**
   * Accepts a valid client UUID or creates a server-side identifier.
   */
  private function resolveRequestId(Request $request): string {
    $requested_id = trim((string) $request->headers->get('X-Request-ID', ''));
    if ($this->isUuid($requested_id)) {
      return strtolower($requested_id);
    }

    return $this->uuid->generate();
  }

  /**
   * Validates a canonical UUID without accepting arbitrary log data.
   */
  private function isUuid(string $value): bool {
    return preg_match(
      '/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i',
      $value,
    ) === 1;
  }

}
