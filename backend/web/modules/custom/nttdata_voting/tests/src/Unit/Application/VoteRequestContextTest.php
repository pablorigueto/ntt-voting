<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Unit\Application;

use Drupal\nttdata_voting\Application\VoteRequestContext;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests deterministic vote request identity.
 */
#[Group('nttdata_voting')]
final class VoteRequestContextTest extends UnitTestCase {

  /**
   * Tests normalization and stable hashing.
   */
  public function testCreatesDeterministicContext(): void {
    $context = VoteRequestContext::fromSelection(
      10,
      20,
      30,
      ' request-key ',
      ' correlation-id ',
    );
    $same_selection = VoteRequestContext::fromSelection(
      10,
      20,
      30,
      'another-key',
    );

    $this->assertSame('request-key', $context->idempotencyKey);
    $this->assertSame('correlation-id', $context->correlationId);
    $this->assertSame($context->requestHash, $same_selection->requestHash);
    $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $context->requestHash);
    $this->assertTrue($context->matchesSelection(10, 20, 30));
    $this->assertFalse($context->matchesSelection(10, 21, 30));
    $this->assertFalse($context->matchesSelection(10, 20, 31));
  }

  /**
   * Tests that an empty transport key cannot reach persistence.
   */
  public function testRejectsEmptyKey(): void {
    $this->expectException(\InvalidArgumentException::class);
    VoteRequestContext::fromSelection(10, 20, 30, '  ');
  }

}
