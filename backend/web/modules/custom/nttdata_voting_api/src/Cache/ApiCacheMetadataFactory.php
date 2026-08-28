<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Cache;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\nttdata_voting\Cache\VotingCacheTags;
use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Builds bounded cache metadata for public voting projections.
 */
final readonly class ApiCacheMetadataFactory {

  /**
   * Constructs the factory.
   */
  public function __construct(
    private ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Builds collection cache metadata.
   *
   * @param list<\Drupal\nttdata_voting\Entity\QuestionInterface> $questions
   *   Questions included in the response page.
   */
  public function forCollection(array $questions): CacheableMetadata {
    $metadata = (new CacheableMetadata())
      ->setCacheMaxAge($this->publicMaxAge())
      ->setCacheContexts(['url.query_args:page', 'user.permissions'])
      ->setCacheTags(['nttdata_question_list']);
    $metadata->addCacheableDependency(
      $this->configFactory->get('nttdata_voting.settings'),
    );
    foreach ($questions as $question) {
      $metadata->addCacheableDependency($question);
    }

    return $metadata;
  }

  /**
   * Builds detail cache metadata with selective option invalidation.
   */
  public function forQuestion(QuestionInterface $question): CacheableMetadata {
    $question_id = (int) $question->id();
    if ($question_id <= 0) {
      throw new \LogicException('A persisted question is required for cache metadata.');
    }

    return (new CacheableMetadata())
      ->setCacheMaxAge($this->publicMaxAge())
      ->setCacheContexts(['user.permissions'])
      ->setCacheTags([VotingCacheTags::questionOptions($question_id)])
      ->addCacheableDependency(
        $this->configFactory->get('nttdata_voting.settings'),
      )
      ->addCacheableDependency($question);
  }

  /**
   * Gets a safe positive public cache lifetime.
   */
  private function publicMaxAge(): int {
    $configured = (int) $this->configFactory
      ->get('nttdata_voting_api.settings')
      ->get('cache.public_max_age');

    return max(1, $configured);
  }

}
