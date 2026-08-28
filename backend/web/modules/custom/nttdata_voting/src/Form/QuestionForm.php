<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Provides the administrative add and edit form for questions.
 */
final class QuestionForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   *
   * @return array<string, mixed>
   *   The entity form.
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    $question = $this->getQuestionEntity();

    if (!$question->isNew() && isset($form['code'])) {
      $form['code']['widget'][0]['value']['#disabled'] = TRUE;
      $form['code']['widget'][0]['value']['#description'] = $this->t(
        'The stable code cannot be changed after creation.',
      );
    }

    if (!$question->isNew()) {
      $form['#title'] = $this->t('Edit question %question', [
        '%question' => $question->getQuestion(),
      ]);
    }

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
  public function save(array $form, FormStateInterface $form_state): int {
    $question = $this->getQuestionEntity();
    $is_new = $question->isNew();
    $status = $question->save();

    $this->messenger()->addStatus($is_new
      ? $this->t('Question %question has been created. Add its response options next.', [
        '%question' => $question->getQuestion(),
      ])
      : $this->t('Question %question has been updated.', [
        '%question' => $question->getQuestion(),
      ]));

    if ($is_new) {
      $form_state->setRedirect('nttdata_voting.question_options', [
        'nttdata_question' => $question->id(),
      ]);
      return $status;
    }

    $form_state->setRedirect('entity.nttdata_question.collection');
    return $status;
  }

  /**
   * Gets the typed form entity.
   */
  private function getQuestionEntity(): QuestionInterface {
    $question = $this->getEntity();
    if (!$question instanceof QuestionInterface) {
      throw new \LogicException('Unexpected question form entity.');
    }

    return $question;
  }

}
