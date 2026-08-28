<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\nttdata_voting\Repository\QuestionRepositoryInterface;
use Drupal\nttdata_voting_api\Cache\ApiCacheMetadataFactory;
use Drupal\nttdata_voting_api\Dto\Response\PaginationDto;
use Drupal\nttdata_voting_api\Dto\Response\QuestionCollectionDto;
use Drupal\nttdata_voting_api\Factory\QuestionListQueryFactory;
use Drupal\nttdata_voting_api\Transformer\QuestionResponseTransformer;
use Drupal\nttdata_voting_api\Validation\RequestDtoValidatorInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Returns a bounded page of active voting questions.
 */
final readonly class QuestionCollectionController {

  /**
   * Constructs the controller.
   */
  public function __construct(
    private QuestionRepositoryInterface $questionRepository,
    private QuestionListQueryFactory $queryFactory,
    private RequestDtoValidatorInterface $validator,
    private QuestionResponseTransformer $transformer,
    private ApiCacheMetadataFactory $cacheMetadataFactory,
  ) {}

  /**
   * Handles the collection endpoint.
   */
  public function __invoke(Request $request): CacheableJsonResponse {
    $query = $this->queryFactory->create($request);
    $this->validator->validate($query);

    $offset = $query->offsetAsInt();
    $limit = $query->limitAsInt();
    $questions = $this->questionRepository->findActivePage($offset, $limit);
    $document = new QuestionCollectionDto(
      array_map($this->transformer->transformSummary(...), $questions),
      new PaginationDto(
        $offset,
        $limit,
        $this->questionRepository->countActive(),
      ),
    );

    $response = new CacheableJsonResponse($document);
    $response->addCacheableDependency(
      $this->cacheMetadataFactory->forCollection($questions),
    );

    return $response;
  }

}
