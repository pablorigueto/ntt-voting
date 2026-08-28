<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Diagnostics;

/**
 * Represents one bounded diagnostic result.
 */
final readonly class DiagnosticItem {

  /**
   * Constructs the item.
   */
  public function __construct(
    public string $check,
    public string $value,
    public ?bool $healthy = NULL,
  ) {}

  /**
   * Gets a concise human-readable status.
   */
  public function status(): string {
    return match ($this->healthy) {
      TRUE => 'OK',
      FALSE => 'FAIL',
      NULL => 'INFO',
    };
  }

}
