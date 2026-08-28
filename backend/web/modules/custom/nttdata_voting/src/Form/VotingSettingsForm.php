<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configures the global voting availability.
 */
final class VotingSettingsForm extends ConfigFormBase {

  /**
   * The editable configuration name.
   */
  private const CONFIG_NAME = 'nttdata_voting.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'nttdata_voting_settings_form';
  }

  /**
   * {@inheritdoc}
   *
   * @return list<string>
   *   The editable configuration names.
   */
  protected function getEditableConfigNames(): array {
    return [self::CONFIG_NAME];
  }

  /**
   * {@inheritdoc}
   *
   * @param array<mixed> $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   *
   * @return array<string, mixed>
   *   The settings form.
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable voting globally'),
      '#description' => $this->t('When disabled, no question can receive votes through the CMS or API.'),
      '#default_value' => (bool) $this->config(self::CONFIG_NAME)->get('enabled'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   *
   * @param array<mixed> $form
   *   The form render array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->configFactory->getEditable(self::CONFIG_NAME)
      ->set('enabled', (bool) $form_state->getValue('enabled'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
