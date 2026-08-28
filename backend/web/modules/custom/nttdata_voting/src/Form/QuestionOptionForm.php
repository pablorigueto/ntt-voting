<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides the administrative add and edit form for question options.
 */
final class QuestionOptionForm extends ContentEntityForm {

  /**
   * The current route match.
   */
  protected RouteMatchInterface $currentRouteMatch;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->currentRouteMatch = $container->get('current_route_match');
    return $instance;
  }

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
    $option = $this->getOptionEntity();
    $this->initializeParentQuestion($option);
    $form = parent::form($form, $form_state);

    if (!$option->isNew()) {
      $form['#title'] = $this->t('Edit option %option', [
        '%option' => $option->getTitle(),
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
    $option = $this->getOptionEntity();
    $is_new = $option->isNew();
    $status = $option->save();

    $this->messenger()->addStatus($is_new
      ? $this->t('Option %option has been created.', [
        '%option' => $option->getTitle(),
      ])
      : $this->t('Option %option has been updated.', [
        '%option' => $option->getTitle(),
      ]));

    $form_state->setRedirect('nttdata_voting.question_options', [
      'nttdata_question' => $option->getQuestionId(),
    ]);

    return $status;
  }

  /**
   * Initializes the immutable parent reference on a new option.
   */
  private function initializeParentQuestion(QuestionOptionInterface $option): void {
    if ($option->getQuestionId() !== NULL) {
      return;
    }

    $question = $this->currentRouteMatch->getParameter('nttdata_question');
    if (!$question instanceof QuestionInterface) {
      throw new \LogicException('A parent question is required to create an option.');
    }

    $option->setQuestionId((int) $question->id());
  }

  /**
   * Gets the typed form entity.
   */
  private function getOptionEntity(): QuestionOptionInterface {
    $option = $this->getEntity();
    if (!$option instanceof QuestionOptionInterface) {
      throw new \LogicException('Unexpected question option form entity.');
    }

    return $option;
  }

}
