<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Repository;

use Drupal\nttdata_voting\Entity\QuestionOptionInterface;

/**
 * Defines read operations for voting options.
 */
interface QuestionOptionRepositoryInterface {

  /**
   * Finds an option by its numeric identifier.
   */
  public function findById(int $option_id): ?QuestionOptionInterface;

  /**
   * Finds an option by UUID.
   */
  public function findByUuid(string $uuid): ?QuestionOptionInterface;

  /**
   * Finds every option in deterministic display order.
   *
   * @return list<\Drupal\nttdata_voting\Entity\QuestionOptionInterface>
   *   The matching options.
   */
  public function findByQuestion(int $question_id): array;

  /**
   * Finds active options in deterministic display order.
   *
   * @return list<\Drupal\nttdata_voting\Entity\QuestionOptionInterface>
   *   The matching options.
   */
  public function findActiveByQuestion(int $question_id): array;

}
