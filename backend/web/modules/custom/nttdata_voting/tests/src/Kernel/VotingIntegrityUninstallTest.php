<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Kernel;

use Drupal\Core\Database\Database;
use Drupal\KernelTests\KernelTestBase;
use Drupal\nttdata_voting\Database\VotingForeignKeyDefinition;
use Drupal\nttdata_voting\Database\VotingIntegrityCatalog;
use Drupal\nttdata_voting\Database\VotingIntegrityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests selective foreign-key cleanup during real entity schema removal.
 */
#[Group('nttdata_voting')]
#[RunTestsInSeparateProcesses]
final class VotingIntegrityUninstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'nttdata_voting',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('nttdata_question');
    $this->installEntitySchema('nttdata_question_option');
    $this->installEntitySchema('nttdata_vote');
  }

  /**
   * Tests that uninstalling one entity preserves unrelated constraints.
   *
   * @param string $entity_type_id
   *   Entity type to uninstall.
   * @param list<string> $expected_relations
   *   Relations expected to remain enforced.
   */
  #[DataProvider('entityTypeCases')]
  public function testEntityTypeUninstallIsSelective(
    string $entity_type_id,
    array $expected_relations,
  ): void {
    $database = Database::getConnection();
    if ($database->driver() !== 'mysql') {
      $this->markTestSkipped('Physical foreign keys require MySQL.');
    }

    $manager = $this->container->get(VotingIntegrityManagerInterface::class);
    $original_simpletest_db = getenv('SIMPLETEST_DB');
    try {
      putenv('SIMPLETEST_DB');
      $manager->ensure();
      $this->assertTrue($manager->isEnforced());
      $this->restoreSimpletestDatabase($original_simpletest_db);

      $entity_type_manager = $this->container->get('entity_type.manager');
      $entity_type = $entity_type_manager->getDefinition($entity_type_id);
      $this->container->get('entity.definition_update_manager')
        ->uninstallEntityType($entity_type);

      $tables = [
        'nttdata_question' => 'nttdata_question',
        'nttdata_question_option' => 'nttdata_question_option',
        'nttdata_vote' => 'nttdata_vote',
      ];
      foreach ($tables as $id => $table) {
        $this->assertSame(
          $id !== $entity_type_id,
          $database->schema()->tableExists($table),
          sprintf('Unexpected table state for %s.', $table),
        );
      }

      foreach (VotingIntegrityCatalog::foreignKeys($database->getPrefix()) as $constraint) {
        $relation = $this->relationKey($constraint);
        $this->assertSame(
          in_array($relation, $expected_relations, TRUE),
          $this->constraintExists($constraint->name),
          sprintf('Unexpected constraint state for %s.', $relation),
        );
      }
    }
    finally {
      $this->restoreSimpletestDatabase($original_simpletest_db);
      $manager->drop();
    }
  }

  /**
   * Provides expected relations after each entity table is removed.
   *
   * @return iterable<string, array{string, list<string>}>
   *   Entity type and relations that must remain.
   */
  public static function entityTypeCases(): iterable {
    yield 'question' => [
      'nttdata_question',
      [
        'nttdata_vote(option_id,question_id)->nttdata_question_option(id,question_id)',
        'nttdata_vote(voter_id)->users(uid)',
      ],
    ];
    yield 'option' => [
      'nttdata_question_option',
      [
        'nttdata_vote(question_id)->nttdata_question(id)',
        'nttdata_vote(voter_id)->users(uid)',
      ],
    ];
    yield 'vote' => [
      'nttdata_vote',
      [
        'nttdata_question_option(question_id)->nttdata_question(id)',
      ],
    ];
  }

  /**
   * Builds a stable semantic key for one relationship.
   */
  private function relationKey(VotingForeignKeyDefinition $definition): string {
    return sprintf(
      '%s(%s)->%s(%s)',
      $definition->sourceTable,
      implode(',', $definition->sourceColumns),
      $definition->referencedTable,
      implode(',', $definition->referencedColumns),
    );
  }

  /**
   * Determines whether a physical constraint exists in the test schema.
   */
  private function constraintExists(string $name): bool {
    $statement = Database::getConnection()->query(
      <<<'SQL'
SELECT 1
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND CONSTRAINT_NAME = :name
  AND CONSTRAINT_TYPE = 'FOREIGN KEY'
SQL,
      [':name' => $name],
    );
    $this->assertNotNull($statement);

    return $statement->fetchField() !== FALSE;
  }

  /**
   * Restores the exact test database guard environment value.
   */
  private function restoreSimpletestDatabase(string|false $value): void {
    if ($value === FALSE) {
      putenv('SIMPLETEST_DB');
      return;
    }

    putenv('SIMPLETEST_DB=' . $value);
  }

}
