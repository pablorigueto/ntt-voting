<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\EventSubscriber;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\nttdata_voting_api\EventSubscriber\ApiRateLimitSubscriber;
use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimitDecision;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimiterInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Tests the authenticated API rate-limit request boundary.
 */
#[Group('nttdata_voting_api')]
final class ApiRateLimitSubscriberTest extends UnitTestCase {

  /**
   * Tests authenticated consumption with a stable user and route identifier.
   */
  public function testAuthenticatedRequestConsumesUserBudget(): void {
    $request = Request::create('/api/v1/questions', Request::METHOD_GET);
    $request->attributes->set(
      '_route',
      'nttdata_voting_api.question_collection',
    );
    $rate_limiter = $this->createMock(ApiRateLimiterInterface::class);
    $rate_limiter->expects($this->once())
      ->method('consume')
      ->with(
        $request,
        'user:42:route:nttdata_voting_api.question_collection',
      )
      ->willReturn(new ApiRateLimitDecision(TRUE, 30));

    $this->subscriber($rate_limiter, TRUE, '42')
      ->onRequest($this->event($request));
  }

  /**
   * Tests rejection metadata and transport exception for an authenticated user.
   */
  public function testRejectedRequestIsMarkedAndThrown(): void {
    $request = Request::create('/api/v1/questions', Request::METHOD_GET);
    $rate_limiter = $this->createMock(ApiRateLimiterInterface::class);
    $rate_limiter->method('consume')
      ->willReturn(new ApiRateLimitDecision(FALSE, 60));

    try {
      $this->subscriber($rate_limiter, TRUE, '42')
        ->onRequest($this->event($request));
      $this->fail('The request should have been rate limited.');
    }
    catch (TooManyRequestsHttpException $exception) {
      $this->assertTrue($request->attributes->get(
        ApiRateLimiterInterface::RATE_LIMITED_ATTRIBUTE,
      ));
      $this->assertSame(60, $exception->getHeaders()['Retry-After']);
    }
  }

  /**
   * Tests that anonymous requests are deferred to the exception subscriber.
   */
  public function testAnonymousRequestIsNotConsumedAtRequestEvent(): void {
    $rate_limiter = $this->createMock(ApiRateLimiterInterface::class);
    $rate_limiter->expects($this->never())->method('consume');
    $request = Request::create('/api/v1/questions', Request::METHOD_GET);

    $this->subscriber($rate_limiter)->onRequest($this->event($request));
  }

  /**
   * Tests that preflight requests never consume an authenticated budget.
   */
  public function testOptionsRequestsAreExcluded(): void {
    $rate_limiter = $this->createMock(ApiRateLimiterInterface::class);
    $rate_limiter->expects($this->never())->method('consume');
    $request = Request::create(
      '/api/v1/questions',
      Request::METHOD_OPTIONS,
    );

    $this->subscriber($rate_limiter, TRUE, '42')
      ->onRequest($this->event($request));
  }

  /**
   * Creates an authenticated request subscriber.
   */
  private function subscriber(
    ApiRateLimiterInterface $rate_limiter,
    bool $authenticated = FALSE,
    string $user_id = '0',
  ): ApiRateLimitSubscriber {
    $current_user = $this->createMock(AccountProxyInterface::class);
    $current_user->method('isAuthenticated')->willReturn($authenticated);
    $current_user->method('id')->willReturn($user_id);

    return new ApiRateLimitSubscriber(
      $current_user,
      new ApiEndpointBoundary(),
      $rate_limiter,
    );
  }

  /**
   * Wraps a request in a main-kernel event.
   */
  private function event(Request $request): RequestEvent {
    return new RequestEvent(
      $this->createMock(HttpKernelInterface::class),
      $request,
      HttpKernelInterface::MAIN_REQUEST,
    );
  }

}
