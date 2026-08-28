<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\nttdata_voting\Application\VoteResult;
use Drupal\nttdata_voting\Application\VoteResultsProviderInterface;
use Drupal\nttdata_voting\Application\VoteResultVisibilityInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Form\VotingForm;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Builds the canonical Drupal voting page.
 */
final class VotingPageController implements ContainerInjectionInterface {

  use StringTranslationTrait;

  /**
   * Constructs the voting page controller.
   */
  public function __construct(
    private readonly FormBuilderInterface $formBuilder,
    private readonly AccountProxyInterface $currentUser,
    private readonly VoteResultVisibilityInterface $resultVisibility,
    private readonly VoteResultsProviderInterface $resultsProvider,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('form_builder'),
      $container->get('current_user'),
      $container->get(VoteResultVisibilityInterface::class),
      $container->get(VoteResultsProviderInterface::class),
    );
  }

  /**
   * Builds the voting form and any visible result rows.
   *
   * @return array<string, mixed>
   *   The voting page render array.
   */
  public function page(QuestionInterface $nttdata_question): array {
    /** @var array<string, mixed> $build */
    $build = [
      'introduction' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Select one option. Your vote cannot be changed later.'),
      ],
      'form' => $this->formBuilder->getForm(VotingForm::class, $nttdata_question),
    ];

    if ($this->resultVisibility->canView($nttdata_question, $this->currentUser)) {
      $results = $this->resultsProvider->forQuestion($nttdata_question);
      $build['results'] = $this->buildResults($results);
    }

    return $this->applyCacheability($build, $nttdata_question);
  }

  /**
   * Builds the route title.
   */
  public function title(QuestionInterface $nttdata_question): string {
    return $nttdata_question->getQuestion();
  }

  /**
   * Builds the accessible results table.
   *
   * @param list<\Drupal\nttdata_voting\Application\VoteResult> $results
   *   The aggregate rows.
   *
   * @return array<string, mixed>
   *   The results render array.
   */
  private function buildResults(array $results): array {
    return [
      '#type' => 'container',
      '#attributes' => ['aria-live' => 'polite'],
      'title' => [
        '#type' => 'html_tag',
        '#tag' => 'h2',
        '#value' => $this->t('Results'),
      ],
      'table' => [
        '#type' => 'table',
        '#header' => [
          $this->t('Option'),
          $this->t('Votes'),
          $this->t('Percentage'),
        ],
        '#rows' => array_map(
          fn (VoteResult $result): array => [
            $result->option->getTitle(),
            $this->formatPlural($result->votes, '1 vote', '@count votes'),
            number_format($result->percentage(), 2) . '%',
          ],
          $results,
        ),
        '#empty' => $this->t('No votes have been recorded.'),
      ],
    ];
  }

  /**
   * Applies user, entity, and configuration cache metadata.
   *
   * @param array<string, mixed> $build
   *   The page render array.
   * @param \Drupal\nttdata_voting\Entity\QuestionInterface $question
   *   The current voting question.
   *
   * @return array<string, mixed>
   *   The render array with cache metadata applied.
   */
  private function applyCacheability(
    array $build,
    QuestionInterface $question,
  ): array {
    CacheableMetadata::createFromObject($question)
      ->addCacheContexts(['user'])
      ->addCacheTags([
        'config:nttdata_voting.settings',
        'nttdata_question_option_list',
        'nttdata_vote_list',
      ])
      ->setCacheMaxAge(0)
      ->applyTo($build);

    return $build;
  }

}
