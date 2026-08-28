<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Form;

use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\nttdata_voting\Application\VotingContentDeletionManagerInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Exception\VotingContentHasVotesException;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirms safe deletion of a question option.
 */
final class QuestionOptionDeleteForm extends ContentEntityDeleteForm {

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
   *
   * @param array<string, mixed> $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $option = $this->getEntity();
    if (!$option instanceof QuestionOptionInterface) {
      throw new \LogicException('Unexpected question option delete form entity.');
    }

    $message = $this->getDeletionMessage();
    $redirect = Url::fromRoute('nttdata_voting.question_options', [
      'nttdata_question' => $option->getQuestionId(),
    ]);

    try {
      $this->deletionManager->deleteOption($option);
    }
    catch (VotingContentHasVotesException) {
      $this->messenger()->addError($this->t(
        'This option cannot be deleted because it has recorded votes. Disable it instead.',
      ));
      $form_state->setRedirectUrl($redirect);
      return;
    }

    $form_state->setRedirectUrl($redirect);
    $this->messenger()->addStatus($message);
    $this->logDeletionMessage();
  }

}
