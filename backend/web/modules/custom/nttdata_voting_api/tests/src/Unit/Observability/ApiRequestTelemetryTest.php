<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\Observability;

use Drupal\Component\Uuid\UuidInterface;
use Drupal\nttdata_voting_api\Observability\ApiRequestTelemetry;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests safe request identifier handling.
 */
#[Group('nttdata_voting_api')]
final class ApiRequestTelemetryTest extends UnitTestCase {

  private const GENERATED_ID = 'de305d54-75b4-431b-adb2-eb6b9e546014';

  /**
   * Tests a canonical client UUID is preserved.
   */
  public function testPreservesValidRequestId(): void {
    $uuid = $this->createMock(UuidInterface::class);
    $uuid->expects($this->never())->method('generate');
    $telemetry = new ApiRequestTelemetry($uuid);
    $request = Request::create('/api/v1/questions');
    $request->headers->set(
      'X-Request-ID',
      '018F5F30-2D18-7C4E-8F22-1234567890AB',
    );

    $this->assertSame(
      '018f5f30-2d18-7c4e-8f22-1234567890ab',
      $telemetry->requestId($request),
    );
    $this->assertGreaterThanOrEqual(0.0, $telemetry->durationMilliseconds($request));
  }

  /**
   * Tests unsafe client content is replaced instead of reaching logs.
   */
  public function testReplacesInvalidRequestId(): void {
    $uuid = $this->createMock(UuidInterface::class);
    $uuid->expects($this->once())
      ->method('generate')
      ->willReturn(self::GENERATED_ID);
    $telemetry = new ApiRequestTelemetry($uuid);
    $request = Request::create('/api/v1/questions');
    $request->headers->set('X-Request-ID', 'invalid log-content');

    $this->assertSame(self::GENERATED_ID, $telemetry->requestId($request));
  }

}
