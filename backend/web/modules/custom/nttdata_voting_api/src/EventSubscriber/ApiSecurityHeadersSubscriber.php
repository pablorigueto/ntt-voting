<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\EventSubscriber;

use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Adds defense-in-depth browser headers to every versioned API response.
 */
final readonly class ApiSecurityHeadersSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the security headers subscriber.
   */
  public function __construct(
    private ApiEndpointBoundary $endpointBoundary,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [KernelEvents::RESPONSE => ['onResponse', -10]];
  }

  /**
   * Applies headers without changing non-API responses.
   */
  public function onResponse(ResponseEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }

    if (!$this->endpointBoundary->isProtectedJsonApi($event->getRequest()->getPathInfo())) {
      return;
    }

    $headers = $event->getResponse()->headers;
    $headers->set(
      'Content-Security-Policy',
      "default-src 'none'; frame-ancestors 'none'",
    );
    $headers->set('Permissions-Policy', 'camera=(), geolocation=(), microphone=()');
    $headers->set('Referrer-Policy', 'no-referrer');
    $headers->set('X-Content-Type-Options', 'nosniff');
    $headers->set('X-Frame-Options', 'DENY');
    $headers->remove('X-Generator');
    $headers->remove('X-Powered-By');
    header_remove('X-Powered-By');
  }

}
