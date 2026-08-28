<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

/**
 * Maintains physical relational constraints for voting data.
 */
interface VotingIntegrityManagerInterface {

  /**
   * Creates every required constraint when the voting tables are available.
   */
  public function ensure(): void;

  /**
   * Removes every managed constraint during complete module cleanup.
   */
  public function drop(): void;

  /**
   * Removes only constraints related to a table before it is uninstalled.
   */
  public function dropForTable(string $table): void;

  /**
   * Determines whether every managed constraint is active.
   */
  public function isEnforced(): bool;

}
