<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

use Drupal\Core\Database\Connection;

/**
 * Maintains MySQL foreign keys that Drupal's Schema API only documents.
 */
final readonly class VotingIntegrityManager implements VotingIntegrityManagerInterface {

  /**
   * Constructs the integrity manager.
   */
  public function __construct(
    private Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function ensure(): void {
    if (!$this->canManageConstraints()) {
      return;
    }

    $this->assertRequiredReferencesAreValid();
    $this->ensureIndexes();
    $this->ensureRequiredColumns();

    foreach ($this->constraints() as $constraint) {
      if ($this->constraintExists($constraint->name)) {
        continue;
      }

      $this->database->query($constraint->createStatement());
    }
  }

  /**
   * {@inheritdoc}
   */
  public function drop(): void {
    $this->dropManagedConstraints();
  }

  /**
   * {@inheritdoc}
   */
  public function dropForTable(string $table): void {
    if (!in_array($table, VotingIntegrityCatalog::requiredTables(), TRUE)) {
      return;
    }

    $this->dropManagedConstraints($table);
  }

  /**
   * Removes every managed constraint or only those touching one table.
   */
  private function dropManagedConstraints(?string $related_table = NULL): void {
    if (!$this->isSupportedDatabase()) {
      return;
    }

    foreach (array_reverse($this->constraints()) as $constraint) {
      if (
        $related_table !== NULL
        && !$constraint->dependsOnTable($related_table)
      ) {
        continue;
      }
      if (!$this->tableExists($constraint->sourceTable)) {
        continue;
      }
      if (!$this->constraintExists($constraint->name)) {
        continue;
      }

      $this->database->query(sprintf(
        'ALTER TABLE {%s} DROP FOREIGN KEY [%s]',
        $constraint->sourceTable,
        $constraint->name,
      ));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function isEnforced(): bool {
    if (!$this->canManageConstraints()) {
      return FALSE;
    }

    foreach ($this->constraints() as $constraint) {
      if (!$this->constraintExists($constraint->name)) {
        return FALSE;
      }
    }

    return TRUE;
  }

  /**
   * Adds supporting keys without relying on implicit MySQL indexes.
   */
  private function ensureIndexes(): void {
    $schema = $this->database->schema();
    if (!$schema->indexExists(
      'nttdata_question_option',
      VotingIntegrityCatalog::OPTION_QUESTION_UNIQUE_KEY,
    )) {
      $schema->addUniqueKey(
        'nttdata_question_option',
        VotingIntegrityCatalog::OPTION_QUESTION_UNIQUE_KEY,
        ['id', 'question_id'],
      );
    }
    if (!$schema->indexExists(
      'nttdata_vote',
      VotingIntegrityCatalog::VOTE_OPTION_QUESTION_INDEX,
    )) {
      $this->database->query(sprintf(
        'ALTER TABLE {nttdata_vote} ADD INDEX [%s] ([option_id], [question_id])',
        VotingIntegrityCatalog::VOTE_OPTION_QUESTION_INDEX,
      ));
    }
  }

  /**
   * Makes mandatory references non-null at the physical schema level.
   */
  private function ensureRequiredColumns(): void {
    foreach (VotingIntegrityCatalog::requiredColumns() as $table => $table_columns) {
      foreach ($table_columns as $column) {
        if (!$this->columnIsNullable($table, $column)) {
          continue;
        }

        $this->database->query(sprintf(
          'ALTER TABLE {%s} MODIFY [%s] INT UNSIGNED NOT NULL',
          $table,
          $column,
        ));
      }
    }
  }

  /**
   * Rejects migration when legacy data cannot satisfy the new constraints.
   */
  private function assertRequiredReferencesAreValid(): void {
    foreach (VotingIntegrityCatalog::requiredColumns() as $table => $columns) {
      $condition = implode(' OR ', array_map(
        static fn (string $column): string => sprintf('[%s] IS NULL', $column),
        $columns,
      ));
      $count = (int) $this->fetchField(sprintf(
        'SELECT COUNT(*) FROM {%s} WHERE %s',
        $table,
        $condition,
      ));
      if ($count === 0) {
        continue;
      }

      throw new \RuntimeException(sprintf(
        'Table %s contains %d rows with missing mandatory references.',
        $table,
        $count,
      ));
    }

    foreach ($this->constraints() as $constraint) {
      $count = (int) $this->fetchField($constraint->orphanCountStatement());
      if ($count === 0) {
        continue;
      }

      throw new \RuntimeException(sprintf(
        'Constraint %s has %d orphaned references in table %s.',
        $constraint->name,
        $count,
        $constraint->sourceTable,
      ));
    }
  }

  /**
   * Returns physical constraint definitions with prefix-safe names.
   *
   * @return list<\Drupal\nttdata_voting\Database\VotingForeignKeyDefinition>
   *   Constraint definitions.
   */
  private function constraints(): array {
    return VotingIntegrityCatalog::foreignKeys($this->database->getPrefix());
  }

  /**
   * Determines whether physical constraints can be managed now.
   */
  private function canManageConstraints(): bool {
    if (!$this->isSupportedDatabase() || $this->isSimpletestDatabase()) {
      return FALSE;
    }

    foreach (VotingIntegrityCatalog::requiredTables() as $table) {
      if (!$this->tableExists($table)) {
        return FALSE;
      }
    }

    return TRUE;
  }

  /**
   * Determines whether the configured driver supports these DDL statements.
   */
  private function isSupportedDatabase(): bool {
    return $this->database->driver() === 'mysql';
  }

  /**
   * Avoids persistent cross-table constraints in Drupal's disposable schemas.
   */
  private function isSimpletestDatabase(): bool {
    if ($this->database->getPrefix() === '') {
      return FALSE;
    }

    return getenv('SIMPLETEST_DB') !== FALSE;
  }

  /**
   * Determines whether a prefixed table exists.
   */
  private function tableExists(string $table): bool {
    return $this->database->schema()->tableExists($table);
  }

  /**
   * Determines whether one managed constraint exists in the current schema.
   */
  private function constraintExists(string $name): bool {
    $value = $this->fetchField(
      <<<'SQL'
SELECT 1
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND CONSTRAINT_NAME = :name
  AND CONSTRAINT_TYPE = 'FOREIGN KEY'
SQL,
      [':name' => $name],
    );

    return $value !== FALSE;
  }

  /**
   * Determines whether one column still permits null values.
   */
  private function columnIsNullable(string $table, string $column): bool {
    $value = $this->fetchField(
      <<<'SQL'
SELECT IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = :table
  AND COLUMN_NAME = :column
SQL,
      [
        ':table' => $this->database->getPrefix() . $table,
        ':column' => $column,
      ],
    );

    return $value === 'YES';
  }

  /**
   * Executes a scalar query and rejects unexpected driver results.
   *
   * @param string $query
   *   The parameterized scalar query.
   * @param array<string, mixed> $arguments
   *   Query arguments.
   */
  private function fetchField(string $query, array $arguments = []): mixed {
    $statement = $this->database->query($query, $arguments);
    if ($statement === NULL) {
      throw new \RuntimeException('The database returned no query statement.');
    }

    return $statement->fetchField();
  }

}
