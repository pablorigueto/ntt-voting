<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Resolver;

use Drupal\Component\Uuid\Uuid;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Repository\QuestionRepositoryInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Resolves public UUIDs without exposing inactive questions.
 */
final readonly class ActiveQuestionResolver {

  /**
   * Constructs the resolver.
   */
  public function __construct(
    private QuestionRepositoryInterface $questionRepository,
  ) {}

  /**
   * Resolves an active question or raises the public 404 contract.
   */
  public function resolve(string $uuid): QuestionInterface {
    if (!Uuid::isValid($uuid)) {
      throw new NotFoundHttpException('The requested question was not found.');
    }

    $question = $this->questionRepository->findActiveByUuid($uuid);
    if ($question === NULL) {
      throw new NotFoundHttpException('The requested question was not found.');
    }

    return $question;
  }

}
