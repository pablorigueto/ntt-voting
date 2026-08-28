<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Defines the contract for a voting question.
 */
interface QuestionInterface extends ContentEntityInterface, EntityChangedInterface, EntityOwnerInterface {

  /**
   * Gets the stable machine-readable question code.
   */
  public function getCode(): string;

  /**
   * Sets the stable machine-readable question code.
   */
  public function setCode(string $code): QuestionInterface;

  /**
   * Gets the question text.
   */
  public function getQuestion(): string;

  /**
   * Sets the question text.
   */
  public function setQuestion(string $question): QuestionInterface;

  /**
   * Determines whether voting is enabled for this question.
   */
  public function isActive(): bool;

  /**
   * Sets the question availability.
   */
  public function setActive(bool $active): QuestionInterface;

  /**
   * Determines whether results can be displayed.
   */
  public function shouldShowResults(): bool;

  /**
   * Sets whether results can be displayed.
   */
  public function setShowResults(bool $show_results): QuestionInterface;

  /**
   * Gets the creation timestamp.
   */
  public function getCreatedTime(): int;

  /**
   * Sets the creation timestamp.
   */
  public function setCreatedTime(int $timestamp): QuestionInterface;

}
