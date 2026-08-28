<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Exception;

/**
 * Signals that result visibility rules deny the current request.
 */
final class ResultsUnavailableException extends \DomainException {

  /**
   * Constructs the safe public exception.
   */
  public function __construct() {
    parent::__construct('Results are not available for this request.');
  }

}
