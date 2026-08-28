<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Unit\Application;

use Drupal\nttdata_voting\Application\QuestionLifecycleManager;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Event\QuestionArchivedEvent;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Tests question lifecycle transitions and event dispatching.
 */
#[CoversClass(QuestionLifecycleManager::class)]
#[Group('nttdata_voting')]
final class QuestionLifecycleManagerTest extends UnitTestCase {

  /**
   * Tests archiving an active question.
   */
  public function testArchiveChangesStateAndDispatchesEvent(): void {
    $question = $this->createMock(QuestionInterface::class);
    $question->method('isActive')->willReturn(TRUE);
    $question->expects($this->once())
      ->method('setActive')
      ->with(FALSE)
      ->willReturnSelf();
    $question->expects($this->once())->method('save');

    $dispatcher = $this->createMock(EventDispatcherInterface::class);
    $dispatcher->expects($this->once())
      ->method('dispatch')
      ->with(
        $this->callback(static fn (object $event): bool =>
          $event instanceof QuestionArchivedEvent
          && $event->question === $question),
        QuestionArchivedEvent::NAME,
      )
      ->willReturnCallback(static fn (object $event): object => $event);

    $manager = new QuestionLifecycleManager($dispatcher);

    $this->assertTrue($manager->archive($question));
  }

  /**
   * Tests that archiving is idempotent.
   */
  public function testArchiveReturnsEarlyWhenAlreadyArchived(): void {
    $question = $this->createMock(QuestionInterface::class);
    $question->method('isActive')->willReturn(FALSE);
    $question->expects($this->never())->method('setActive');
    $question->expects($this->never())->method('save');

    $dispatcher = $this->createMock(EventDispatcherInterface::class);
    $dispatcher->expects($this->never())->method('dispatch');

    $manager = new QuestionLifecycleManager($dispatcher);

    $this->assertFalse($manager->archive($question));
  }

}
