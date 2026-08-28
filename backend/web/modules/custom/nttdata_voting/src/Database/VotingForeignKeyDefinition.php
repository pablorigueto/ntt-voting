<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

/**
 * Describes one managed physical foreign key without executing DDL.
 */
final readonly class VotingForeignKeyDefinition {

  /**
   * Constructs a foreign-key definition from trusted schema identifiers.
   *
   * @param string $name
   *   Prefix-safe physical constraint name.
   * @param string $sourceTable
   *   Referencing table.
   * @param list<string> $sourceColumns
   *   Ordered columns on the referencing table.
   * @param string $referencedTable
   *   Referenced table.
   * @param list<string> $referencedColumns
   *   Ordered columns on the referenced table.
   */
  public function __construct(
    public string $name,
    public string $sourceTable,
    public array $sourceColumns,
    public string $referencedTable,
    public array $referencedColumns,
  ) {
    if (
      $this->sourceColumns === []
      || count($this->sourceColumns) !== count($this->referencedColumns)
    ) {
      throw new \InvalidArgumentException(
        'Foreign-key columns must be non-empty and have matching cardinality.',
      );
    }
  }

  /**
   * Determines whether this constraint depends on a physical table.
   */
  public function dependsOnTable(string $table): bool {
    return $this->sourceTable === $table || $this->referencedTable === $table;
  }

  /**
   * Builds the prefix-aware Drupal DDL used to create this constraint.
   */
  public function createStatement(): string {
    return sprintf(
      'ALTER TABLE {%s} ADD CONSTRAINT [%s] FOREIGN KEY (%s) REFERENCES {%s} (%s) ON UPDATE RESTRICT ON DELETE RESTRICT',
      $this->sourceTable,
      $this->name,
      $this->identifierList($this->sourceColumns),
      $this->referencedTable,
      $this->identifierList($this->referencedColumns),
    );
  }

  /**
   * Builds a query that counts non-null references with no target row.
   */
  public function orphanCountStatement(): string {
    $join = [];
    foreach ($this->sourceColumns as $index => $source_column) {
      $join[] = sprintf(
        'child.[%s] = parent.[%s]',
        $source_column,
        $this->referencedColumns[$index],
      );
    }
    $non_null = array_map(
      static fn (string $column): string => sprintf(
        'child.[%s] IS NOT NULL',
        $column,
      ),
      $this->sourceColumns,
    );

    return sprintf(
      'SELECT COUNT(*) FROM {%s} child LEFT JOIN {%s} parent ON %s WHERE %s AND parent.[%s] IS NULL',
      $this->sourceTable,
      $this->referencedTable,
      implode(' AND ', $join),
      implode(' AND ', $non_null),
      $this->referencedColumns[0],
    );
  }

  /**
   * Formats trusted column names for Drupal's identifier escaping.
   *
   * @param list<string> $columns
   *   Column names.
   */
  private function identifierList(array $columns): string {
    return implode(', ', array_map(
      static fn (string $column): string => sprintf('[%s]', $column),
      $columns,
    ));
  }

}
