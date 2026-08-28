<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\nttdata_voting_api\OAuth\OAuthLogoutDestinationResolverInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Confirms Drupal front-channel logout for the first-party voting frontend.
 */
final class OAuthLogoutConfirmForm extends ConfirmFormBase {

  /**
   * Constructs the confirmation form.
   */
  public function __construct(
    protected readonly OAuthLogoutDestinationResolverInterface $destinationResolver,
    protected readonly RequestStack $httpRequestStack,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get(OAuthLogoutDestinationResolverInterface::class),
      $container->get('request_stack'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'nttdata_voting_api_oauth_logout_confirm';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->t('Are you sure you want to log out?');
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): TranslatableMarkup {
    return $this->t('This closes your Drupal sign-in session.');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText(): TranslatableMarkup {
    return $this->t('Log out');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromUri($this->destination());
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
    user_logout();
    $form_state->setResponse(new TrustedRedirectResponse(
      $this->destination(),
      303,
    ));
  }

  /**
   * Resolves the exact post-logout frontend URL.
   */
  private function destination(): string {
    $query = $this->httpRequestStack
      ->getCurrentRequest()
      ?->query
        ->all() ?? [];
    $requested = $query['return_to'] ?? NULL;

    return $this->destinationResolver->resolve(
      is_string($requested) ? $requested : NULL,
    );
  }

}
