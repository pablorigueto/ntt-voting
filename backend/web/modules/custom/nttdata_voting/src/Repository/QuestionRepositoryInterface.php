<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Repository;

use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Defines read operations for voting questions.
 */
interface QuestionRepositoryInterface {

  /**
   * Finds active questions in deterministic pages.
   *
   * @return list<\Drupal\nttdata_voting\Entity\QuestionInterface>
   *   Active questions ordered by creation date and identifier.
   */
  public function findActivePage(int $offset, int $limit): array;

  /**
   * Counts active questions.
   */
  public function countActive(): int;

  /**
   * Finds a question by its numeric identifier.
   */
  public function findById(int $question_id): ?QuestionInterface;

  /**
   * Finds a question by UUID.
   */
  public function findByUuid(string $uuid): ?QuestionInterface;

  /**
   * Finds an active question by UUID.
   */
  public function findActiveByUuid(string $uuid): ?QuestionInterface;

  /**
   * Finds an active question by stable code.
   */
  public function findActiveByCode(string $code): ?QuestionInterface;

}
