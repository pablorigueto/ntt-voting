<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\RateLimit;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Flood\FloodInterface;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimiter;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests common API Flood consumption and policy selection.
 */
#[Group('nttdata_voting_api')]
final class ApiRateLimiterTest extends UnitTestCase {

  /**
   * Tests that every supported mutating method uses the write policy.
   */
  #[DataProvider('writeMethodProvider')]
  public function testMutatingMethodsConsumeWritePolicy(string $method): void {
    $identifier = 'principal:example';
    $flood = $this->createMock(FloodInterface::class);
    $flood->expects($this->once())
      ->method('isAllowed')
      ->with('nttdata_voting_api.write', 7, 60, $identifier)
      ->willReturn(TRUE);
    $flood->expects($this->once())
      ->method('register')
      ->with('nttdata_voting_api.write', 60, $identifier);

    $decision = $this->limiter($flood)->consume(
      Request::create('/api/v1/example', $method),
      $identifier,
    );

    $this->assertTrue($decision->allowed);
    $this->assertSame(60, $decision->windowSeconds);
  }

  /**
   * Provides methods that mutate server state.
   *
   * @return iterable<string, array{string}>
   *   Mutating request methods.
   */
  public static function writeMethodProvider(): iterable {
    yield 'POST' => [Request::METHOD_POST];
    yield 'PUT' => [Request::METHOD_PUT];
    yield 'PATCH' => [Request::METHOD_PATCH];
    yield 'DELETE' => [Request::METHOD_DELETE];
  }

  /**
   * Tests that a rejected read is not registered again in Flood storage.
   */
  public function testRejectedReadIsNotRegistered(): void {
    $flood = $this->createMock(FloodInterface::class);
    $flood->expects($this->once())
      ->method('isAllowed')
      ->with('nttdata_voting_api.read', 11, 30, 'principal:example')
      ->willReturn(FALSE);
    $flood->expects($this->never())->method('register');

    $decision = $this->limiter($flood)->consume(
      Request::create('/api/v1/example', Request::METHOD_GET),
      'principal:example',
    );

    $this->assertFalse($decision->allowed);
    $this->assertSame(30, $decision->windowSeconds);
  }

  /**
   * Creates a limiter with deterministic read and write policies.
   */
  private function limiter(FloodInterface $flood): ApiRateLimiter {
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->willReturnMap([
      ['rate_limit.read.threshold', 11],
      ['rate_limit.read.window', 30],
      ['rate_limit.write.threshold', 7],
      ['rate_limit.write.window', 60],
    ]);
    $config_factory = $this->createMock(ConfigFactoryInterface::class);
    $config_factory->method('get')
      ->with('nttdata_voting_api.settings')
      ->willReturn($config);

    return new ApiRateLimiter($flood, $config_factory);
  }

}
