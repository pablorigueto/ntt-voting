<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Controller;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\nttdata_voting_api\Http\RequestJsonDecoderInterface;
use Drupal\nttdata_voting_api\OAuth\OAuthSessionRevokerInterface;
use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Revokes the OAuth tokens held by one authenticated BFF session.
 */
final readonly class OAuthSessionRevocationController {

  private const MAX_REFRESH_TOKEN_BYTES = 1000;

  /**
   * Constructs the controller.
   */
  public function __construct(
    private RequestJsonDecoderInterface $requestDecoder,
    private OAuthSessionRevokerInterface $sessionRevoker,
    private AccountProxyInterface $currentUser,
  ) {}

  /**
   * Revokes the current access token and a matching refresh token.
   */
  public function __invoke(Request $request): Response {
    $refresh_token = $this->refreshToken($this->requestDecoder->decode($request));
    $account = $this->currentUser->getAccount();
    if (!$account instanceof TokenAuthUserInterface) {
      throw new AccessDeniedHttpException('OAuth authentication is required.');
    }

    $this->sessionRevoker->revoke($account, $refresh_token);

    return new Response('', Response::HTTP_NO_CONTENT, [
      'Cache-Control' => 'no-store, private',
    ]);
  }

  /**
   * Validates the strict infrastructure request payload.
   *
   * @param array<string, mixed> $payload
   *   Decoded JSON request object.
   */
  private function refreshToken(array $payload): string {
    if (array_keys($payload) !== ['refresh_token']) {
      throw new BadRequestHttpException(
        'The JSON body must contain only refresh_token.',
      );
    }

    $refresh_token = $payload['refresh_token'];
    if (!is_string($refresh_token)) {
      throw new BadRequestHttpException('refresh_token must be a string.');
    }
    if (
      $refresh_token === ''
      || strlen($refresh_token) > self::MAX_REFRESH_TOKEN_BYTES
    ) {
      throw new BadRequestHttpException('refresh_token has an invalid length.');
    }

    return $refresh_token;
  }

}
