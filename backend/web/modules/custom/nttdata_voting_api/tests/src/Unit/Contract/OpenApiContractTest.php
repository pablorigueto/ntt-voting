<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\Contract;

use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Yaml\Yaml;

/**
 * Protects the checked-in OpenAPI contract from structural drift.
 */
#[Group('nttdata_voting_api')]
final class OpenApiContractTest extends UnitTestCase {

  /**
   * Tests the documented version, paths, media types, and public identifiers.
   */
  public function testOpenApiContract(): void {
    $contract = Yaml::parseFile(
      dirname(DRUPAL_ROOT, 2) . '/docs/openapi/nttdata-voting-v1.yaml',
    );
    $this->assertIsArray($contract);
    $this->assertSame('3.1.0', $contract['openapi']);
    $this->assertSame([
      '/api/v1/questions',
      '/api/v1/questions/{uuid}',
      '/api/v1/questions/{uuid}/votes',
      '/api/v1/questions/{uuid}/results',
    ], array_keys($contract['paths']));

    $security_scheme = $contract['components']['securitySchemes']['oauth2'];
    $this->assertSame('oauth2', $security_scheme['type']);
    $flow = $security_scheme['flows']['authorizationCode'];
    $this->assertSame('/oauth/authorize', $flow['authorizationUrl']);
    $this->assertSame('/oauth/token', $flow['tokenUrl']);
    $this->assertSame([
      'nttdata_voting_api:read',
      'nttdata_voting_api:vote',
      'nttdata_voting_api:results',
    ], array_keys($flow['scopes']));
    $this->assertSame([
      'nttdata_voting_api:vote',
    ], $contract['paths']['/api/v1/questions/{uuid}/votes']['post']['security'][0]['oauth2']);
    $this->assertSame(
      '#/components/responses/PayloadTooLarge',
      $contract['paths']['/api/v1/questions/{uuid}/votes']['post']['responses']['413']['$ref'],
    );

    $schemas = $contract['components']['schemas'];
    $this->assertIsArray($schemas);
    $this->assertArrayHasKey('ProblemDetails', $schemas);
    $this->assertArrayHasKey('Vote', $schemas);
    $question_detail = $schemas['QuestionDetail'];
    $this->assertContains('has_voted', $question_detail['required']);
    $this->assertContains('can_vote', $question_detail['required']);
    $this->assertSame('boolean', $question_detail['properties']['has_voted']['type']);
    $this->assertSame('boolean', $question_detail['properties']['can_vote']['type']);
    $vote_properties = $schemas['Vote']['properties'];
    $this->assertArrayNotHasKey('voter_id', $vote_properties);
    $this->assertArrayNotHasKey('question_internal_id', $vote_properties);
  }

}
