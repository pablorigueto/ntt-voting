<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\EventSubscriber;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimiterInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Limits anonymous API failures that occur during OAuth authentication.
 */
final readonly class ApiAnonymousRateLimitSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the anonymous rate-limit subscriber.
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
    // Consume before ApiExceptionSubscriber (100) normalizes the throwable.
    return [KernelEvents::EXCEPTION => ['onException', 110]];
  }

  /**
   * Registers or replaces an anonymous API failure with a rate-limit error.
   */
  public function onException(ExceptionEvent $event): void {
    $request = $event->getRequest();
    if (!$this->shouldLimit($event, $request)) {
      return;
    }

    $decision = $this->rateLimiter->consume(
      $request,
      $this->identifier($request),
    );
    if ($decision->allowed) {
      return;
    }

    $request->attributes->set(
      ApiRateLimiterInterface::RATE_LIMITED_ATTRIBUTE,
      TRUE,
    );
    $event->setThrowable(new TooManyRequestsHttpException(
      $decision->windowSeconds,
      'The API rate limit has been exceeded.',
      $event->getThrowable(),
    ));
  }

  /**
   * Determines whether an anonymous failure participates in rate limiting.
   */
  private function shouldLimit(ExceptionEvent $event, Request $request): bool {
    if (!$event->isMainRequest() || $this->currentUser->isAuthenticated()) {
      return FALSE;
    }

    if ($request->isMethod(Request::METHOD_OPTIONS)) {
      return FALSE;
    }

    return $this->endpointBoundary->isProtectedJsonApi($request->getPathInfo());
  }

  /**
   * Creates a stable per-IP and per-route identifier without retaining the IP.
   */
  private function identifier(Request $request): string {
    $source = implode("\0", [
      $request->getClientIp() ?? 'unknown',
      (string) $request->attributes->get('_route', 'unknown'),
    ]);

    return sprintf('anonymous:%s', hash('sha256', $source));
  }

}
