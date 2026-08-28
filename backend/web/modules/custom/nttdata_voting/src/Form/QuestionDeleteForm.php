<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Form;

use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\nttdata_voting\Application\VotingContentDeletionManagerInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Exception\VotingContentHasVotesException;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirms safe deletion of a question and its options.
 */
final class QuestionDeleteForm extends ContentEntityDeleteForm {

  /**
   * The safe deletion service.
   */
  protected VotingContentDeletionManagerInterface $deletionManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->deletionManager = $container->get(VotingContentDeletionManagerInterface::class);
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('This action cannot be undone and will also delete every option belonging to this question.');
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
    $question = $this->getEntity();
    if (!$question instanceof QuestionInterface) {
      throw new \LogicException('Unexpected question delete form entity.');
    }

    $message = $this->getDeletionMessage();
    try {
      $this->deletionManager->deleteQuestion($question);
    }
    catch (VotingContentHasVotesException) {
      $this->messenger()->addError($this->t(
        'This question cannot be deleted because it has recorded votes. Archive it instead.',
      ));
      $form_state->setRedirect('entity.nttdata_question.collection');
      return;
    }

    $form_state->setRedirectUrl($this->getRedirectUrl());
    $this->messenger()->addStatus($message);
    $this->logDeletionMessage();
  }

}
