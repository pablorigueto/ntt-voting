<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Unit\Database;

use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Schema;
use Drupal\Core\Database\StatementInterface;
use Drupal\nttdata_voting\Database\VotingIntegrityManager;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests selective physical constraint maintenance.
 */
#[Group('nttdata_voting')]
final class VotingIntegrityManagerTest extends UnitTestCase {

  /**
   * Tests that table removal never drops unrelated foreign keys.
   *
   * @param string $table
   *   Table being removed.
   * @param list<string> $expected_names
   *   Constraint-name fragments expected in drop statements.
   * @param list<string> $unexpected_names
   *   Constraint-name fragments that must remain untouched.
   */
  #[DataProvider('tableDropCases')]
  public function testDropsOnlyConstraintsRelatedToTable(
    string $table,
    array $expected_names,
    array $unexpected_names,
  ): void {
    $queries = [];
    $manager = $this->managerWithExistingConstraints($queries);

    $manager->dropForTable($table);

    $drop_queries = array_values(array_filter(
      $queries,
      static fn (string $query): bool => str_contains(
        $query,
        ' DROP FOREIGN KEY ',
      ),
    ));
    $this->assertCount(count($expected_names), $drop_queries);
    $ddl = implode("\n", $drop_queries);
    foreach ($expected_names as $name) {
      $this->assertStringContainsString($name, $ddl);
    }
    foreach ($unexpected_names as $name) {
      $this->assertStringNotContainsString($name, $ddl);
    }
  }

  /**
   * Tests that complete cleanup retains its backwards-compatible behavior.
   */
  public function testDropsEveryManagedConstraintForCompleteCleanup(): void {
    $queries = [];
    $manager = $this->managerWithExistingConstraints($queries);

    $manager->drop();

    $drop_queries = array_filter(
      $queries,
      static fn (string $query): bool => str_contains(
        $query,
        ' DROP FOREIGN KEY ',
      ),
    );
    $this->assertCount(4, $drop_queries);
  }

  /**
   * Tests that unowned table names cannot trigger database access.
   */
  public function testIgnoresUnknownTable(): void {
    $database = $this->createMock(Connection::class);
    $database->expects($this->never())->method('driver');
    $database->expects($this->never())->method('query');

    (new VotingIntegrityManager($database))->dropForTable('unowned_table');
  }

  /**
   * Tests explicit rejection of orphaned legacy references before DDL.
   */
  public function testEnsureRejectsOrphanedReference(): void {
    $database = $this->createMock(Connection::class);
    $schema = $this->createMock(Schema::class);
    $schema->method('tableExists')->willReturn(TRUE);
    $database->method('driver')->willReturn('mysql');
    $database->method('getPrefix')->willReturn('');
    $database->method('schema')->willReturn($schema);
    $database->method('query')->willReturnCallback(
      function (string $query): StatementInterface {
        $value = str_contains($query, 'LEFT JOIN {nttdata_question} parent')
          ? 1
          : 0;
        return $this->statement($value);
      },
    );

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('orphaned references');
    (new VotingIntegrityManager($database))->ensure();
  }

  /**
   * Provides the physical dependency matrix for selective cleanup.
   *
   * @return iterable<string, array{string, list<string>, list<string>}>
   *   Table, expected constraints, and constraints that must remain.
   */
  public static function tableDropCases(): iterable {
    yield 'question' => [
      'nttdata_question',
      ['nttdata_option_question_fk_', 'nttdata_vote_question_fk_'],
      ['nttdata_vote_option_question_fk_', 'nttdata_vote_voter_fk_'],
    ];
    yield 'option' => [
      'nttdata_question_option',
      [
        'nttdata_option_question_fk_',
        'nttdata_vote_option_question_fk_',
      ],
      ['nttdata_vote_question_fk_', 'nttdata_vote_voter_fk_'],
    ];
    yield 'vote' => [
      'nttdata_vote',
      [
        'nttdata_vote_question_fk_',
        'nttdata_vote_option_question_fk_',
        'nttdata_vote_voter_fk_',
      ],
      ['nttdata_option_question_fk_'],
    ];
    yield 'user' => [
      'users',
      ['nttdata_vote_voter_fk_'],
      [
        'nttdata_option_question_fk_',
        'nttdata_vote_question_fk_',
        'nttdata_vote_option_question_fk_',
      ],
    ];
  }

  /**
   * Creates a manager whose known tables and constraints all exist.
   *
   * @param list<string> $queries
   *   Captured SQL by reference.
   */
  private function managerWithExistingConstraints(
    array &$queries,
  ): VotingIntegrityManager {
    $database = $this->createMock(Connection::class);
    $schema = $this->createMock(Schema::class);
    $statement = $this->statement(1);
    $schema->method('tableExists')->willReturn(TRUE);
    $database->method('driver')->willReturn('mysql');
    $database->method('getPrefix')->willReturn('');
    $database->method('schema')->willReturn($schema);
    $database->method('query')->willReturnCallback(
      static function (string $query) use (&$queries, $statement): StatementInterface {
        $queries[] = $query;
        return $statement;
      },
    );

    return new VotingIntegrityManager($database);
  }

  /**
   * Creates a scalar database statement result.
   *
   * @return \Drupal\Core\Database\StatementInterface&\Iterator<mixed, mixed>
   *   Statement whose first field contains the supplied scalar value.
   */
  private function statement(mixed $value): StatementInterface {
    $statement = $this->createMockForIntersectionOfInterfaces([
      StatementInterface::class,
      \Iterator::class,
    ]);
    $statement->method('fetchField')->willReturn($value);

    return $statement;
  }

}
