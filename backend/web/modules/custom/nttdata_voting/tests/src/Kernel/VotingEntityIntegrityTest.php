<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Kernel;

use Drupal\Core\Database\Database;
use Drupal\Core\Database\DatabaseExceptionWrapper;
use Drupal\nttdata_voting\Cache\VotingCacheTags;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\KernelTests\KernelTestBase;
use Drupal\nttdata_voting\Application\CastVoteHandlerInterface;
use Drupal\nttdata_voting\Application\VoteRequestContext;
use Drupal\nttdata_voting\Application\VoteResultsProviderInterface;
use Drupal\nttdata_voting\Application\VoteResultVisibilityInterface;
use Drupal\nttdata_voting\Application\VotingContentDeletionManagerInterface;
use Drupal\nttdata_voting\Database\VotingAvailabilityLockInterface;
use Drupal\nttdata_voting\Entity\Question;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOption;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Entity\Vote;
use Drupal\nttdata_voting\Entity\VoteInterface;
use Drupal\nttdata_voting\Exception\VotingContentHasVotesException;
use Drupal\nttdata_voting\Exception\DuplicateVoteException;
use Drupal\nttdata_voting\Exception\IdempotencyConflictException;
use Drupal\nttdata_voting\Exception\InvalidVotingOptionException;
use Drupal\nttdata_voting\Exception\VotingUnavailableException;
use Drupal\nttdata_voting\Repository\QuestionOptionRepositoryInterface;
use Drupal\nttdata_voting\Repository\QuestionRepositoryInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests entity schemas and domain integrity constraints.
 */
#[Group('nttdata_voting')]
#[RunTestsInSeparateProcesses]
final class VotingEntityIntegrityTest extends KernelTestBase {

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
   * The authenticated voter used by tests.
   */
  private UserInterface $voter;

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
    $this->installConfig(['nttdata_voting']);

    $this->voter = User::create([
      'name' => 'voter',
      'mail' => 'voter@example.com',
      'status' => 1,
    ]);
    $this->voter->save();
  }

  /**
   * Tests that all expected indexes exist in a clean schema.
   */
  public function testSchemaIndexesExist(): void {
    $schema = Database::getConnection()->schema();

    $this->assertTrue($schema->indexExists('nttdata_question', 'nttdata_question__code'));
    $this->assertTrue($schema->indexExists('nttdata_question_option', 'nttdata_option__question_order'));
    $this->assertTrue($schema->indexExists('nttdata_question_option', 'nttdata_option__id_question'));
    $this->assertTrue($schema->indexExists('nttdata_vote', 'nttdata_vote__question_voter'));
    $this->assertTrue($schema->indexExists('nttdata_vote', 'nttdata_vote__voter_idempotency'));
    $this->assertTrue($schema->indexExists('nttdata_vote', 'nttdata_vote__question_option'));
    $this->assertTrue($schema->indexExists('nttdata_vote', 'nttdata_vote__option_question'));
  }

  /**
   * Tests repository aliases and their domain-oriented queries.
   */
  public function testRepositoriesAreAvailableAndReturnDomainEntities(): void {
    $question = $this->createQuestion('repository-contracts');
    $option = $this->createOption($question, 'Repository option');

    $question_repository = $this->container->get(QuestionRepositoryInterface::class);
    $option_repository = $this->container->get(QuestionOptionRepositoryInterface::class);
    $vote_repository = $this->container->get(VoteRepositoryInterface::class);

    $this->assertSame(
      $question->id(),
      $question_repository->findByUuid((string) $question->uuid())?->id(),
    );
    $this->assertSame(1, $question_repository->countActive());
    $this->assertSame([$question->id()], array_map(
      static fn (QuestionInterface $item): int|string|null => $item->id(),
      $question_repository->findActivePage(0, 20),
    ));
    $this->assertSame(
      $option->id(),
      $option_repository->findByUuid((string) $option->uuid())?->id(),
    );
    $this->assertSame([$option->id()], array_map(
      static fn (QuestionOptionInterface $item): int|string|null => $item->id(),
      $option_repository->findActiveByQuestion((int) $question->id()),
    ));
    $this->assertFalse($vote_repository->existsForQuestionAndVoter(
      (int) $question->id(),
      (int) $this->voter->id(),
    ));

    $vote = $this->createVote($question, $option, 'repository-request');

    $this->assertTrue($vote_repository->existsForQuestionAndVoter(
      (int) $question->id(),
      (int) $this->voter->id(),
    ));
    $this->assertTrue($vote_repository->hasVotesForQuestion((int) $question->id()));
    $this->assertTrue($vote_repository->hasVotesForOption((int) $option->id()));
    $this->assertSame(
      $vote->id(),
      $vote_repository->findByIdempotencyKey(
        (int) $this->voter->id(),
        'repository-request',
      )?->id(),
    );
  }

  /**
   * Tests the central vote use case and result aggregation.
   */
  public function testCastVoteHandlerRecordsAndAggregatesVote(): void {
    $question = $this->createQuestion('cast-vote');
    $first_option = $this->createOption($question, 'First');
    $second_option = $this->createOption($question, 'Second');

    $handler = $this->container->get(CastVoteHandlerInterface::class);
    $vote = $handler->cast($question, $second_option, $this->voter);

    $this->assertSame((int) $question->id(), $vote->getQuestionId());
    $this->assertSame((int) $second_option->id(), $vote->getOptionId());
    $this->assertSame((int) $this->voter->id(), $vote->getVoterId());

    $repository = $this->container->get(VoteRepositoryInterface::class);
    $this->assertSame([
      (int) $second_option->id() => 1,
    ], $repository->countByQuestion((int) $question->id()));

    $provider = $this->container->get(VoteResultsProviderInterface::class);
    $results = $provider->forQuestion($question);
    $this->assertCount(2, $results);
    $this->assertSame((int) $first_option->id(), (int) $results[0]->option->id());
    $this->assertSame(0, $results[0]->votes);
    $this->assertSame(0.0, $results[0]->percentage());
    $this->assertSame((int) $second_option->id(), (int) $results[1]->option->id());
    $this->assertSame(1, $results[1]->votes);
    $this->assertSame(100.0, $results[1]->percentage());

    $visibility = $this->container->get(VoteResultVisibilityInterface::class);
    $this->assertTrue($visibility->canView($question, $this->voter));
    $question->setShowResults(FALSE);
    $this->assertFalse($visibility->canView($question, $this->voter));
  }

  /**
   * Tests that the use case rejects a second vote.
   */
  public function testCastVoteHandlerRejectsDuplicateVote(): void {
    $question = $this->createQuestion('handler-duplicate');
    $option = $this->createOption($question, 'Only option');
    $handler = $this->container->get(CastVoteHandlerInterface::class);
    $handler->cast($question, $option, $this->voter);

    $this->expectException(DuplicateVoteException::class);
    $handler->cast($question, $option, $this->voter);
  }

  /**
   * Tests that an identical idempotent request returns the recorded vote.
   */
  public function testCastVoteHandlerReturnsIdempotentReplay(): void {
    $question = $this->createQuestion('handler-idempotent');
    $option = $this->createOption($question, 'Only option');
    $context = VoteRequestContext::fromSelection(
      (int) $question->id(),
      (int) $option->id(),
      (int) $this->voter->id(),
      'idempotent-request',
    );
    $handler = $this->container->get(CastVoteHandlerInterface::class);

    $created = $handler->castWithOutcome($question, $option, $this->voter, $context);
    $replayed = $handler->castWithOutcome($question, $option, $this->voter, $context);

    $this->assertFalse($created->replayed);
    $this->assertTrue($replayed->replayed);
    $this->assertSame($created->vote->id(), $replayed->vote->id());
  }

  /**
   * Tests that option changes invalidate only their question projection.
   */
  public function testOptionCacheInvalidationIsSelective(): void {
    $first_question = $this->createQuestion('cache-first');
    $first_option = $this->createOption($first_question, 'First');
    $second_question = $this->createQuestion('cache-second');
    $this->createOption($second_question, 'Second');
    $cache = $this->container->get('cache.default');
    $first_cid = 'nttdata-voting:first-options';
    $second_cid = 'nttdata-voting:second-options';
    $cache->set(
      $first_cid,
      'first',
      tags: [VotingCacheTags::questionOptions((int) $first_question->id())],
    );
    $cache->set(
      $second_cid,
      'second',
      tags: [VotingCacheTags::questionOptions((int) $second_question->id())],
    );

    $first_option->setTitle('First changed')->save();

    $this->assertFalse($cache->get($first_cid));
    $this->assertNotFalse($cache->get($second_cid));
  }

  /**
   * Tests rejection when a key is reused for another selection.
   */
  public function testCastVoteHandlerRejectsIdempotencyConflict(): void {
    $question = $this->createQuestion('handler-idempotency-conflict');
    $first_option = $this->createOption($question, 'First');
    $second_option = $this->createOption($question, 'Second');
    $handler = $this->container->get(CastVoteHandlerInterface::class);
    $handler->cast(
      $question,
      $first_option,
      $this->voter,
      VoteRequestContext::fromSelection(
        (int) $question->id(),
        (int) $first_option->id(),
        (int) $this->voter->id(),
        'reused-request-key',
      ),
    );

    $this->expectException(IdempotencyConflictException::class);
    $handler->cast(
      $question,
      $second_option,
      $this->voter,
      VoteRequestContext::fromSelection(
        (int) $question->id(),
        (int) $second_option->id(),
        (int) $this->voter->id(),
        'reused-request-key',
      ),
    );
  }

  /**
   * Tests that the use case rejects globally disabled voting.
   */
  public function testCastVoteHandlerRejectsGlobalShutdown(): void {
    $question = $this->createQuestion('handler-disabled');
    $option = $this->createOption($question, 'Only option');
    $this->container->get('config.factory')
      ->getEditable('nttdata_voting.settings')
      ->set('enabled', FALSE)
      ->save();

    $handler = $this->container->get(CastVoteHandlerInterface::class);
    $this->expectException(VotingUnavailableException::class);
    $handler->cast($question, $option, $this->voter);
  }

  /**
   * Tests that the transaction lock reads config from the database fail-closed.
   */
  public function testAvailabilityLockReadsAuthoritativeConfigRow(): void {
    $database = Database::getConnection();
    $lock = $this->container->get(VotingAvailabilityLockInterface::class);

    $transaction = $database->startTransaction();
    $this->assertTrue($lock->isEnabledForVote());
    $transaction->rollBack();

    $database->update('config')
      ->fields(['data' => serialize(['enabled' => FALSE])])
      ->condition('collection', '')
      ->condition('name', 'nttdata_voting.settings')
      ->execute();
    $transaction = $database->startTransaction();
    $this->assertFalse($lock->isEnabledForVote());
    $transaction->rollBack();

    $database->update('config')
      ->fields(['data' => 'malformed'])
      ->condition('collection', '')
      ->condition('name', 'nttdata_voting.settings')
      ->execute();
    $transaction = $database->startTransaction();
    $this->assertFalse($lock->isEnabledForVote());
    $transaction->rollBack();

    $database->delete('config')
      ->condition('collection', '')
      ->condition('name', 'nttdata_voting.settings')
      ->execute();
    $transaction = $database->startTransaction();
    $this->assertFalse($lock->isEnabledForVote());
    $transaction->rollBack();
  }

  /**
   * Tests that a settings write waits for an in-flight vote transaction.
   */
  public function testAvailabilityLockBlocksConfigWriteUntilVoteEnds(): void {
    $connection_info = Database::getConnectionInfo();
    $this->assertIsArray($connection_info);
    $this->assertArrayHasKey('default', $connection_info);
    Database::addConnectionInfo(
      'availability_lock_writer',
      'default',
      $connection_info['default'],
    );
    $writer = Database::getConnection('default', 'availability_lock_writer');
    $writer->query('SET SESSION innodb_lock_wait_timeout = 1');
    $database = Database::getConnection();
    $transaction = $database->startTransaction();

    try {
      $lock = $this->container->get(VotingAvailabilityLockInterface::class);
      $this->assertTrue($lock->isEnabledForVote());
      try {
        $writer->update('config')
          ->fields(['data' => serialize(['enabled' => FALSE])])
          ->condition('collection', '')
          ->condition('name', 'nttdata_voting.settings')
          ->execute();
        $this->fail('The config write was not blocked by the shared lock.');
      }
      catch (DatabaseExceptionWrapper $exception) {
        $this->assertStringContainsString(
          'Lock wait timeout exceeded',
          $exception->getMessage(),
        );
      }

      $transaction->rollBack();
      $updated = $writer->update('config')
        ->fields(['data' => serialize(['enabled' => FALSE])])
        ->condition('collection', '')
        ->condition('name', 'nttdata_voting.settings')
        ->execute();
      $this->assertSame(1, $updated);
    }
    finally {
      if ($database->inTransaction()) {
        $transaction->rollBack();
      }
      Database::closeConnection('default', 'availability_lock_writer');
      Database::removeConnection('availability_lock_writer');
    }
  }

  /**
   * Tests that the use case rejects inactive questions.
   */
  public function testCastVoteHandlerRejectsInactiveQuestion(): void {
    $question = $this->createQuestion('handler-inactive');
    $question->setActive(FALSE)->save();
    $option = $this->createOption($question, 'Only option');

    $handler = $this->container->get(CastVoteHandlerInterface::class);
    $this->expectException(VotingUnavailableException::class);
    $handler->cast($question, $option, $this->voter);
  }

  /**
   * Tests that the use case rejects an option from another question.
   */
  public function testCastVoteHandlerRejectsInvalidOption(): void {
    $question = $this->createQuestion('handler-question');
    $other_question = $this->createQuestion('handler-other-question');
    $other_option = $this->createOption($other_question, 'Other option');

    $handler = $this->container->get(CastVoteHandlerInterface::class);
    $this->expectException(InvalidVotingOptionException::class);
    $handler->cast($question, $other_option, $this->voter);
  }

  /**
   * Tests that safe deletion cascades to unvoted options.
   */
  public function testDeletionManagerCascadesUnvotedOptions(): void {
    $question = $this->createQuestion('safe-deletion');
    $first_option = $this->createOption($question, 'First');
    $second_option = $this->createOption($question, 'Second');

    $manager = $this->container->get(VotingContentDeletionManagerInterface::class);
    $manager->deleteQuestion($question);

    $question_storage = $this->container->get('entity_type.manager')
      ->getStorage('nttdata_question');
    $option_storage = $this->container->get('entity_type.manager')
      ->getStorage('nttdata_question_option');
    $this->assertNull($question_storage->load((int) $question->id()));
    $this->assertNull($option_storage->load((int) $first_option->id()));
    $this->assertNull($option_storage->load((int) $second_option->id()));
  }

  /**
   * Tests that safe deletion rejects questions with recorded votes.
   */
  public function testDeletionManagerRejectsVotedQuestion(): void {
    $question = $this->createQuestion('protected-deletion');
    $option = $this->createOption($question, 'Protected');
    $this->createVote($question, $option, 'protected-request');

    $manager = $this->container->get(VotingContentDeletionManagerInterface::class);

    $this->expectException(VotingContentHasVotesException::class);
    $manager->deleteQuestion($question);
  }

  /**
   * Tests that stable question codes are normalized and database-unique.
   */
  public function testQuestionCodeIsNormalizedAndUnique(): void {
    $question = $this->createQuestion('  Favorite-Color  ');
    $this->assertSame('favorite-color', $question->getCode());

    $this->expectException(EntityStorageException::class);
    $this->createQuestion('favorite-color');
  }

  /**
   * Tests that the database rejects two votes by the same user and question.
   */
  public function testDatabaseRejectsDuplicateVote(): void {
    $question = $this->createQuestion('database-integrity');
    $first_option = $this->createOption($question, 'First');
    $second_option = $this->createOption($question, 'Second');

    $this->createVote($question, $first_option, 'request-one');

    $this->expectException(EntityStorageException::class);
    $this->createVote($question, $second_option, 'request-two');
  }

  /**
   * Tests that an option from another question is rejected by validation.
   */
  public function testOptionMustBelongToQuestion(): void {
    $question = $this->createQuestion('expected-question');
    $other_question = $this->createQuestion('other-question');
    $other_option = $this->createOption($other_question, 'Other option');

    $vote = $this->newVote($question, $other_option, 'wrong-option');
    $violations = $vote->validate();

    $this->assertCount(1, $violations);
    $violation = $violations->get(0);
    $this->assertSame('option_id', $violation->getPropertyPath());
    $this->assertSame(
      'The selected option does not belong to the question.',
      (string) $violation->getMessage(),
    );
  }

  /**
   * Tests that a recorded vote cannot be updated.
   */
  public function testRecordedVoteIsImmutable(): void {
    $question = $this->createQuestion('immutable-vote');
    $option = $this->createOption($question, 'Only option');
    $vote = $this->createVote($question, $option, 'immutable-request');

    $vote->set('request_hash', hash('sha256', 'changed'));

    $this->expectException(EntityStorageException::class);
    $this->expectExceptionMessage('Recorded votes are immutable.');
    $vote->save();
  }

  /**
   * Creates and saves a question.
   */
  private function createQuestion(string $code): QuestionInterface {
    $question = Question::create([
      'code' => $code,
      'question' => sprintf('Question %s?', trim($code)),
      'uid' => $this->voter->id(),
    ]);
    $question->save();

    return $question;
  }

  /**
   * Creates and saves an option.
   */
  private function createOption(
    QuestionInterface $question,
    string $title,
  ): QuestionOptionInterface {
    $option = QuestionOption::create([
      'question_id' => $question->id(),
      'title' => $title,
    ]);
    $option->save();

    return $option;
  }

  /**
   * Creates and saves a vote.
   */
  private function createVote(
    QuestionInterface $question,
    QuestionOptionInterface $option,
    string $key,
  ): VoteInterface {
    $vote = $this->newVote($question, $option, $key);
    $vote->save();

    return $vote;
  }

  /**
   * Creates an unsaved vote.
   */
  private function newVote(
    QuestionInterface $question,
    QuestionOptionInterface $option,
    string $key,
  ): VoteInterface {
    return Vote::create([
      'question_id' => $question->id(),
      'option_id' => $option->id(),
      'voter_id' => $this->voter->id(),
      'idempotency_key' => $key,
      'request_hash' => hash('sha256', $key),
    ]);
  }

}
