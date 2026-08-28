<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\consumers\Entity\ConsumerInterface;

/**
 * Reconciles the first-party public OAuth client from versioned settings.
 */
final readonly class OAuthClientProvisioner implements OAuthClientProvisionerInterface {

  /**
   * Scopes that the client may request through Authorization Code.
   */
  private const AUTHORIZATION_CODE_SCOPES = [
    'nttdata_voting_api:read',
    'nttdata_voting_api:vote',
    'nttdata_voting_api:results',
  ];

  /**
   * Constructs the provisioner.
   */
  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function provision(): ConsumerInterface {
    $config = $this->configFactory->get('nttdata_voting_api.settings');
    $client_id = (string) $config->get('oauth.client_id');
    if ($client_id === '') {
      throw new \LogicException('The OAuth client ID must be configured.');
    }

    $consumer = $this->load($client_id) ?? $this->create($client_id);
    $consumer->set('label', 'NTT DATA Voting Next.js');
    $consumer->set(
      'description',
      'First-party Next.js BFF using Authorization Code with PKCE.',
    );
    $consumer->set('third_party', FALSE);
    $consumer->set('is_default', FALSE);
    $consumer->set('grant_types', ['authorization_code', 'refresh_token']);
    $consumer->set('authorization_code_scopes', self::AUTHORIZATION_CODE_SCOPES);
    $consumer->set('scopes', []);
    $consumer->set('redirect', $this->redirectUris());
    $consumer->set('confidential', FALSE);
    $consumer->set('pkce', TRUE);
    $consumer->set('automatic_authorization', FALSE);
    $consumer->set('remember_approval', TRUE);
    $consumer->set(
      'access_token_expiration',
      max(60, (int) $config->get('oauth.access_token_ttl')),
    );
    $consumer->set(
      'refresh_token_expiration',
      max(300, (int) $config->get('oauth.refresh_token_ttl')),
    );
    $consumer->setPublished();
    $consumer->save();

    return $consumer;
  }

  /**
   * Loads the unique consumer for a client ID.
   */
  private function load(string $client_id): ?ConsumerInterface {
    $ids = $this->storage()->getQuery()
      ->accessCheck(FALSE)
      ->condition('client_id', $client_id)
      ->range(0, 1)
      ->execute();
    if ($ids === []) {
      return NULL;
    }

    $consumer = $this->storage()->load(reset($ids));
    if (!$consumer instanceof ConsumerInterface) {
      throw new \UnexpectedValueException('The OAuth consumer is invalid.');
    }

    return $consumer;
  }

  /**
   * Creates an unsaved consumer.
   */
  private function create(string $client_id): ConsumerInterface {
    $consumer = $this->storage()->create([
      'client_id' => $client_id,
      'label' => 'NTT DATA Voting Next.js',
    ]);
    if (!$consumer instanceof ConsumerInterface) {
      throw new \UnexpectedValueException('The OAuth consumer is invalid.');
    }

    return $consumer;
  }

  /**
   * Gets the consumer entity storage.
   */
  private function storage(): EntityStorageInterface {
    return $this->entityTypeManager->getStorage('consumer');
  }

  /**
   * Gets validated exact redirect URIs.
   *
   * @return list<string>
   *   Configured redirect URIs.
   */
  private function redirectUris(): array {
    $values = $this->configFactory
      ->get('nttdata_voting_api.settings')
      ->get('oauth.redirect_uris');
    if (!is_array($values)) {
      throw new \LogicException('At least one OAuth redirect URI is required.');
    }

    $redirects = array_values(array_filter($values, 'is_string'));
    if ($redirects === []) {
      throw new \LogicException('At least one OAuth redirect URI is required.');
    }

    return $redirects;
  }

}
