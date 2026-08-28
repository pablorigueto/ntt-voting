<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\Http;

use Drupal\nttdata_voting_api\Http\ApiEndpointBoundary;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the explicit HTTP surfaces owned by the API module.
 */
#[Group('nttdata_voting_api')]
final class ApiEndpointBoundaryTest extends UnitTestCase {

  /**
   * Tests the browser-facing voting API boundary.
   */
  #[DataProvider('votingApiPaths')]
  public function testVotingApiBoundary(string $path, bool $expected): void {
    $this->assertSame(
      $expected,
      (new ApiEndpointBoundary())->isVotingApi($path),
    );
  }

  /**
   * Tests all JSON endpoints that require common API protections.
   */
  #[DataProvider('protectedJsonApiPaths')]
  public function testProtectedJsonApiBoundary(
    string $path,
    bool $expected,
  ): void {
    $this->assertSame(
      $expected,
      (new ApiEndpointBoundary())->isProtectedJsonApi($path),
    );
  }

  /**
   * Provides paths for the browser-facing API boundary.
   *
   * @return iterable<string, array{string, bool}>
   *   Paths and their expected classification.
   */
  public static function votingApiPaths(): iterable {
    yield 'version root' => ['/api/v1', TRUE];
    yield 'version root slash' => ['/api/v1/', TRUE];
    yield 'versioned endpoint' => ['/api/v1/questions/example', TRUE];
    yield 'nearby version' => ['/api/v10/questions', FALSE];
    yield 'prefix collision' => ['/api/v1evil', FALSE];
    yield 'OAuth revocation' => ['/oauth/nttdata/revoke-session', FALSE];
    yield 'front-channel logout' => ['/oauth/nttdata/logout', FALSE];
  }

  /**
   * Provides paths for the complete protected JSON API boundary.
   *
   * @return iterable<string, array{string, bool}>
   *   Paths and their expected classification.
   */
  public static function protectedJsonApiPaths(): iterable {
    yield 'version root' => ['/api/v1', TRUE];
    yield 'versioned endpoint' => ['/api/v1/questions/example', TRUE];
    yield 'exact OAuth revocation' => [
      '/oauth/nttdata/revoke-session',
      TRUE,
    ];
    yield 'revocation trailing slash' => [
      '/oauth/nttdata/revoke-session/',
      FALSE,
    ];
    yield 'front-channel logout' => ['/oauth/nttdata/logout', FALSE];
    yield 'OAuth token endpoint' => ['/oauth/token', FALSE];
    yield 'unrelated page' => ['/', FALSE];
  }

}
