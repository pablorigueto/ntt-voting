<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\EventSubscriber;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\nttdata_voting_api\EventSubscriber\ApiAnonymousRateLimitSubscriber;
use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimitDecision;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimiterInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Tests rate limiting for failures raised before API request listeners run.
 */
#[Group('nttdata_voting_api')]
final class ApiAnonymousRateLimitSubscriberTest extends UnitTestCase {

  /**
   * Tests that an invalid bearer attempt consumes an anonymous hashed budget.
   */
  public function testInvalidBearerConsumesHashedIpAndRouteBudget(): void {
    $ip_address = '198.51.100.10';
    $route = 'nttdata_voting_api.question_collection';
    $request = $this->request($ip_address, $route);
    $request->headers->set('Authorization', 'Bearer invalid-token');
    $original = new AccessDeniedHttpException();
    $event = $this->event($request, $original);
    $identifier = 'anonymous:' . hash(
      'sha256',
      $ip_address . "\0" . $route,
    );
    $rate_limiter = $this->createMock(ApiRateLimiterInterface::class);
    $rate_limiter->expects($this->once())
      ->method('consume')
      ->with($request, $identifier)
      ->willReturn(new ApiRateLimitDecision(TRUE, 30));

    $this->subscriber($rate_limiter)->onException($event);

    $this->assertSame($original, $event->getThrowable());
    $this->assertStringNotContainsString($ip_address, $identifier);
  }

  /**
   * Tests replacement with a marked 429 before problem normalization.
   */
  public function testExceededBudgetReplacesThrowableAndMarksRequest(): void {
    $request = $this->request(
      '198.51.100.10',
      'nttdata_voting_api.question_collection',
    );
    $original = new AccessDeniedHttpException();
    $event = $this->event($request, $original);
    $rate_limiter = $this->createMock(ApiRateLimiterInterface::class);
    $rate_limiter->method('consume')
      ->willReturn(new ApiRateLimitDecision(FALSE, 60));

    $this->subscriber($rate_limiter)->onException($event);

    $replacement = $event->getThrowable();
    $this->assertInstanceOf(TooManyRequestsHttpException::class, $replacement);
    $this->assertSame($original, $replacement->getPrevious());
    $this->assertSame(60, $replacement->getHeaders()['Retry-After']);
    $this->assertTrue($request->attributes->get(
      ApiRateLimiterInterface::RATE_LIMITED_ATTRIBUTE,
    ));
  }

  /**
   * Tests exclusions for authenticated failures and CORS preflight failures.
   */
  public function testAuthenticatedAndOptionsFailuresAreExcluded(): void {
    $rate_limiter = $this->createMock(ApiRateLimiterInterface::class);
    $rate_limiter->expects($this->never())->method('consume');
    $authenticated = $this->subscriber($rate_limiter, TRUE);
    $authenticated->onException($this->event(
      $this->request('198.51.100.10', 'authenticated'),
      new \RuntimeException(),
    ));

    $options = $this->request('198.51.100.10', 'preflight');
    $options->setMethod(Request::METHOD_OPTIONS);
    $this->subscriber($rate_limiter)->onException($this->event(
      $options,
      new \RuntimeException(),
    ));
  }

  /**
   * Tests that anonymous limiting precedes public problem normalization.
   */
  public function testSubscriberRunsBeforeProblemNormalizer(): void {
    $listeners = ApiAnonymousRateLimitSubscriber::getSubscribedEvents();
    $this->assertGreaterThan(100, $listeners[KernelEvents::EXCEPTION][1]);
  }

  /**
   * Creates an anonymous exception subscriber.
   */
  private function subscriber(
    ApiRateLimiterInterface $rate_limiter,
    bool $authenticated = FALSE,
  ): ApiAnonymousRateLimitSubscriber {
    $current_user = $this->createMock(AccountProxyInterface::class);
    $current_user->method('isAuthenticated')->willReturn($authenticated);

    return new ApiAnonymousRateLimitSubscriber(
      $current_user,
      new ApiEndpointBoundary(),
      $rate_limiter,
    );
  }

  /**
   * Creates a routed API request with a deterministic client address.
   */
  private function request(string $ip_address, string $route): Request {
    $request = Request::create(
      '/api/v1/questions',
      Request::METHOD_GET,
      server: ['REMOTE_ADDR' => $ip_address],
    );
    $request->attributes->set('_route', $route);

    return $request;
  }

  /**
   * Wraps an API failure in a main-kernel exception event.
   */
  private function event(
    Request $request,
    \Throwable $throwable,
  ): ExceptionEvent {
    return new ExceptionEvent(
      $this->createMock(HttpKernelInterface::class),
      $request,
      HttpKernelInterface::MAIN_REQUEST,
      $throwable,
    );
  }

}
