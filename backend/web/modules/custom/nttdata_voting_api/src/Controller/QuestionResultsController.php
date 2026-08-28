<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Controller;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\nttdata_voting\Application\VoteResultsProviderInterface;
use Drupal\nttdata_voting\Application\VoteResultVisibilityInterface;
use Drupal\nttdata_voting_api\Exception\ResultsUnavailableException;
use Drupal\nttdata_voting_api\Resolver\ActiveQuestionResolver;
use Drupal\nttdata_voting_api\Transformer\QuestionResultsResponseTransformer;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Returns results only after the current user has voted.
 */
final readonly class QuestionResultsController {

  /**
   * Constructs the controller.
   */
  public function __construct(
    private ActiveQuestionResolver $questionResolver,
    private VoteResultVisibilityInterface $visibility,
    private VoteResultsProviderInterface $resultsProvider,
    private QuestionResultsResponseTransformer $transformer,
    private AccountProxyInterface $currentUser,
  ) {}

  /**
   * Handles the protected results endpoint.
   */
  public function __invoke(string $uuid): JsonResponse {
    $question = $this->questionResolver->resolve($uuid);
    if (!$this->visibility->canView($question, $this->currentUser)) {
      throw new ResultsUnavailableException();
    }

    $results = $this->resultsProvider->forQuestion($question);
    $response = new JsonResponse([
      'data' => $this->transformer->transform($question, $results),
    ], headers: ['Cache-Control' => 'no-store, private']);
    $response->setEncodingOptions(JSON_UNESCAPED_SLASHES);

    return $response;
  }

}
