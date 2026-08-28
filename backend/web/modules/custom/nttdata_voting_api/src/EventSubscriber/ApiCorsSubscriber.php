<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Applies the explicit cross-origin policy to the versioned API.
 */
final readonly class ApiCorsSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the CORS subscriber.
   */
  public function __construct(
    private ConfigFactoryInterface $configFactory,
    private ApiEndpointBoundary $endpointBoundary,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      // Run before Drupal's generic OPTIONS responder (priority 1000).
      KernelEvents::REQUEST => ['onRequest', 1100],
      KernelEvents::RESPONSE => ['onResponse', 0],
    ];
  }

  /**
   * Handles valid preflight requests before routing.
   */
  public function onRequest(RequestEvent $event): void {
    $request = $event->getRequest();
    if (!$event->isMainRequest() || !$this->isPreflight($request)) {
      return;
    }

    $this->assertOriginAllowed($request);
    $this->assertMethodAllowed($request);
    $this->assertHeadersAllowed($request);

    $response = new Response(status: Response::HTTP_NO_CONTENT);
    $this->applyCorsHeaders($request, $response, TRUE);
    $event->setResponse($response);
  }

  /**
   * Adds CORS headers only for explicitly allowed origins.
   */
  public function onResponse(ResponseEvent $event): void {
    $request = $event->getRequest();
    if (!$event->isMainRequest() || !$this->isApiRequest($request)) {
      return;
    }

    if (!$this->isOriginAllowed($request->headers->get('Origin'))) {
      return;
    }

    $this->applyCorsHeaders($request, $event->getResponse(), FALSE);
  }

  /**
   * Determines whether the request is an API CORS preflight.
   */
  private function isPreflight(Request $request): bool {
    return $this->isApiRequest($request)
      && $request->isMethod(Request::METHOD_OPTIONS)
      && $request->headers->has('Origin');
  }

  /**
   * Determines whether the request targets the API boundary.
   */
  private function isApiRequest(Request $request): bool {
    return $this->endpointBoundary->isVotingApi($request->getPathInfo());
  }

  /**
   * Rejects a preflight request from an unknown origin.
   */
  private function assertOriginAllowed(Request $request): void {
    if ($this->isOriginAllowed($request->headers->get('Origin'))) {
      return;
    }

    throw new AccessDeniedHttpException('The CORS origin is not allowed.');
  }

  /**
   * Rejects a preflight request for an unknown HTTP method.
   */
  private function assertMethodAllowed(Request $request): void {
    $requested_method = strtoupper((string) $request->headers->get(
      'Access-Control-Request-Method',
    ));
    if (in_array($requested_method, $this->allowedMethods(), TRUE)) {
      return;
    }

    throw new AccessDeniedHttpException('The CORS method is not allowed.');
  }

  /**
   * Rejects a preflight request containing unknown request headers.
   */
  private function assertHeadersAllowed(Request $request): void {
    $requested = (string) $request->headers->get(
      'Access-Control-Request-Headers',
      '',
    );
    if ($requested === '') {
      return;
    }

    $allowed = array_map('strtolower', $this->allowedHeaders());
    foreach (explode(',', $requested) as $header) {
      if (in_array(strtolower(trim($header)), $allowed, TRUE)) {
        continue;
      }

      throw new AccessDeniedHttpException(
        'A requested CORS header is not allowed.',
      );
    }
  }

  /**
   * Determines whether the exact request origin is configured.
   */
  private function isOriginAllowed(?string $origin): bool {
    if ($origin === NULL || $origin === '') {
      return FALSE;
    }

    return in_array($origin, $this->allowedOrigins(), TRUE);
  }

  /**
   * Adds the response headers shared by actual and preflight requests.
   */
  private function applyCorsHeaders(
    Request $request,
    Response $response,
    bool $preflight,
  ): void {
    $response->headers->set(
      'Access-Control-Allow-Origin',
      (string) $request->headers->get('Origin'),
    );
    $response->setVary('Origin', FALSE);
    $response->headers->set(
      'Access-Control-Expose-Headers',
      implode(', ', $this->exposedHeaders()),
    );

    if (!$preflight) {
      return;
    }

    $response->headers->set(
      'Access-Control-Allow-Methods',
      implode(', ', $this->allowedMethods()),
    );
    $response->headers->set(
      'Access-Control-Allow-Headers',
      implode(', ', $this->allowedHeaders()),
    );
    $response->headers->set(
      'Access-Control-Max-Age',
      (string) $this->configFactory
        ->get('nttdata_voting_api.settings')
        ->get('cors.max_age'),
    );
  }

  /**
   * Gets exact allowed origins.
   *
   * @return list<string>
   *   Allowed origins.
   */
  private function allowedOrigins(): array {
    return $this->configuredList('cors.allowed_origins');
  }

  /**
   * Gets allowed HTTP methods.
   *
   * @return list<string>
   *   Allowed methods.
   */
  private function allowedMethods(): array {
    return $this->configuredList('cors.allowed_methods');
  }

  /**
   * Gets allowed request headers.
   *
   * @return list<string>
   *   Allowed headers.
   */
  private function allowedHeaders(): array {
    return $this->configuredList('cors.allowed_headers');
  }

  /**
   * Gets exposed response headers.
   *
   * @return list<string>
   *   Exposed headers.
   */
  private function exposedHeaders(): array {
    return $this->configuredList('cors.exposed_headers');
  }

  /**
   * Gets a normalized string list from API configuration.
   *
   * @return list<string>
   *   Configured non-empty strings.
   */
  private function configuredList(string $key): array {
    $values = $this->configFactory
      ->get('nttdata_voting_api.settings')
      ->get($key);
    if (!is_array($values)) {
      return [];
    }

    return array_values(array_filter($values, 'is_string'));
  }

}
