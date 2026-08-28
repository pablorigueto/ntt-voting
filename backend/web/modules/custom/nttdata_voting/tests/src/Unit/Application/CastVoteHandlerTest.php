<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Unit\Application;

use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Application\CastVoteHandler;
use Drupal\nttdata_voting\Application\CastVoteOutcome;
use Drupal\nttdata_voting\Application\VoteRequestContext;
use Drupal\nttdata_voting\Application\VoteTransactionExecutorInterface;
use Drupal\nttdata_voting\Application\VotingAvailabilityInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Entity\VoteInterface;
use Drupal\nttdata_voting\Event\VoteCastEvent;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Tests use-case orchestration around transactional vote persistence.
 */
#[Group('nttdata_voting')]
final class CastVoteHandlerTest extends UnitTestCase {

  /**
   * Fast-fail availability policy.
   */
  private VotingAvailabilityInterface&MockObject $availability;

  /**
   * UUID generator used for implicit request contexts.
   */
  private UuidInterface&MockObject $uuid;

  /**
   * Domain event dispatcher.
   */
  private EventDispatcherInterface&MockObject $eventDispatcher;

  /**
   * Cooperative voter and question lock.
   */
  private LockBackendInterface&MockObject $lock;

  /**
   * Authoritative transactional executor.
   */
  private VoteTransactionExecutorInterface&MockObject $transactionExecutor;

  /**
   * Handler under test.
   */
  private CastVoteHandler $handler;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->availability = $this->createMock(VotingAvailabilityInterface::class);
    $this->uuid = $this->createMock(UuidInterface::class);
    $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);
    $this->lock = $this->createMock(LockBackendInterface::class);
    $this->transactionExecutor = $this->createMock(
      VoteTransactionExecutorInterface::class,
    );
    $this->handler = new CastVoteHandler(
      $this->availability,
      $this->uuid,
      $this->eventDispatcher,
      $this->lock,
      $this->transactionExecutor,
    );
  }

  /**
   * Tests that a created vote is announced only after transactional success.
   */
  public function testDispatchesCreatedVoteAfterExecutorReturns(): void {
    [$question, $option, $voter] = $this->selection();
    $context = VoteRequestContext::fromSelection(
      10,
      20,
      30,
      'request-key',
      'correlation-id',
    );
    $vote = $this->createMock(VoteInterface::class);
    $executor_completed = FALSE;

    $this->expectEnabledVotingAndLockRelease();
    $this->transactionExecutor->expects($this->once())
      ->method('execute')
      ->with(10, 20, 30, $context)
      ->willReturnCallback(
        static function () use ($vote, &$executor_completed): CastVoteOutcome {
          $executor_completed = TRUE;
          return CastVoteOutcome::created($vote);
        },
      );
    $this->eventDispatcher->expects($this->once())
      ->method('dispatch')
      ->with(
        $this->callback(
          function (object $event) use ($vote, &$executor_completed): bool {
            $this->assertTrue($executor_completed);
            $this->assertInstanceOf(VoteCastEvent::class, $event);
            $this->assertSame($vote, $event->vote);
            $this->assertSame('correlation-id', $event->correlationId);
            return TRUE;
          },
        ),
        VoteCastEvent::NAME,
      )
      ->willReturnArgument(0);

    $outcome = $this->handler->castWithOutcome(
      $question,
      $option,
      $voter,
      $context,
    );

    $this->assertSame($vote, $outcome->vote);
    $this->assertFalse($outcome->replayed);
  }

  /**
   * Tests that an idempotent replay does not duplicate the domain event.
   */
  public function testDoesNotDispatchEventForReplay(): void {
    [$question, $option, $voter] = $this->selection();
    $context = VoteRequestContext::fromSelection(10, 20, 30, 'request-key');
    $vote = $this->createMock(VoteInterface::class);

    $this->expectEnabledVotingAndLockRelease();
    $this->transactionExecutor->expects($this->once())
      ->method('execute')
      ->willReturn(CastVoteOutcome::replayed($vote));
    $this->eventDispatcher->expects($this->never())->method('dispatch');

    $outcome = $this->handler->castWithOutcome(
      $question,
      $option,
      $voter,
      $context,
    );

    $this->assertSame($vote, $outcome->vote);
    $this->assertTrue($outcome->replayed);
  }

  /**
   * Tests rejection of an internally inconsistent idempotency context.
   */
  public function testRejectsContextForAnotherSelection(): void {
    [$question, $option, $voter] = $this->selection();
    $context = VoteRequestContext::fromSelection(10, 99, 30, 'request-key');

    $this->availability->method('isGloballyEnabled')->willReturn(TRUE);
    $this->lock->expects($this->never())->method('acquire');
    $this->transactionExecutor->expects($this->never())->method('execute');
    $this->eventDispatcher->expects($this->never())->method('dispatch');

    $this->expectException(\InvalidArgumentException::class);
    $this->handler->castWithOutcome($question, $option, $voter, $context);
  }

  /**
   * Tests that failure still releases the cooperative lock without an event.
   */
  public function testReleasesLockWhenTransactionFails(): void {
    [$question, $option, $voter] = $this->selection();
    $context = VoteRequestContext::fromSelection(10, 20, 30, 'request-key');
    $failure = new \RuntimeException('transaction failed');

    $this->expectEnabledVotingAndLockRelease();
    $this->transactionExecutor->expects($this->once())
      ->method('execute')
      ->willThrowException($failure);
    $this->eventDispatcher->expects($this->never())->method('dispatch');

    $this->expectExceptionObject($failure);
    $this->handler->castWithOutcome($question, $option, $voter, $context);
  }

  /**
   * Creates a valid persisted question, option, and voter selection.
   *
   * @return array{
   *   \Drupal\nttdata_voting\Entity\QuestionInterface,
   *   \Drupal\nttdata_voting\Entity\QuestionOptionInterface,
   *   \Drupal\Core\Session\AccountInterface
   *   }
   *   Selection test doubles.
   */
  private function selection(): array {
    $question = $this->createMock(QuestionInterface::class);
    $question->method('id')->willReturn(10);
    $option = $this->createMock(QuestionOptionInterface::class);
    $option->method('id')->willReturn(20);
    $voter = $this->createMock(AccountInterface::class);
    $voter->method('id')->willReturn(30);
    $voter->method('isAnonymous')->willReturn(FALSE);

    return [$question, $option, $voter];
  }

  /**
   * Configures the common successful preflight and lock expectations.
   */
  private function expectEnabledVotingAndLockRelease(): void {
    $this->availability->method('isGloballyEnabled')->willReturn(TRUE);
    $this->lock->expects($this->once())
      ->method('acquire')
      ->with('nttdata_voting.cast.10.30', 10.0)
      ->willReturn(TRUE);
    $this->lock->expects($this->once())
      ->method('release')
      ->with('nttdata_voting.cast.10.30');
  }

}
