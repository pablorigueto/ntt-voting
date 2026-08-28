<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\Http;

use Drupal\nttdata_voting\Exception\DuplicateVoteException;
use Drupal\nttdata_voting_api\Exception\ApiValidationException;
use Drupal\nttdata_voting_api\Exception\PayloadTooLargeException;
use Drupal\nttdata_voting_api\Http\ProblemDetailsFactory;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * Tests safe mappings to the public error contract.
 */
#[Group('nttdata_voting_api')]
final class ProblemDetailsFactoryTest extends UnitTestCase {

  /**
   * Tests that internal numeric identifiers never leak in duplicate errors.
   */
  public function testMapsDuplicateVoteWithoutLeakingIds(): void {
    $problem = (new ProblemDetailsFactory())->create(
      DuplicateVoteException::forVoter(123, 456),
      Request::create('/api/v1/questions/example/votes'),
    );

    $this->assertSame(409, $problem->status);
    $this->assertSame(
      'urn:nttdata:voting:problem:duplicate-vote',
      $problem->type,
    );
    $this->assertStringNotContainsString('123', $problem->detail);
    $this->assertStringNotContainsString('456', $problem->detail);
  }

  /**
   * Tests preservation of structured field validation errors.
   */
  public function testMapsValidationErrors(): void {
    $errors = ['optionUuid' => ['A valid UUID is required.']];
    $problem = (new ProblemDetailsFactory())->create(
      new ApiValidationException($errors),
      Request::create('/api/v1/questions/example/votes'),
    );

    $this->assertSame(422, $problem->status);
    $this->assertSame($errors, $problem->errors);
  }

  /**
   * Tests stable OAuth authentication and throttling problem types.
   */
  public function testMapsSecurityHttpExceptions(): void {
    $factory = new ProblemDetailsFactory();
    $request = Request::create('/api/v1/questions');

    $unauthorized = $factory->create(
      new UnauthorizedHttpException('Bearer'),
      $request,
    );
    $this->assertSame(401, $unauthorized->status);
    $this->assertSame(
      'urn:nttdata:voting:problem:authentication-required',
      $unauthorized->type,
    );

    $rate_limited = $factory->create(
      new TooManyRequestsHttpException(60),
      $request,
    );
    $this->assertSame(429, $rate_limited->status);
    $this->assertSame(
      'urn:nttdata:voting:problem:rate-limit-exceeded',
      $rate_limited->type,
    );
  }

  /**
   * Tests the stable request-size problem contract.
   */
  public function testMapsPayloadTooLarge(): void {
    $problem = (new ProblemDetailsFactory())->create(
      new PayloadTooLargeException(),
      Request::create('/api/v1/questions/example/votes'),
    );

    $this->assertSame(413, $problem->status);
    $this->assertSame('Content Too Large', $problem->title);
    $this->assertSame(
      'urn:nttdata:voting:problem:payload-too-large',
      $problem->type,
    );
    $this->assertSame(
      'The JSON request body cannot exceed 1024 bytes.',
      $problem->detail,
    );
  }

}
