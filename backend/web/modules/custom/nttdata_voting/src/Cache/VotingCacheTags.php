<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Cache;

/**
 * Builds stable cache tags for voting projections.
 */
final class VotingCacheTags {

  /**
   * Prevents utility class instantiation.
   */
  private function __construct() {}

  /**
   * Gets the tag for one question's option projection.
   */
  public static function questionOptions(int $question_id): string {
    return sprintf('nttdata_voting:question:%d:options', $question_id);
  }

  /**
   * Gets the tag for one question's result projection.
   */
  public static function questionResults(int $question_id): string {
    return sprintf('nttdata_voting:question:%d:results', $question_id);
  }

}
