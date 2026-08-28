<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\EventSubscriber;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimiterInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Enforces bounded per-user throughput on authenticated API requests.
 */
final readonly class ApiRateLimitSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the rate-limit subscriber.
   */
  public function __construct(
    private AccountProxyInterface $currentUser,
    private ApiEndpointBoundary $endpointBoundary,
    private ApiRateLimiterInterface $rateLimiter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Routing (32) and auth filtering (31) must run first. Dynamic cache (27)
    // must run after the limiter so cache hits cannot bypass Flood.
    return [KernelEvents::REQUEST => ['onRequest', 30]];
  }

  /**
   * Registers or rejects an API request.
   */
  public function onRequest(RequestEvent $event): void {
    $request = $event->getRequest();
    if (!$this->shouldLimit($event, $request)) {
      return;
    }

    $identifier = $this->identifier($request);
    $decision = $this->rateLimiter->consume($request, $identifier);
    if (!$decision->allowed) {
      $request->attributes->set(
        ApiRateLimiterInterface::RATE_LIMITED_ATTRIBUTE,
        TRUE,
      );
      throw new TooManyRequestsHttpException(
        $decision->windowSeconds,
        'The API rate limit has been exceeded.',
      );
    }
  }

  /**
   * Determines whether this request participates in rate limiting.
   */
  private function shouldLimit(RequestEvent $event, Request $request): bool {
    if (!$event->isMainRequest() || !$this->currentUser->isAuthenticated()) {
      return FALSE;
    }

    if ($request->isMethod(Request::METHOD_OPTIONS)) {
      return FALSE;
    }

    return $this->endpointBoundary->isProtectedJsonApi($request->getPathInfo());
  }

  /**
   * Creates a stable per-user and per-route flood identifier.
   */
  private function identifier(Request $request): string {
    $route = (string) $request->attributes->get('_route', 'unknown');
    return sprintf(
      'user:%s:route:%s',
      $this->currentUser->id(),
      $route,
    );
  }

}
