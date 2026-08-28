<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Defines access to aggregated voting results.
 */
interface VoteResultsProviderInterface {

  /**
   * Gets every option and its result in deterministic display order.
   *
   * @return list<\Drupal\nttdata_voting\Application\VoteResult>
   *   The result rows.
   */
  public function forQuestion(QuestionInterface $question): array;

}
