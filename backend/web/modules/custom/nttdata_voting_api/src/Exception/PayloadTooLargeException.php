<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Exception;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Signals that an API request body exceeds the application limit.
 */
final class PayloadTooLargeException extends HttpException {

  /**
   * Constructs a safe public payload limit exception.
   */
  public function __construct() {
    parent::__construct(
      Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
      'The JSON request body cannot exceed 1024 bytes.',
    );
  }

}
