<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Http;

use Drupal\nttdata_voting\Exception\DuplicateVoteException;
use Drupal\nttdata_voting\Exception\IdempotencyConflictException;
use Drupal\nttdata_voting\Exception\InvalidVotingOptionException;
use Drupal\nttdata_voting\Exception\VotingUnavailableException;
use Drupal\nttdata_voting_api\Dto\Response\ProblemDetailsDto;
use Drupal\nttdata_voting_api\Exception\ApiValidationException;
use Drupal\nttdata_voting_api\Exception\PayloadTooLargeException;
use Drupal\nttdata_voting_api\Exception\ResultsUnavailableException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/**
 * Maps internal exceptions to stable and non-leaking public problems.
 */
final readonly class ProblemDetailsFactory {

  /**
   * Creates a public problem document for an exception.
   */
  public function create(
    \Throwable $exception,
    Request $request,
  ): ProblemDetailsDto {
    $problem = $this->describe($exception);

    return new ProblemDetailsDto(
      sprintf('urn:nttdata:voting:problem:%s', $problem['type']),
      $problem['title'],
      $problem['status'],
      $problem['detail'],
      $request->getRequestUri(),
      $problem['errors'],
    );
  }

  /**
   * Describes a safe API error independent of transport serialization.
   *
   * @return array{
   *   type: string,
   *   title: string,
   *   status: int,
   *   detail: string,
   *   errors: array<string, list<string>>
   *   }
   *   Safe normalized problem description.
   */
  private function describe(\Throwable $exception): array {
    if ($exception instanceof ApiValidationException) {
      return $this->problem(
        'validation-failed',
        'Validation failed',
        422,
        'The request data is invalid.',
        $exception->errors,
      );
    }

    if ($exception instanceof UnsupportedMediaTypeHttpException) {
      return $this->problem(
        'unsupported-media-type',
        'Unsupported Media Type',
        Response::HTTP_UNSUPPORTED_MEDIA_TYPE,
        'Content-Type must be application/json.',
      );
    }

    if ($exception instanceof PayloadTooLargeException) {
      return $this->problem(
        'payload-too-large',
        'Content Too Large',
        Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
        'The JSON request body cannot exceed 1024 bytes.',
      );
    }

    if ($exception instanceof BadRequestHttpException) {
      return $this->problem(
        'bad-request',
        'Bad Request',
        Response::HTTP_BAD_REQUEST,
        $exception->getMessage(),
      );
    }

    if ($exception instanceof NotFoundHttpException) {
      return $this->problem(
        'not-found',
        'Not Found',
        Response::HTTP_NOT_FOUND,
        'The requested resource was not found.',
      );
    }

    if ($exception instanceof UnauthorizedHttpException) {
      return $this->problem(
        'authentication-required',
        'Unauthorized',
        Response::HTTP_UNAUTHORIZED,
        'A valid OAuth2 bearer token is required.',
      );
    }

    if ($exception instanceof TooManyRequestsHttpException) {
      return $this->problem(
        'rate-limit-exceeded',
        'Too Many Requests',
        Response::HTTP_TOO_MANY_REQUESTS,
        'Too many API requests were submitted. Try again later.',
      );
    }

    if (
      $exception instanceof AccessDeniedHttpException
      || $exception instanceof ResultsUnavailableException
    ) {
      return $this->problem(
        'access-denied',
        'Forbidden',
        Response::HTTP_FORBIDDEN,
        'You are not allowed to access this resource.',
      );
    }

    if ($exception instanceof IdempotencyConflictException) {
      return $this->problem(
        'idempotency-conflict',
        'Conflict',
        Response::HTTP_CONFLICT,
        'The Idempotency-Key was already used for another request.',
      );
    }

    if ($exception instanceof DuplicateVoteException) {
      return $this->problem(
        'duplicate-vote',
        'Conflict',
        Response::HTTP_CONFLICT,
        'You have already voted on this question.',
      );
    }

    if ($exception instanceof InvalidVotingOptionException) {
      return $this->problem(
        'invalid-option',
        'Unprocessable Content',
        422,
        'The selected option is not available for this question.',
      );
    }

    if ($exception instanceof VotingUnavailableException) {
      return $this->problem(
        'voting-unavailable',
        'Conflict',
        Response::HTTP_CONFLICT,
        'Voting is not available for this question.',
      );
    }

    if ($exception instanceof HttpExceptionInterface) {
      return $this->httpProblem($exception);
    }

    return $this->problem(
      'internal-error',
      'Internal Server Error',
      Response::HTTP_INTERNAL_SERVER_ERROR,
      'An unexpected error occurred.',
    );
  }

  /**
   * Describes an otherwise standard HTTP exception.
   *
   * @return array{
   *   type: string,
   *   title: string,
   *   status: int,
   *   detail: string,
   *   errors: array<string, list<string>>
   *   }
   *   Safe normalized problem description.
   */
  private function httpProblem(HttpExceptionInterface $exception): array {
    $status = $exception->getStatusCode();
    $title = Response::$statusTexts[$status] ?? 'HTTP Error';

    return $this->problem(
      'http-error',
      $title,
      $status,
      $title,
    );
  }

  /**
   * Builds the normalized internal problem description.
   *
   * @param string $type
   *   Stable problem type suffix.
   * @param string $title
   *   Short problem title.
   * @param int $status
   *   HTTP status code.
   * @param string $detail
   *   Safe public explanation.
   * @param array<string, list<string>> $errors
   *   Optional validation messages.
   *
   * @return array{
   *   type: string,
   *   title: string,
   *   status: int,
   *   detail: string,
   *   errors: array<string, list<string>>
   *   }
   *   Normalized problem description.
   */
  private function problem(
    string $type,
    string $title,
    int $status,
    string $detail,
    array $errors = [],
  ): array {
    return compact('type', 'title', 'status', 'detail', 'errors');
  }

}
