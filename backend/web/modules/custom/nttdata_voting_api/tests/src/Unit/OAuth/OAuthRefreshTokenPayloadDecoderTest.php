<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\OAuth;

use Defuse\Crypto\Core;
use Defuse\Crypto\Crypto;
use Drupal\Core\Site\Settings;
use Drupal\nttdata_voting_api\OAuth\OAuthRefreshTokenPayloadDecoder;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests authenticated decoding of League OAuth2 refresh-token envelopes.
 */
#[Group('nttdata_voting_api')]
final class OAuthRefreshTokenPayloadDecoderTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    new Settings(['hash_salt' => str_repeat('test-hash-salt-', 4)]);
  }

  /**
   * Tests identifiers and expiry from an authentic encrypted envelope.
   */
  public function testDecodesAuthenticUnexpiredEnvelope(): void {
    $expires_at = time() + 3600;
    $payload = (new OAuthRefreshTokenPayloadDecoder())->decode(
      $this->encrypt($expires_at),
    );

    $this->assertNotNull($payload);
    $this->assertSame('refresh-id', $payload->refreshTokenId);
    $this->assertSame('access-id', $payload->accessTokenId);
    $this->assertSame('7', $payload->userId);
    $this->assertSame('nttdata-next', $payload->clientId);
    $this->assertSame($expires_at, $payload->expiresAt);
  }

  /**
   * Tests fail-closed behavior for invalid and expired envelopes.
   */
  public function testRejectsInvalidOrExpiredEnvelope(): void {
    $decoder = new OAuthRefreshTokenPayloadDecoder();

    $this->assertNull($decoder->decode('not-an-encrypted-refresh-token'));
    $this->assertNull($decoder->decode($this->encrypt(time() - 1)));
  }

  /**
   * Encrypts the same payload format produced by League OAuth2 Server.
   */
  private function encrypt(int $expires_at): string {
    $password = Core::ourSubstr(Settings::getHashSalt(), 0, 32);
    if (!is_string($password)) {
      throw new \UnexpectedValueException('The test hash salt is invalid.');
    }

    return Crypto::encryptWithPassword(
      json_encode([
        'client_id' => 'nttdata-next',
        'refresh_token_id' => 'refresh-id',
        'access_token_id' => 'access-id',
        'scopes' => ['nttdata_voting_api:read'],
        'user_id' => '7',
        'expire_time' => $expires_at,
      ], JSON_THROW_ON_ERROR),
      $password,
    );
  }

}
