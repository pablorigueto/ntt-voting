<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;
use Drupal\simple_oauth\Entity\Oauth2TokenInterface;

/**
 * Revokes only the OAuth token pair owned by the authenticated BFF session.
 */
final readonly class OAuthSessionRevoker implements OAuthSessionRevokerInterface {

  /**
   * Constructs the revoker.
   */
  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private Connection $database,
    private OAuthRefreshTokenPayloadDecoderInterface $refreshTokenDecoder,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function revoke(
    TokenAuthUserInterface $account,
    string $refresh_token,
  ): void {
    $access_token = $account->getToken();
    $user_id = $access_token->get('auth_user_id')->getString();
    $access_token_id = $access_token->get('value')->getString();
    $client_id = $account->getConsumer()->getClientId();
    if ($user_id === '' || $access_token_id === '' || $client_id === '') {
      throw new \UnexpectedValueException(
        'The authenticated OAuth access token has no owner or client.',
      );
    }

    $transaction = $this->database->startTransaction();
    try {
      $this->revokeToken($access_token);
      foreach ($this->matchingRefreshTokens(
        $this->refreshTokenDecoder->decode($refresh_token),
        $user_id,
        $access_token_id,
        $client_id,
      ) as $matching_refresh_token) {
        $this->revokeToken($matching_refresh_token);
      }
      $transaction->commitOrRelease();
    }
    catch (\Throwable $exception) {
      $transaction->rollBack();
      throw $exception;
    }
  }

  /**
   * Loads refresh tokens matching the exact token, owner, and OAuth client.
   *
   * @return list<\Drupal\simple_oauth\Entity\Oauth2TokenInterface>
   *   Matching refresh-token entities.
   */
  private function matchingRefreshTokens(
    ?OAuthRefreshTokenPayload $payload,
    string $user_id,
    string $access_token_id,
    string $client_id,
  ): array {
    if ($payload === NULL) {
      return [];
    }
    if (
      !hash_equals($user_id, $payload->userId)
      || !hash_equals($access_token_id, $payload->accessTokenId)
      || !hash_equals($client_id, $payload->clientId)
    ) {
      return [];
    }

    $entities = $this->tokenStorage()->loadByProperties([
      'bundle' => 'refresh_token',
      'value' => $payload->refreshTokenId,
      'auth_user_id' => $user_id,
    ]);

    return array_values(array_filter(
      $entities,
      static fn (object $entity): bool => $entity instanceof Oauth2TokenInterface,
    ));
  }

  /**
   * Revokes and persists one token unless it is already revoked.
   */
  private function revokeToken(Oauth2TokenInterface $token): void {
    if ($token->isRevoked()) {
      return;
    }

    $token->revoke();
    $token->save();
  }

  /**
   * Gets the OAuth token entity storage.
   */
  private function tokenStorage(): EntityStorageInterface {
    return $this->entityTypeManager->getStorage('oauth2_token');
  }

}
