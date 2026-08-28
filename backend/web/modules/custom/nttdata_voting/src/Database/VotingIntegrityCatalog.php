<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

/**
 * Centralizes the relational metadata shared by schema maintenance paths.
 */
final class VotingIntegrityCatalog {

  public const OPTION_QUESTION_UNIQUE_KEY = 'nttdata_option__id_question';

  public const VOTE_OPTION_QUESTION_INDEX = 'nttdata_vote__option_question';

  /**
   * Prevents construction of a static metadata catalog.
   */
  private function __construct() {}

  /**
   * Gets every table required before constraints can be reconciled.
   *
   * @return list<string>
   *   Unprefixed Drupal table names.
   */
  public static function requiredTables(): array {
    return [
      'nttdata_question',
      'nttdata_question_option',
      'nttdata_vote',
      'users',
    ];
  }

  /**
   * Gets mandatory reference columns by table.
   *
   * @return array<string, list<string>>
   *   Required unprefixed columns.
   */
  public static function requiredColumns(): array {
    return [
      'nttdata_question_option' => ['question_id'],
      'nttdata_vote' => ['question_id', 'option_id', 'voter_id'],
    ];
  }

  /**
   * Gets every managed foreign key with prefix-safe physical names.
   *
   * @return list<\Drupal\nttdata_voting\Database\VotingForeignKeyDefinition>
   *   Managed foreign keys in creation order.
   */
  public static function foreignKeys(string $table_prefix): array {
    $suffix = substr(hash('sha256', $table_prefix), 0, 10);

    return [
      new VotingForeignKeyDefinition(
        sprintf('nttdata_option_question_fk_%s', $suffix),
        'nttdata_question_option',
        ['question_id'],
        'nttdata_question',
        ['id'],
      ),
      new VotingForeignKeyDefinition(
        sprintf('nttdata_vote_question_fk_%s', $suffix),
        'nttdata_vote',
        ['question_id'],
        'nttdata_question',
        ['id'],
      ),
      new VotingForeignKeyDefinition(
        sprintf('nttdata_vote_option_question_fk_%s', $suffix),
        'nttdata_vote',
        ['option_id', 'question_id'],
        'nttdata_question_option',
        ['id', 'question_id'],
      ),
      new VotingForeignKeyDefinition(
        sprintf('nttdata_vote_voter_fk_%s', $suffix),
        'nttdata_vote',
        ['voter_id'],
        'users',
        ['uid'],
      ),
    ];
  }

}
