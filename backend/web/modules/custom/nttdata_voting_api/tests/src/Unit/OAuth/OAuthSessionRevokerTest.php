<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\OAuth;

use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Transaction;
use Drupal\Core\Database\Transaction\TransactionManagerInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\consumers\Entity\Consumer;
use Drupal\nttdata_voting_api\OAuth\OAuthRefreshTokenPayload;
use Drupal\nttdata_voting_api\OAuth\OAuthRefreshTokenPayloadDecoderInterface;
use Drupal\nttdata_voting_api\OAuth\OAuthSessionRevoker;
use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;
use Drupal\simple_oauth\Entity\Oauth2TokenInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests ownership boundaries while revoking OAuth session tokens.
 */
#[Group('nttdata_voting_api')]
final class OAuthSessionRevokerTest extends UnitTestCase {

  /**
   * Tests that a matching refresh token is revoked with the current access.
   */
  public function testRevokesMatchingTokenPair(): void {
    $access_token = $this->accessToken('7', 'access-token-id');
    $refresh_token = $this->revocableToken();
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->expects($this->once())
      ->method('loadByProperties')
      ->with([
        'bundle' => 'refresh_token',
        'value' => 'refresh-token-id',
        'auth_user_id' => '7',
      ])
      ->willReturn([9 => $refresh_token]);

    $this->revoker($storage, new OAuthRefreshTokenPayload(
      'refresh-token-id',
      'access-token-id',
      '7',
      'nttdata-next',
      time() + 3600,
    ))->revoke(
      $this->account($access_token),
      'matching-refresh-token',
    );
  }

  /**
   * Tests that an unowned refresh token is invisible and remains untouched.
   */
  public function testIgnoresRefreshTokenOutsideCurrentOwnerAndClient(): void {
    $access_token = $this->accessToken('7', 'access-token-id');
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->expects($this->never())->method('loadByProperties');

    $this->revoker($storage, new OAuthRefreshTokenPayload(
      'foreign-refresh-token-id',
      'foreign-access-token-id',
      '8',
      'nttdata-next',
      time() + 3600,
    ), FALSE)->revoke(
      $this->account($access_token),
      'foreign-refresh-token',
    );
  }

  /**
   * Creates an access token that must be revoked and persisted.
   */
  private function accessToken(
    string $user_id,
    string $access_token_id,
  ): Oauth2TokenInterface {
    $token = $this->revocableToken();
    $token->method('get')->willReturnMap([
      ['auth_user_id', $this->field($user_id)],
      ['value', $this->field($access_token_id)],
    ]);

    return $token;
  }

  /**
   * Creates a token expected to be newly revoked and saved once.
   *
   * @return \Drupal\simple_oauth\Entity\Oauth2TokenInterface&\PHPUnit\Framework\MockObject\MockObject
   *   Revocable OAuth token mock.
   */
  private function revocableToken(): Oauth2TokenInterface&MockObject {
    $token = $this->createMock(Oauth2TokenInterface::class);
    $token->method('isRevoked')->willReturn(FALSE);
    $token->expects($this->once())->method('revoke');
    $token->expects($this->once())->method('save');

    return $token;
  }

  /**
   * Creates a field list exposing one entity-reference target ID.
   *
   * @return \Drupal\Core\Field\FieldItemListInterface<\Drupal\Core\Field\FieldItemInterface>
   *   Field item list mock.
   */
  private function field(string $value): FieldItemListInterface {
    $field = $this->createMock(FieldItemListInterface::class);
    $field->method('getString')->willReturn($value);

    return $field;
  }

  /**
   * Creates the authenticated token-decorated account.
   */
  private function account(
    Oauth2TokenInterface $access_token,
  ): TokenAuthUserInterface {
    $account = $this->createMock(TokenAuthUserInterface::class);
    $account->method('getToken')->willReturn($access_token);
    $consumer = $this->createMock(Consumer::class);
    $consumer->method('getClientId')->willReturn('nttdata-next');
    $account->method('getConsumer')->willReturn($consumer);

    return $account;
  }

  /**
   * Creates the revoker and verifies successful transaction completion.
   */
  private function revoker(
    EntityStorageInterface $storage,
    ?OAuthRefreshTokenPayload $payload,
    bool $expects_storage = TRUE,
  ): OAuthSessionRevoker {
    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->expects(
      $expects_storage ? $this->once() : $this->never(),
    )
      ->method('getStorage')
      ->with('oauth2_token')
      ->willReturn($storage);
    $decoder = $this->createMock(OAuthRefreshTokenPayloadDecoderInterface::class);
    $decoder->expects($this->once())
      ->method('decode')
      ->willReturn($payload);
    $transaction_manager = $this->createMock(TransactionManagerInterface::class);
    $transaction_manager->expects($this->once())
      ->method('unpile')
      ->with('oauth-revocation', 'test-transaction');
    $transaction_manager->method('purge');
    $database = $this->createMock(Connection::class);
    $database->method('transactionManager')->willReturn($transaction_manager);
    $transaction = new Transaction(
      $database,
      'oauth-revocation',
      'test-transaction',
    );
    $database->expects($this->once())
      ->method('startTransaction')
      ->willReturn($transaction);

    return new OAuthSessionRevoker($entity_type_manager, $database, $decoder);
  }

}
