<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;
use Drupal\file\FileInterface;

/**
 * Defines the contract for a voting option.
 */
interface QuestionOptionInterface extends ContentEntityInterface, EntityChangedInterface {

  /**
   * Gets the parent question ID.
   */
  public function getQuestionId(): ?int;

  /**
   * Gets the parent question.
   */
  public function getQuestion(): ?QuestionInterface;

  /**
   * Sets the parent question ID.
   */
  public function setQuestionId(int $question_id): QuestionOptionInterface;

  /**
   * Gets the option title.
   */
  public function getTitle(): string;

  /**
   * Sets the option title.
   */
  public function setTitle(string $title): QuestionOptionInterface;

  /**
   * Gets the optional description.
   */
  public function getDescription(): string;

  /**
   * Sets the optional description.
   */
  public function setDescription(string $description): QuestionOptionInterface;

  /**
   * Gets the option image.
   */
  public function getImage(): ?FileInterface;

  /**
   * Gets the accessible alternative text for the optional image.
   */
  public function getImageAlt(): string;

  /**
   * Sets the option image ID.
   */
  public function setImageId(?int $file_id): QuestionOptionInterface;

  /**
   * Gets the sort weight.
   */
  public function getWeight(): int;

  /**
   * Sets the sort weight.
   */
  public function setWeight(int $weight): QuestionOptionInterface;

  /**
   * Determines whether the option is active.
   */
  public function isActive(): bool;

  /**
   * Sets the option availability.
   */
  public function setActive(bool $active): QuestionOptionInterface;

}
