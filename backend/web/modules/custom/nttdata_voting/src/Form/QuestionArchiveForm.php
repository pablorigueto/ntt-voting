<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\nttdata_voting\Application\QuestionLifecycleManagerInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirms the archival of a voting question.
 */
final class QuestionArchiveForm extends ConfirmFormBase {

  /**
   * The question being archived.
   */
  protected QuestionInterface $question;

  /**
   * Constructs the form.
   */
  public function __construct(
    protected readonly QuestionLifecycleManagerInterface $lifecycleManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get(QuestionLifecycleManagerInterface::class));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'nttdata_voting_question_archive_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Archive question %question?', [
      '%question' => $this->question->getQuestion(),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('Archived questions remain available for reporting, but cannot receive new votes.');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Archive');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromRoute('entity.nttdata_question.collection');
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   * @param \Drupal\nttdata_voting\Entity\QuestionInterface|null $nttdata_question
   *   The question being archived.
   *
   * @return array<string, mixed>
   *   The confirmation form.
   */
  public function buildForm(
    array $form,
    FormStateInterface $form_state,
    ?QuestionInterface $nttdata_question = NULL,
  ): array {
    if ($nttdata_question === NULL) {
      throw new \LogicException('A question is required for archival.');
    }

    $this->question = $nttdata_question;
    return parent::buildForm($form, $form_state);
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
    $archived = $this->lifecycleManager->archive($this->question);
    $this->messenger()->addStatus($archived
      ? $this->t('Question %question has been archived.', [
        '%question' => $this->question->getQuestion(),
      ])
      : $this->t('Question %question was already archived.', [
        '%question' => $this->question->getQuestion(),
      ]));
    $form_state->setRedirect('entity.nttdata_question.collection');
  }

}
