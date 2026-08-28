<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Controller;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\nttdata_voting_api\Resolver\ActiveQuestionResolver;
use Drupal\nttdata_voting_api\Projection\QuestionParticipationStatusProvider;
use Drupal\nttdata_voting_api\Transformer\QuestionResponseTransformer;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Returns one active question addressed exclusively by public UUID.
 */
final readonly class QuestionDetailController {

  /**
   * Constructs the controller.
   */
  public function __construct(
    private ActiveQuestionResolver $questionResolver,
    private QuestionResponseTransformer $transformer,
    private QuestionParticipationStatusProvider $participationStatus,
    private AccountProxyInterface $currentUser,
  ) {}

  /**
   * Handles the detail endpoint.
   */
  public function __invoke(string $uuid): JsonResponse {
    $question = $this->questionResolver->resolve($uuid);
    $participation = $this->participationStatus->for(
      $question,
      $this->currentUser,
    );

    return new JsonResponse([
      'data' => $this->transformer->transformDetail($question, $participation),
    ], headers: ['Cache-Control' => 'no-store, private']);
  }

}
