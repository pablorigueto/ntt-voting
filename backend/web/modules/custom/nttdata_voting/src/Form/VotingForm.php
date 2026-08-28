<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\nttdata_voting\Application\CastVoteHandlerInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Exception\DuplicateVoteException;
use Drupal\nttdata_voting\Exception\InvalidVotingOptionException;
use Drupal\nttdata_voting\Exception\VotingUnavailableException;
use Drupal\nttdata_voting\Repository\QuestionOptionRepositoryInterface;
use Drupal\nttdata_voting\Repository\QuestionRepositoryInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides the authenticated CMS voting form.
 */
final class VotingForm extends FormBase {

  /**
   * Constructs the voting form.
   */
  public function __construct(
    protected readonly AccountProxyInterface $currentUser,
    protected readonly QuestionRepositoryInterface $questionRepository,
    protected readonly QuestionOptionRepositoryInterface $optionRepository,
    protected readonly VoteRepositoryInterface $voteRepository,
    protected readonly CastVoteHandlerInterface $castVoteHandler,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('current_user'),
      $container->get(QuestionRepositoryInterface::class),
      $container->get(QuestionOptionRepositoryInterface::class),
      $container->get(VoteRepositoryInterface::class),
      $container->get(CastVoteHandlerInterface::class),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'nttdata_voting_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   * @param \Drupal\nttdata_voting\Entity\QuestionInterface|null $question
   *   The question receiving the vote.
   *
   * @return array<string, mixed>
   *   The voting form.
   */
  public function buildForm(
    array $form,
    FormStateInterface $form_state,
    ?QuestionInterface $question = NULL,
  ): array {
    if ($question === NULL || (int) $question->id() <= 0) {
      throw new \LogicException('A persisted question is required to build the voting form.');
    }

    $question_id = (int) $question->id();
    $form_state->set('question_id', $question_id);
    $form['#cache'] = [
      'contexts' => ['user'],
      'tags' => array_merge($question->getCacheTags(), [
        'config:nttdata_voting.settings',
        'nttdata_question_option_list',
        'nttdata_vote_list',
      ]),
      'max-age' => 0,
    ];

    if ($this->hasCurrentUserVoted($question_id)) {
      $form['already_voted'] = [
        '#type' => 'container',
        '#attributes' => ['role' => 'status'],
        'message' => [
          '#plain_text' => $this->t('You have already voted on this question.'),
        ],
      ];
      return $form;
    }

    $options = $this->optionRepository->findActiveByQuestion($question_id);
    if ($options === []) {
      $form['unavailable'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('This question has no options available for voting.'),
      ];
      return $form;
    }

    $form['option_id'] = [
      '#type' => 'radios',
      '#title' => $this->t('Choose one option'),
      '#options' => $this->buildRadioOptions($options),
      '#required' => TRUE,
    ];
    $form['option_details'] = $this->buildOptionDetails($options);
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Vote'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $question_id = (int) $form_state->get('question_id');
    $option_id = filter_var($form_state->getValue('option_id'), FILTER_VALIDATE_INT);
    if ($option_id === FALSE) {
      $form_state->setErrorByName('option_id', $this->t('Select a valid option.'));
      return;
    }

    $option = $this->optionRepository->findById($option_id);
    if (
      $option === NULL
      || !$option->isActive()
      || $option->getQuestionId() !== $question_id
    ) {
      $form_state->setErrorByName('option_id', $this->t('The selected option is not available for this question.'));
      return;
    }

    $form_state->set('selected_option_id', $option_id);
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $question = $this->questionRepository
      ->findById((int) $form_state->get('question_id'));
    $option = $this->optionRepository
      ->findById((int) $form_state->get('selected_option_id'));
    if ($question === NULL || $option === NULL) {
      throw new \LogicException('The validated voting selection could not be loaded.');
    }

    try {
      $this->castVoteHandler->cast($question, $option, $this->currentUser);
      $this->messenger()->addStatus($this->t('Your vote for %option was recorded.', [
        '%option' => $option->getTitle(),
      ]));
    }
    catch (DuplicateVoteException) {
      $this->messenger()->addWarning($this->t('You have already voted on this question.'));
    }
    catch (InvalidVotingOptionException | VotingUnavailableException) {
      $this->messenger()->addError($this->t('Voting is no longer available for this selection.'));
    }

    $form_state->setRedirect('entity.nttdata_question.canonical', [
      'nttdata_question' => $question->id(),
    ]);
  }

  /**
   * Determines whether the current account already voted.
   */
  private function hasCurrentUserVoted(int $question_id): bool {
    $account_id = (int) $this->currentUser->id();
    if ($account_id <= 0) {
      return FALSE;
    }

    return $this->voteRepository
      ->existsForQuestionAndVoter($question_id, $account_id);
  }

  /**
   * Builds radio labels keyed by option ID.
   *
   * @param list<\Drupal\nttdata_voting\Entity\QuestionOptionInterface> $options
   *   The active options.
   *
   * @return array<int, string>
   *   The radio labels.
   */
  private function buildRadioOptions(array $options): array {
    $radio_options = [];
    foreach ($options as $option) {
      $radio_options[(int) $option->id()] = $option->getTitle();
    }

    return $radio_options;
  }

  /**
   * Builds accessible descriptions and images for every option.
   *
   * @param list<\Drupal\nttdata_voting\Entity\QuestionOptionInterface> $options
   *   The active options.
   *
   * @return array<string, mixed>
   *   The option details render array.
   */
  private function buildOptionDetails(array $options): array {
    $items = [];
    foreach ($options as $option) {
      $items[] = $this->buildOptionDetail($option);
    }

    return [
      '#theme' => 'item_list',
      '#title' => $this->t('Option details'),
      '#items' => $items,
    ];
  }

  /**
   * Builds one option detail item.
   *
   * @return array<string, mixed>
   *   The option detail render array.
   */
  private function buildOptionDetail(QuestionOptionInterface $option): array {
    $detail = [
      '#type' => 'container',
      'title' => [
        '#type' => 'html_tag',
        '#tag' => 'strong',
        '#value' => Html::escape($option->getTitle()),
      ],
    ];

    if ($option->getDescription() !== '') {
      $detail['description'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => Html::escape($option->getDescription()),
      ];
    }

    $image = $option->getImage();
    $image_item = $option->get('image_id')->first();
    if ($image !== NULL && $image_item !== NULL) {
      $detail['image'] = [
        '#theme' => 'image',
        '#uri' => $image->getFileUri(),
        '#alt' => $image_item->get('alt')->getString(),
      ];
    }

    return $detail;
  }

}
