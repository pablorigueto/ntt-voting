<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\OAuth;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\nttdata_voting_api\OAuth\OAuthLogoutDestinationResolver;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests strict derivation of frontend logout destinations.
 */
#[Group('nttdata_voting_api')]
final class OAuthLogoutDestinationResolverTest extends UnitTestCase {

  /**
   * Tests exact allowlisting and safe fallback for untrusted destinations.
   */
  public function testResolvesOnlyConfiguredFrontendLoginUrls(): void {
    $resolver = $this->resolver([
      'https://frontend.example/api/auth/callback/drupal',
      'http://localhost:3001/api/auth/callback/drupal',
      'https://oauth.pstmn.io/v1/browser-callback',
      'https://ignored.example/api/auth/callback/drupal?unexpected=1',
    ]);

    $this->assertSame(
      'http://localhost:3001/login',
      $resolver->resolve('http://localhost:3001/login'),
    );
    $this->assertSame(
      'https://frontend.example/login',
      $resolver->resolve('https://attacker.example/login'),
    );
    $this->assertSame(
      'https://frontend.example/login',
      $resolver->resolve('https://frontend.example/login@attacker.example'),
    );
    $this->assertSame(
      'https://frontend.example/login',
      $resolver->resolve(NULL),
    );
  }

  /**
   * Tests fail-closed behavior when no first-party callback is configured.
   */
  public function testRejectsConfigurationWithoutFrontendCallback(): void {
    $resolver = $this->resolver([
      'https://oauth.pstmn.io/v1/browser-callback',
      'javascript:alert(1)',
    ]);

    $this->expectException(\LogicException::class);
    $resolver->resolve(NULL);
  }

  /**
   * Creates a resolver backed by the supplied redirect URI settings.
   *
   * @param array<mixed> $redirect_uris
   *   OAuth redirect URI configuration.
   */
  private function resolver(array $redirect_uris): OAuthLogoutDestinationResolver {
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')
      ->with('oauth.redirect_uris')
      ->willReturn($redirect_uris);
    $config_factory = $this->createMock(ConfigFactoryInterface::class);
    $config_factory->method('get')
      ->with('nttdata_voting_api.settings')
      ->willReturn($config);

    return new OAuthLogoutDestinationResolver($config_factory);
  }

}
