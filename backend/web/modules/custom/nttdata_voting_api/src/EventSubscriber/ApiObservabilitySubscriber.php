<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\EventSubscriber;

use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Drupal\nttdata_voting_api\Observability\ApiMetricsCollectorInterface;
use Drupal\nttdata_voting_api\Observability\ApiRequestMetric;
use Drupal\nttdata_voting_api\Observability\ApiRequestTelemetry;
use Drupal\nttdata_voting_api\RateLimit\ApiRateLimiterInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Correlates, measures, and logs every versioned API request.
 */
final readonly class ApiObservabilitySubscriber implements EventSubscriberInterface {

  /**
   * Constructs the subscriber.
   */
  public function __construct(
    private ApiEndpointBoundary $endpointBoundary,
    private ApiRequestTelemetry $telemetry,
    private ApiMetricsCollectorInterface $metricsCollector,
    private LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      // Start before CORS can terminate a preflight request.
      KernelEvents::REQUEST => ['onRequest', 1200],
      // Observe the final response after security and CORS headers are set.
      KernelEvents::RESPONSE => ['onResponse', -100],
    ];
  }

  /**
   * Initializes a safe request correlation identifier.
   */
  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest() || !$this->isApiRequest($event->getRequest())) {
      return;
    }

    $this->telemetry->start($event->getRequest());
  }

  /**
   * Adds correlation headers and records the final request result.
   */
  public function onResponse(ResponseEvent $event): void {
    $request = $event->getRequest();
    if (!$event->isMainRequest() || !$this->isApiRequest($request)) {
      return;
    }

    $request_id = $this->telemetry->requestId($request);
    $duration = $this->telemetry->durationMilliseconds($request);
    $status = $event->getResponse()->getStatusCode();
    $route = $this->routeName($request);
    $event->getResponse()->headers->set('X-Request-ID', $request_id);
    if (
      $status === Response::HTTP_TOO_MANY_REQUESTS
      && $request->attributes->get(ApiRateLimiterInterface::RATE_LIMITED_ATTRIBUTE) === TRUE
    ) {
      return;
    }

    $this->recordMetric(new ApiRequestMetric(
      $request_id,
      $route,
      $status,
      $duration,
    ));
    $this->logRequest($request, $request_id, $route, $status, $duration);
  }

  /**
   * Records a best-effort metric without affecting the API response.
   */
  private function recordMetric(ApiRequestMetric $metric): void {
    try {
      $this->metricsCollector->record($metric);
    }
    catch (\Throwable $exception) {
      $this->logger->error('API metrics recording failed for request {request_id}.', [
        'request_id' => $metric->requestId,
        'exception' => $exception,
      ]);
    }
  }

  /**
   * Writes one structured completion log entry.
   */
  private function logRequest(
    Request $request,
    string $request_id,
    string $route,
    int $status,
    float $duration,
  ): void {
    $this->logger->log(
      $this->logLevel($status),
      'API request {request_id} completed: {method} {route} -> {status_code} in {duration_ms} ms.',
      [
        'request_id' => $request_id,
        'method' => $request->getMethod(),
        'route' => $route,
        'status_code' => $status,
        'duration_ms' => $duration,
      ],
    );
  }

  /**
   * Chooses a log level from the final HTTP status.
   */
  private function logLevel(int $status): string {
    if ($status >= 500) {
      return LogLevel::ERROR;
    }

    if ($status >= 400) {
      return LogLevel::WARNING;
    }

    return LogLevel::INFO;
  }

  /**
   * Gets a bounded route label for metrics and logs.
   */
  private function routeName(Request $request): string {
    $route = $request->attributes->get('_route');
    if (is_string($route) && $route !== '') {
      return $route;
    }

    return $request->isMethod(Request::METHOD_OPTIONS)
      ? 'nttdata_voting_api.preflight'
      : 'nttdata_voting_api.unmatched';
  }

  /**
   * Determines whether the request belongs to the API boundary.
   */
  private function isApiRequest(Request $request): bool {
    return $this->endpointBoundary->isProtectedJsonApi($request->getPathInfo());
  }

}
