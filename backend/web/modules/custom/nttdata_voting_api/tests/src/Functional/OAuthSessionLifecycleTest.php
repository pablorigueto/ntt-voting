<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Functional;

use Behat\Mink\Driver\BrowserKitDriver;
use Drupal\Core\Url;
use Drupal\nttdata_voting_api\OAuth\OAuthClientProvisionerInterface;
use Drupal\simple_oauth\Entity\Oauth2TokenInterface;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\Response as BrowserKitResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exercises OAuth back-channel revocation and front-channel logout over HTTP.
 */
#[Group('nttdata_voting_api')]
#[RunTestsInSeparateProcesses]
final class OAuthSessionLifecycleTest extends BrowserTestBase {

  private const ACCESS_PERMISSION = 'access nttdata voting api';

  private const READ_SCOPE = 'nttdata_voting_api:read';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['nttdata_voting_api'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->configureOauthKeys();
    $this->config('simple_oauth.settings')
      ->set('scope_provider', 'static')
      ->set('disable_openid_connect', TRUE)
      ->save();
    $this->container->get(OAuthClientProvisionerInterface::class)
      ->provision();
  }

  /**
   * Tests the complete OAuth session termination security boundary.
   */
  public function testOauthSessionRevocationSecurity(): void {
    $this->assertRevocationBoundaryRejectsAnonymousRequest();
    $this->assertOwnedOauthSessionIsRevoked();
    $this->assertForeignRefreshTokenIsNotRevoked();
  }

  /**
   * Tests CSRF-protected front-channel logout and redirect allowlisting.
   */
  public function testFrontChannelLogoutSecurity(): void {
    $this->assertFrontChannelLogoutRejectsOpenRedirects();
  }

  /**
   * Asserts revocation of the authenticated access and matching refresh token.
   */
  private function assertOwnedOauthSessionIsRevoked(): void {
    $account = $this->createOauthUser();
    $tokens = $this->authorize($account);

    $this->revoke($tokens['access_token'], $tokens['refresh_token']);
    $this->assertSession()->statusCodeEquals(Response::HTTP_NO_CONTENT);
    $this->assertSame('', $this->browserResponse()->getContent());
    $this->assertStringContainsString(
      'no-store',
      $this->browserHeader('Cache-Control'),
    );
    $this->assertRevocationSecurityHeaders();
    $this->assertTrue($this->token($tokens['access_entity_id'])->isRevoked());
    $this->assertTrue($this->token($tokens['refresh_entity_id'])->isRevoked());

    $this->browserClient()->request(
      'GET',
      Url::fromRoute('nttdata_voting_api.question_collection')->toString(),
      server: [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer ' . $tokens['access_token'],
      ],
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_UNAUTHORIZED);
    $this->drupalLogout();
  }

  /**
   * Asserts that revocation shares the protected JSON API boundary.
   */
  private function assertRevocationBoundaryRejectsAnonymousRequest(): void {
    $this->browserClient()->request(
      'POST',
      Url::fromRoute('nttdata_voting_api.oauth_session_revoke')->toString(),
      server: [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
      ],
      content: '{}',
    );

    $this->assertSession()->statusCodeEquals(Response::HTTP_UNAUTHORIZED);
    $this->assertSame(
      'application/problem+json',
      $this->browserHeader('Content-Type'),
    );
    $problem = json_decode(
      $this->browserResponse()->getContent(),
      TRUE,
      512,
      JSON_THROW_ON_ERROR,
    );
    $this->assertIsArray($problem);
    $this->assertSame(Response::HTTP_UNAUTHORIZED, $problem['status']);
    $this->assertSame(
      'urn:nttdata:voting:problem:authentication-required',
      $problem['type'],
    );
    $this->assertRevocationSecurityHeaders();
  }

  /**
   * Asserts common security and correlation headers on revocation responses.
   */
  private function assertRevocationSecurityHeaders(): void {
    $this->assertNotSame(
      '',
      $this->browserHeader('X-Request-ID'),
    );
    $this->assertSame(
      "default-src 'none'; frame-ancestors 'none'",
      $this->browserHeader('Content-Security-Policy'),
    );
    $this->assertSame(
      'no-referrer',
      $this->browserHeader('Referrer-Policy'),
    );
    $this->assertSame(
      'nosniff',
      $this->browserHeader('X-Content-Type-Options'),
    );
  }

  /**
   * Asserts that an alien refresh token is ignored with the same 204 response.
   */
  private function assertForeignRefreshTokenIsNotRevoked(): void {
    $owner = $this->createOauthUser();
    $owner_tokens = $this->authorize($owner);
    $this->drupalLogout();
    $other = $this->createOauthUser();
    $other_tokens = $this->authorize($other);

    $this->revoke(
      $owner_tokens['access_token'],
      $other_tokens['refresh_token'],
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_NO_CONTENT);
    $this->assertTrue(
      $this->token($owner_tokens['access_entity_id'])->isRevoked(),
    );
    $this->assertFalse(
      $this->token($owner_tokens['refresh_entity_id'])->isRevoked(),
    );
    $this->assertFalse(
      $this->token($other_tokens['access_entity_id'])->isRevoked(),
    );
    $this->assertFalse(
      $this->token($other_tokens['refresh_entity_id'])->isRevoked(),
    );
    $this->drupalLogout();
  }

  /**
   * Asserts CSRF-protected logout and fail-closed return URL handling.
   */
  private function assertFrontChannelLogoutRejectsOpenRedirects(): void {
    $account = $this->drupalCreateUser();
    $this->drupalLogin($account);
    $safe_destination = 'https://frontend.nttdata-voting.lndo.site/login';
    $url = Url::fromRoute('nttdata_voting_api.oauth_logout', options: [
      'query' => ['return_to' => 'https://attacker.example/login'],
    ]);

    $this->drupalGet($url);
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $this->assertSession()->hiddenFieldExists('form_token');
    $this->assertSession()->linkByHrefExists($safe_destination);

    $client = $this->browserClient();
    $client->followRedirects(FALSE);
    try {
      $form = $client->getCrawler()
        ->selectButton('Log out')
        ->form();
      $client->submit($form);
      $this->assertSession()->statusCodeEquals(Response::HTTP_SEE_OTHER);
      $this->assertSame(
        $safe_destination,
        $this->browserHeader('Location'),
      );
    }
    finally {
      $client->followRedirects(TRUE);
    }

    $this->drupalGet(Url::fromRoute('nttdata_voting_api.oauth_logout'));
    $this->assertSession()->statusCodeEquals(Response::HTTP_FORBIDDEN);
  }

  /**
   * Configures an ephemeral RSA key pair for this isolated test site.
   */
  private function configureOauthKeys(): void {
    $resource = openssl_pkey_new([
      'private_key_bits' => 2048,
      'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);
    if ($resource === FALSE) {
      throw new \RuntimeException('Unable to generate the test RSA key pair.');
    }
    if (!openssl_pkey_export($resource, $private_key)) {
      throw new \RuntimeException('Unable to export the test private key.');
    }

    $details = openssl_pkey_get_details($resource);
    if (!is_array($details) || !isset($details['key'])) {
      throw new \RuntimeException('Unable to export the test public key.');
    }

    $private_path = 'private://oauth-lifecycle-private.key';
    $public_path = 'private://oauth-lifecycle-public.key';
    if (file_put_contents($private_path, $private_key) === FALSE) {
      throw new \RuntimeException('Unable to write the test private key.');
    }
    if (file_put_contents($public_path, $details['key']) === FALSE) {
      throw new \RuntimeException('Unable to write the test public key.');
    }
    chmod($private_path, 0600);
    chmod($public_path, 0600);

    $this->config('simple_oauth.settings')
      ->set('private_key', $private_path)
      ->set('public_key', $public_path)
      ->save();
  }

  /**
   * Creates a user permitted to grant the API read scope.
   */
  private function createOauthUser(): UserInterface {
    return $this->drupalCreateUser([
      self::ACCESS_PERMISSION,
      'grant simple_oauth codes',
    ]);
  }

  /**
   * Obtains one Authorization Code token pair with PKCE S256.
   *
   * @return array{
   *   access_token: string,
   *   refresh_token: string,
   *   access_entity_id: int,
   *   refresh_entity_id: int
   *   }
   *   Issued token values and their persisted entity IDs.
   */
  private function authorize(UserInterface $account): array {
    $this->drupalLogin($account);
    $verifier = $this->base64UrlEncode(random_bytes(64));
    $challenge = $this->base64UrlEncode(hash('sha256', $verifier, TRUE));
    $state = $this->base64UrlEncode(random_bytes(24));
    $config = $this->config('nttdata_voting_api.settings');
    $redirect_uri = (string) $config->get('oauth.redirect_uris.0');

    $this->drupalGet(Url::fromRoute('oauth2_token.authorize'), [
      'query' => [
        'response_type' => 'code',
        'client_id' => (string) $config->get('oauth.client_id'),
        'redirect_uri' => $redirect_uri,
        'scope' => self::READ_SCOPE,
        'state' => $state,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
      ],
    ]);
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);

    $client = $this->browserClient();
    $client->followRedirects(FALSE);
    try {
      $this->submitForm([], 'Allow');
      $this->assertSession()->statusCodeEquals(Response::HTTP_FOUND);
      $location = $this->browserHeader('Location');
    }
    finally {
      $client->followRedirects(TRUE);
    }

    $query = [];
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    $this->assertSame($state, $query['state'] ?? NULL);
    $code = $query['code'] ?? NULL;
    if (!is_string($code) || $code === '') {
      throw new \RuntimeException('The authorization response has no code.');
    }

    $client->request(
      'POST',
      Url::fromRoute('oauth2_token.token')->toString(),
      server: [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
      ],
      content: http_build_query([
        'grant_type' => 'authorization_code',
        'client_id' => (string) $config->get('oauth.client_id'),
        'redirect_uri' => $redirect_uri,
        'scope' => self::READ_SCOPE,
        'code' => $code,
        'code_verifier' => $verifier,
      ]),
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $response = json_decode(
      $this->browserResponse()->getContent(),
      TRUE,
      512,
      JSON_THROW_ON_ERROR,
    );
    if (!is_array($response)) {
      throw new \RuntimeException('The token response is invalid.');
    }

    $access_token = $response['access_token'] ?? NULL;
    $refresh_token = $response['refresh_token'] ?? NULL;
    if (!is_string($access_token) || !is_string($refresh_token)) {
      throw new \RuntimeException('The token response has no token pair.');
    }

    return [
      'access_token' => $access_token,
      'refresh_token' => $refresh_token,
      'access_entity_id' => $this->latestTokenId($account, 'access_token'),
      'refresh_entity_id' => $this->latestTokenId($account, 'refresh_token'),
    ];
  }

  /**
   * Sends the authenticated infrastructure revocation request.
   */
  private function revoke(string $access_token, string $refresh_token): void {
    $this->browserClient()->request(
      'POST',
      Url::fromRoute('nttdata_voting_api.oauth_session_revoke')->toString(),
      server: [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer ' . $access_token,
        'CONTENT_TYPE' => 'application/json',
      ],
      content: json_encode(
        ['refresh_token' => $refresh_token],
        JSON_THROW_ON_ERROR,
      ),
    );
  }

  /**
   * Finds the most recently issued token entity of one bundle for an account.
   */
  private function latestTokenId(UserInterface $account, string $bundle): int {
    $ids = $this->container->get('entity_type.manager')
      ->getStorage('oauth2_token')
      ->getQuery()
      ->accessCheck(FALSE)
      ->condition('auth_user_id', $account->id())
      ->condition('bundle', $bundle)
      ->sort('id', 'DESC')
      ->range(0, 1)
      ->execute();
    $id = reset($ids);
    if ($id === FALSE) {
      throw new \RuntimeException('The issued OAuth token was not persisted.');
    }

    return (int) $id;
  }

  /**
   * Reloads one OAuth token entity after a revocation request.
   */
  private function token(int $id): Oauth2TokenInterface {
    $storage = $this->container->get('entity_type.manager')
      ->getStorage('oauth2_token');
    $storage->resetCache([$id]);
    $token = $storage->load($id);
    if (!$token instanceof Oauth2TokenInterface) {
      throw new \RuntimeException('The OAuth token entity is invalid.');
    }

    return $token;
  }

  /**
   * Gets the BrowserKit client shared by Drupal login and OAuth requests.
   *
   * @return \Symfony\Component\BrowserKit\AbstractBrowser<object, object>
   *   Browser client with its concrete response type.
   */
  private function browserClient(): AbstractBrowser {
    $driver = $this->getSession()->getDriver();
    $this->assertInstanceOf(BrowserKitDriver::class, $driver);

    return $driver->getClient();
  }

  /**
   * Gets the concrete BrowserKit response.
   */
  private function browserResponse(): BrowserKitResponse {
    $response = $this->browserClient()->getResponse();
    $this->assertInstanceOf(BrowserKitResponse::class, $response);

    return $response;
  }

  /**
   * Gets one required single-valued BrowserKit response header.
   */
  private function browserHeader(string $name): string {
    $value = $this->browserResponse()->getHeader($name);
    if (!is_string($value)) {
      throw new \RuntimeException(sprintf(
        'The %s response header is missing or not single-valued.',
        $name,
      ));
    }

    return $value;
  }

  /**
   * Encodes bytes without base64 padding for PKCE values.
   */
  private function base64UrlEncode(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
  }

}
