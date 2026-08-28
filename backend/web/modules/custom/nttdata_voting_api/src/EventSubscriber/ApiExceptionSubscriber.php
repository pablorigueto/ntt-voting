<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\EventSubscriber;

use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Drupal\nttdata_voting_api\Http\ProblemDetailsFactory;
use Drupal\nttdata_voting_api\Observability\ApiRequestTelemetry;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Normalizes every API exception as an RFC problem document.
 */
final readonly class ApiExceptionSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the subscriber.
   */
  public function __construct(
    private ProblemDetailsFactory $problemFactory,
    private LoggerInterface $logger,
    private ApiEndpointBoundary $endpointBoundary,
    private ApiRequestTelemetry $telemetry,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [KernelEvents::EXCEPTION => ['onException', 100]];
  }

  /**
   * Converts API failures while leaving every non-API route untouched.
   */
  public function onException(ExceptionEvent $event): void {
    $request = $event->getRequest();
    if (!$this->endpointBoundary->isProtectedJsonApi($request->getPathInfo())) {
      return;
    }

    $exception = $this->normalizeAuthenticationException(
      $event->getThrowable(),
      $request->getMethod(),
      $request->headers->get('Authorization'),
    );
    $problem = $this->problemFactory->create($exception, $request);
    if ($problem->status >= Response::HTTP_INTERNAL_SERVER_ERROR) {
      $this->logger->error('Unhandled API exception for request {request_id}: {exception_class}', [
        'request_id' => $this->telemetry->requestId($request),
        'exception_class' => $exception::class,
        '@exception' => $exception::class,
        'exception' => $exception,
      ]);
    }

    $headers = $exception instanceof HttpExceptionInterface
      ? $exception->getHeaders()
      : [];
    $headers['Content-Type'] = 'application/problem+json';
    $response = new JsonResponse(
      $problem,
      $problem->status,
      $headers,
    );
    $response->setEncodingOptions(JSON_UNESCAPED_SLASHES);
    $event->setResponse($response);
  }

  /**
   * Determines whether the path belongs to the versioned API boundary.
   */
  private function normalizeAuthenticationException(
    \Throwable $exception,
    string $method,
    ?string $authorization,
  ): \Throwable {
    if (!$exception instanceof AccessDeniedHttpException) {
      return $exception;
    }

    if ($method === 'OPTIONS' || $this->hasBearerToken($authorization)) {
      return $exception;
    }

    return new UnauthorizedHttpException(
      'Bearer realm="NTT DATA Voting API"',
      'A valid OAuth2 bearer token is required.',
      $exception,
    );
  }

  /**
   * Determines whether the request attempted bearer authentication.
   */
  private function hasBearerToken(?string $authorization): bool {
    if ($authorization === NULL) {
      return FALSE;
    }

    return str_starts_with(strtolower($authorization), 'bearer ');
  }

}
