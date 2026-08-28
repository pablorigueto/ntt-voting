<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Unit\Database;

use Drupal\nttdata_voting\Database\VotingForeignKeyDefinition;
use Drupal\nttdata_voting\Database\VotingIntegrityCatalog;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests centralized relational metadata without a database connection.
 */
#[Group('nttdata_voting')]
final class VotingIntegrityCatalogTest extends UnitTestCase {

  /**
   * Tests the complete foreign-key dependency matrix.
   */
  public function testForeignKeyDependenciesAreSelective(): void {
    $constraints = VotingIntegrityCatalog::foreignKeys('test_prefix_');
    $this->assertCount(4, $constraints);

    $this->assertDependencies(
      $constraints[0],
      ['nttdata_question_option', 'nttdata_question'],
    );
    $this->assertDependencies(
      $constraints[1],
      ['nttdata_vote', 'nttdata_question'],
    );
    $this->assertDependencies(
      $constraints[2],
      ['nttdata_vote', 'nttdata_question_option'],
    );
    $this->assertDependencies(
      $constraints[3],
      ['nttdata_vote', 'users'],
    );
  }

  /**
   * Tests prefix-safe names and SQL for the composite option reference.
   */
  public function testBuildsPrefixSafeConstraintMetadata(): void {
    $first = VotingIntegrityCatalog::foreignKeys('first_');
    $same = VotingIntegrityCatalog::foreignKeys('first_');
    $other = VotingIntegrityCatalog::foreignKeys('other_');
    $this->assertSame($first[2]->name, $same[2]->name);
    $this->assertNotSame($first[2]->name, $other[2]->name);
    $this->assertMatchesRegularExpression(
      '/^nttdata_vote_option_question_fk_[a-f0-9]{10}$/',
      $first[2]->name,
    );
    $this->assertSame(
      sprintf(
        'ALTER TABLE {nttdata_vote} ADD CONSTRAINT [%s] FOREIGN KEY ([option_id], [question_id]) REFERENCES {nttdata_question_option} ([id], [question_id]) ON UPDATE RESTRICT ON DELETE RESTRICT',
        $first[2]->name,
      ),
      $first[2]->createStatement(),
    );
    $this->assertStringContainsString(
      'child.[option_id] = parent.[id] AND child.[question_id] = parent.[question_id]',
      $first[2]->orphanCountStatement(),
    );
  }

  /**
   * Tests required tables and reference columns shared by schema consumers.
   */
  public function testExposesRequiredSchemaMetadata(): void {
    $this->assertSame(
      [
        'nttdata_question',
        'nttdata_question_option',
        'nttdata_vote',
        'users',
      ],
      VotingIntegrityCatalog::requiredTables(),
    );
    $this->assertSame(
      [
        'nttdata_question_option' => ['question_id'],
        'nttdata_vote' => ['question_id', 'option_id', 'voter_id'],
      ],
      VotingIntegrityCatalog::requiredColumns(),
    );
  }

  /**
   * Tests rejection of malformed composite metadata.
   */
  public function testRejectsMismatchedColumns(): void {
    $this->expectException(\InvalidArgumentException::class);
    new VotingForeignKeyDefinition(
      'invalid_fk',
      'source',
      ['first', 'second'],
      'target',
      ['id'],
    );
  }

  /**
   * Asserts one constraint depends on only the expected table pair.
   *
   * @param \Drupal\nttdata_voting\Database\VotingForeignKeyDefinition $constraint
   *   Constraint to inspect.
   * @param list<string> $expected
   *   Expected source and referenced tables.
   */
  private function assertDependencies(
    VotingForeignKeyDefinition $constraint,
    array $expected,
  ): void {
    foreach (VotingIntegrityCatalog::requiredTables() as $table) {
      $this->assertSame(
        in_array($table, $expected, TRUE),
        $constraint->dependsOnTable($table),
        sprintf('%s dependency on %s', $constraint->name, $table),
      );
    }
  }

}
