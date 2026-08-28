<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Controller;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\nttdata_voting\Application\CastVoteHandlerInterface;
use Drupal\nttdata_voting\Application\VoteRequestContext;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Exception\InvalidVotingOptionException;
use Drupal\nttdata_voting\Repository\QuestionOptionRepositoryInterface;
use Drupal\nttdata_voting_api\Factory\CastVoteRequestFactory;
use Drupal\nttdata_voting_api\Http\RequestJsonDecoderInterface;
use Drupal\nttdata_voting_api\Observability\ApiRequestTelemetry;
use Drupal\nttdata_voting_api\Resolver\ActiveQuestionResolver;
use Drupal\nttdata_voting_api\Transformer\VoteResponseTransformer;
use Drupal\nttdata_voting_api\Validation\RequestDtoValidatorInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records an authenticated and idempotent API vote.
 */
final readonly class VoteController {

  /**
   * Constructs the controller.
   */
  public function __construct(
    private ActiveQuestionResolver $questionResolver,
    private QuestionOptionRepositoryInterface $optionRepository,
    private RequestJsonDecoderInterface $jsonDecoder,
    private CastVoteRequestFactory $requestFactory,
    private RequestDtoValidatorInterface $validator,
    private CastVoteHandlerInterface $castVoteHandler,
    private VoteResponseTransformer $transformer,
    private AccountProxyInterface $currentUser,
    private ApiRequestTelemetry $telemetry,
  ) {}

  /**
   * Handles vote creation and an identical idempotent replay.
   */
  public function __invoke(Request $request, string $uuid): JsonResponse {
    $question = $this->questionResolver->resolve($uuid);
    $vote_request = $this->requestFactory->create(
      $request,
      $this->jsonDecoder->decode($request),
    );
    $this->validator->validate($vote_request);

    $option = $this->resolveOption($question, $vote_request->optionUuid);
    $voter_id = (int) $this->currentUser->id();
    $context = VoteRequestContext::fromSelection(
      $this->questionId($question),
      $this->optionId($option),
      $voter_id,
      $vote_request->idempotencyKey,
      $this->telemetry->requestId($request),
    );
    $outcome = $this->castVoteHandler->castWithOutcome(
      $question,
      $option,
      $this->currentUser,
      $context,
    );

    return $this->response(
      $uuid,
      $this->transformer->transform($outcome->vote),
      $outcome->replayed,
    );
  }

  /**
   * Resolves an option while leaving relation validation to the use case.
   */
  private function resolveOption(
    QuestionInterface $question,
    string $option_uuid,
  ): QuestionOptionInterface {
    $option = $this->optionRepository->findByUuid($option_uuid);
    if ($option !== NULL) {
      return $option;
    }

    throw InvalidVotingOptionException::forSelection(
      $this->questionId($question),
      0,
    );
  }

  /**
   * Gets the required persisted question identifier.
   */
  private function questionId(QuestionInterface $question): int {
    $question_id = (int) $question->id();
    if ($question_id <= 0) {
      throw new \LogicException('A persisted question is required.');
    }

    return $question_id;
  }

  /**
   * Gets the required persisted option identifier.
   */
  private function optionId(QuestionOptionInterface $option): int {
    $option_id = (int) $option->id();
    if ($option_id <= 0) {
      throw new \LogicException('A persisted option is required.');
    }

    return $option_id;
  }

  /**
   * Builds a non-cacheable creation or replay response.
   */
  private function response(
    string $question_uuid,
    \JsonSerializable $vote,
    bool $replayed,
  ): JsonResponse {
    $status = $replayed ? Response::HTTP_OK : Response::HTTP_CREATED;
    $response = new JsonResponse(['data' => $vote], $status, [
      'Cache-Control' => 'no-store, private',
      'Idempotency-Replayed' => $replayed ? 'true' : 'false',
      'Location' => Url::fromRoute(
        'nttdata_voting_api.question_detail',
        ['uuid' => $question_uuid],
      )->toString(),
    ]);
    $response->setEncodingOptions(JSON_UNESCAPED_SLASHES);

    return $response;
  }

}
