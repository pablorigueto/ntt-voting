<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\EventSubscriber;

use Drupal\Component\Uuid\UuidInterface;
use Drupal\nttdata_voting_api\EventSubscriber\ApiObservabilitySubscriber;
use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Drupal\nttdata_voting_api\Observability\ApiMetricsCollectorInterface;
use Drupal\nttdata_voting_api\Observability\ApiRequestTelemetry;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimiterInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Tests write-amplification safeguards in API observability.
 */
#[Group('nttdata_voting_api')]
final class ApiObservabilitySubscriberTest extends UnitTestCase {

  /**
   * Tests that a marked 429 is correlated without database-bound recording.
   */
  public function testMarkedRateLimitOnlyAddsRequestId(): void {
    $request_id = '018f5f30-2d18-7c4e-8f22-1234567890ab';
    $uuid = $this->createMock(UuidInterface::class);
    $uuid->expects($this->once())->method('generate')->willReturn($request_id);
    $metrics = $this->createMock(ApiMetricsCollectorInterface::class);
    $metrics->expects($this->never())->method('record');
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->never())->method('log');

    $request = Request::create('/api/v1/questions');
    $request->attributes->set(
      ApiRateLimiterInterface::RATE_LIMITED_ATTRIBUTE,
      TRUE,
    );
    $response = new Response('', Response::HTTP_TOO_MANY_REQUESTS);
    $event = new ResponseEvent(
      $this->createMock(HttpKernelInterface::class),
      $request,
      HttpKernelInterface::MAIN_REQUEST,
      $response,
    );
    $subscriber = new ApiObservabilitySubscriber(
      new ApiEndpointBoundary(),
      new ApiRequestTelemetry($uuid),
      $metrics,
      $logger,
    );

    $subscriber->onResponse($event);

    $this->assertSame($request_id, $response->headers->get('X-Request-ID'));
  }

}
