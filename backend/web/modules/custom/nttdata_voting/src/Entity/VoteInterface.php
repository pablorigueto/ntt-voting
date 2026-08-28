<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\user\UserInterface;

/**
 * Defines the read-only contract for a recorded vote.
 */
interface VoteInterface extends ContentEntityInterface {

  /**
   * Gets the voted question ID.
   */
  public function getQuestionId(): ?int;

  /**
   * Gets the voted question.
   */
  public function getQuestion(): ?QuestionInterface;

  /**
   * Gets the selected option ID.
   */
  public function getOptionId(): ?int;

  /**
   * Gets the selected option.
   */
  public function getOption(): ?QuestionOptionInterface;

  /**
   * Gets the authenticated voter ID.
   */
  public function getVoterId(): ?int;

  /**
   * Gets the authenticated voter.
   */
  public function getVoter(): ?UserInterface;

  /**
   * Gets the client-provided idempotency key.
   */
  public function getIdempotencyKey(): string;

  /**
   * Gets the canonical request hash.
   */
  public function getRequestHash(): string;

  /**
   * Gets the creation timestamp.
   */
  public function getCreatedTime(): int;

}
