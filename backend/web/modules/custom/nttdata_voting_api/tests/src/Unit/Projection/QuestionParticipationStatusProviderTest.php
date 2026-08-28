<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\Projection;

use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Application\VotingAvailabilityInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;
use Drupal\nttdata_voting_api\Projection\QuestionParticipationStatusProvider;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the personalized question participation projection.
 */
#[Group('nttdata_voting_api')]
final class QuestionParticipationStatusProviderTest extends UnitTestCase {

  /**
   * Tests availability, permission, and existing-vote decisions together.
   */
  public function testParticipationStatus(): void {
    $question = $this->createMock(QuestionInterface::class);
    $question->method('id')->willReturn(42);
    $account = $this->createMock(AccountInterface::class);
    $account->method('id')->willReturn(7);
    $account->method('isAnonymous')->willReturn(FALSE);
    $account->method('hasPermission')->willReturn(TRUE);
    $votes = $this->createMock(VoteRepositoryInterface::class);
    $votes->expects($this->exactly(2))
      ->method('existsForQuestionAndVoter')
      ->with(42, 7)
      ->willReturnOnConsecutiveCalls(FALSE, TRUE);
    $availability = $this->createMock(VotingAvailabilityInterface::class);
    $availability->method('isAvailable')->willReturn(TRUE);
    $provider = new QuestionParticipationStatusProvider($votes, $availability);

    $eligible = $provider->for($question, $account);
    $this->assertTrue($eligible->acceptingVotes);
    $this->assertFalse($eligible->hasVoted);
    $this->assertTrue($eligible->canVote);

    $completed = $provider->for($question, $account);
    $this->assertTrue($completed->acceptingVotes);
    $this->assertTrue($completed->hasVoted);
    $this->assertFalse($completed->canVote);
  }

  /**
   * Tests that anonymous users never trigger a vote lookup.
   */
  public function testAnonymousAccountCannotVote(): void {
    $question = $this->createMock(QuestionInterface::class);
    $question->method('id')->willReturn(42);
    $account = $this->createMock(AccountInterface::class);
    $account->method('id')->willReturn(0);
    $account->method('isAnonymous')->willReturn(TRUE);
    $votes = $this->createMock(VoteRepositoryInterface::class);
    $votes->expects($this->never())->method('existsForQuestionAndVoter');
    $availability = $this->createMock(VotingAvailabilityInterface::class);
    $availability->method('isAvailable')->willReturn(TRUE);

    $status = (new QuestionParticipationStatusProvider($votes, $availability))
      ->for($question, $account);

    $this->assertTrue($status->acceptingVotes);
    $this->assertFalse($status->hasVoted);
    $this->assertFalse($status->canVote);
  }

}
