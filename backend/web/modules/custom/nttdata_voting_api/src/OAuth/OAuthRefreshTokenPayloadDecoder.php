<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\OAuth;

use Defuse\Crypto\Core;
use Defuse\Crypto\Crypto;
use Defuse\Crypto\Exception\WrongKeyOrModifiedCiphertextException;
use Drupal\Core\Site\Settings;

/**
 * Decodes the encrypted refresh-token format emitted by League OAuth2 Server.
 */
final readonly class OAuthRefreshTokenPayloadDecoder implements OAuthRefreshTokenPayloadDecoderInterface {

  /**
   * {@inheritdoc}
   */
  public function decode(string $encrypted_refresh_token): ?OAuthRefreshTokenPayload {
    try {
      $json = Crypto::decryptWithPassword(
        $encrypted_refresh_token,
        $this->encryptionPassword(),
      );
    }
    catch (WrongKeyOrModifiedCiphertextException) {
      return NULL;
    }

    try {
      $payload = json_decode($json, TRUE, 16, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException) {
      return NULL;
    }

    if (!is_array($payload)) {
      return NULL;
    }

    $refresh_token_id = $this->identifier($payload, 'refresh_token_id');
    $access_token_id = $this->identifier($payload, 'access_token_id');
    $user_id = $this->identifier($payload, 'user_id');
    $client_id = $this->identifier($payload, 'client_id');
    $expires_at = $this->futureTimestamp($payload);
    if (
      $refresh_token_id === NULL
      || $access_token_id === NULL
      || $user_id === NULL
      || $client_id === NULL
      || $expires_at === NULL
    ) {
      return NULL;
    }

    return new OAuthRefreshTokenPayload(
      $refresh_token_id,
      $access_token_id,
      $user_id,
      $client_id,
      $expires_at,
    );
  }

  /**
   * Gets a bounded scalar identifier from the decrypted envelope.
   *
   * @param array<mixed> $payload
   *   Decrypted refresh-token data.
   * @param string $key
   *   Payload key holding the identifier.
   */
  private function identifier(array $payload, string $key): ?string {
    $value = $payload[$key] ?? NULL;
    if (!is_string($value) && !is_int($value)) {
      return NULL;
    }

    $identifier = (string) $value;
    if ($identifier === '' || strlen($identifier) > 128) {
      return NULL;
    }

    return $identifier;
  }

  /**
   * Gets a strictly typed, unexpired token timestamp.
   *
   * @param array<mixed> $payload
   *   Decrypted refresh-token data.
   */
  private function futureTimestamp(array $payload): ?int {
    $value = $payload['expire_time'] ?? NULL;
    if (is_string($value) && ctype_digit($value)) {
      $value = (int) $value;
    }
    if (!is_int($value) || $value <= time()) {
      return NULL;
    }

    return $value;
  }

  /**
   * Gets the exact password derivation used by Simple OAuth 6.x.
   */
  private function encryptionPassword(): string {
    $hash_salt = Settings::getHashSalt();
    if (Core::ourStrlen($hash_salt) < 32) {
      throw new \UnexpectedValueException('The site hash salt is invalid.');
    }

    $password = Core::ourSubstr($hash_salt, 0, 32);
    if (!is_string($password)) {
      throw new \UnexpectedValueException('The site hash salt is invalid.');
    }

    return $password;
  }

}
