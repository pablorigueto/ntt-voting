<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Functional;

use Behat\Mink\Driver\BrowserKitDriver;
use Drupal\Core\Url;
use Drupal\nttdata_voting\Entity\Question;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOption;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;
use Drupal\nttdata_voting_api\OAuth\OAuthClientProvisionerInterface;
use Drupal\nttdata_voting_api\Observability\ApiMetricsCollectorInterface;
use Drupal\nttdata_voting_api\Observability\ApiMetricsStorageSchema;
use Drupal\nttdata_voting_api\Observability\ApiRequestMetric;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\DrupalTestBrowser;
use Drupal\user\UserInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Promise\Utils;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\BrowserKit\Response as BrowserKitResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exercises the complete manual REST API contract over HTTP.
 */
#[Group('nttdata_voting_api')]
#[RunTestsInSeparateProcesses]
final class VotingApiTest extends BrowserTestBase {

  private const ACCESS_PERMISSION = 'access nttdata voting api';

  private const VOTE_PERMISSION = 'cast nttdata voting api vote';

  private const RESULTS_PERMISSION = 'view nttdata voting api results';

  private const READ_SCOPE = 'nttdata_voting_api:read';

  private const VOTE_SCOPE = 'nttdata_voting_api:vote';

  private const RESULTS_SCOPE = 'nttdata_voting_api:results';

  private const CONCURRENT_VOTER_COUNT = 20;

  /**
   * Bearer token automatically added to API requests.
   */
  private ?string $accessToken = NULL;

  /**
   * User currently authenticated in the authorization browser.
   */
  private ?int $loggedInUserId = NULL;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['nttdata_voting_api', 'dblog'];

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
   * Tests exact aggregation across deterministic contention-reduction shards.
   */
  public function testApiMetricsAreAggregatedAtomically(): void {
    $database = $this->container->get('database');
    $database->truncate(ApiMetricsStorageSchema::TABLE)->execute();
    $collector = $this->container->get(ApiMetricsCollectorInterface::class);

    for ($index = 1; $index <= 64; $index++) {
      $is_success = $index % 2 === 0;
      $collector->record(new ApiRequestMetric(
        sprintf('00000000-0000-4000-8000-%012d', $index),
        $is_success ? 'nttdata_voting_api.question_collection' : 'nttdata_voting_api.vote_create',
        $is_success ? 200 : 409,
        (float) $index,
      ));
    }

    $snapshot = $collector->snapshot();
    $this->assertSame(64, $snapshot->totalRequests);
    $this->assertSame(2_080.0, $snapshot->totalDurationMilliseconds);
    $this->assertSame(64.0, $snapshot->maxDurationMilliseconds);
    $this->assertSame([200 => 32, 409 => 32], $snapshot->statusCounts);
    $this->assertSame(32, $snapshot->routeCounts['nttdata_voting_api.question_collection']);
    $this->assertSame(32, $snapshot->routeCounts['nttdata_voting_api.vote_create']);
    $this->assertNotNull($snapshot->lastRequestId);

    $row_count = (int) $database->select(ApiMetricsStorageSchema::TABLE)
      ->countQuery()
      ->execute()
      ?->fetchField();
    $this->assertGreaterThan(2, $row_count);
    $this->assertLessThanOrEqual(32, $row_count);
  }

  /**
   * Tests authentication, public fields, active filtering, and pagination.
   */
  public function testQuestionCollectionAndDetailContract(): void {
    $account = $this->createOauthUser([self::ACCESS_PERMISSION]);
    $first = $this->createQuestion((int) $account->id(), 'first');
    $active_option = $this->createOption($first, 'First active', -10);
    $this->createOption($first, 'First inactive', 0, FALSE);
    $this->createQuestion((int) $account->id(), 'second');
    $this->createQuestion((int) $account->id(), 'archived', TRUE, FALSE);

    $this->drupalLogin($account);
    $this->loggedInUserId = (int) $account->id();
    $this->request('GET', $this->collectionUrl());
    $this->assertProblem(
      Response::HTTP_UNAUTHORIZED,
      'authentication-required',
    );
    $this->assertStringStartsWith(
      'Bearer',
      $this->responseHeader('WWW-Authenticate'),
    );

    $this->accessToken = 'invalid-token';
    $this->request('GET', $this->collectionUrl());
    $this->assertProblem(
      Response::HTTP_UNAUTHORIZED,
      'authentication-required',
    );

    $this->accessToken = $this->authorize($account, [self::READ_SCOPE]);
    $request_id = '018f5f30-2d18-7c4e-8f22-1234567890ab';
    $collection = $this->requestRaw(
      'GET',
      $this->collectionUrl(['page[offset]' => 0, 'page[limit]' => 1]),
      '',
      server: ['HTTP_X_REQUEST_ID' => $request_id],
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $this->assertJsonContentType();
    $this->assertSame(2, $collection['meta']['total']);
    $this->assertSame(1, $collection['meta']['limit']);
    $this->assertCount(1, $collection['data']);
    $this->assertSame($request_id, $this->responseHeader('X-Request-ID'));
    $this->assertSame('300', $this->responseHeader('X-Drupal-Cache-Max-Age'));
    $this->assertStringContainsString(
      'nttdata_question_list',
      $this->responseHeader('X-Drupal-Cache-Tags'),
    );
    $this->assertArrayNotHasKey('code', $collection['data'][0]);
    $this->assertArrayNotHasKey('active', $collection['data'][0]);
    $this->assertTrue($collection['data'][0]['accepting_votes']);
    $this->assertStringContainsString(
      'config:nttdata_voting.settings',
      $this->responseHeader('X-Drupal-Cache-Tags'),
    );

    $detail = $this->request('GET', $this->questionUrl($first));
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $this->assertSame($first->uuid(), $detail['data']['id']);
    $this->assertTrue($detail['data']['accepting_votes']);
    $this->assertFalse($detail['data']['has_voted']);
    $this->assertFalse($detail['data']['can_vote']);
    $this->assertCount(1, $detail['data']['options']);
    $this->assertSame('no-store, private', $this->responseHeader('Cache-Control'));
    $this->assertSame(
      $active_option->uuid(),
      $detail['data']['options'][0]['id'],
    );
    $this->assertArrayNotHasKey('question_id', $detail['data']['options'][0]);

    $this->request(
      'GET',
      $this->collectionUrl(['page[limit]' => 51]),
    );
    $this->assertProblem(422, 'validation-failed');

    $this->request('GET', Url::fromRoute(
      'nttdata_voting_api.question_detail',
      ['uuid' => 'not-a-uuid'],
    ));
    $this->assertProblem(Response::HTTP_NOT_FOUND, 'not-found');

    $this->assertFalse(
      $this->container->get('module_handler')->moduleExists('jsonapi'),
    );
    $this->assertRequestWasMeasuredAndLogged($request_id);
  }

  /**
   * Tests route permissions independently from authentication.
   */
  public function testApiPermissionsAreEnforced(): void {
    $account = $this->createOauthUser([self::ACCESS_PERMISSION]);
    $question = $this->createQuestion((int) $account->id(), 'permissions');
    $option = $this->createOption($question, 'Only option');
    $this->accessToken = $this->authorize($account, [self::READ_SCOPE]);

    $this->request(
      'POST',
      $this->votesUrl($question),
      ['option_uuid' => $option->uuid()],
      'permission-key-001',
    );
    $this->assertProblem(Response::HTTP_FORBIDDEN, 'access-denied');

    $this->request('GET', $this->resultsUrl($question));
    $this->assertProblem(Response::HTTP_FORBIDDEN, 'access-denied');
  }

  /**
   * Tests strict JSON decoding, DTO validation, and option tampering.
   */
  public function testVoteRequestValidation(): void {
    $account = $this->createOauthUser([self::VOTE_PERMISSION]);
    $question = $this->createQuestion((int) $account->id(), 'validation');
    $this->createOption($question, 'Valid option');
    $other_question = $this->createQuestion((int) $account->id(), 'other');
    $other_option = $this->createOption($other_question, 'Injected option');
    $this->accessToken = $this->authorize($account, [self::VOTE_SCOPE]);

    $this->requestRaw(
      'POST',
      $this->votesUrl($question),
      '{invalid',
      'application/json',
      'malformed-key-001',
    );
    $this->assertProblem(Response::HTTP_BAD_REQUEST, 'bad-request');

    $this->requestRaw(
      'POST',
      $this->votesUrl($question),
      '{}',
      'application/json',
      'empty-object-001',
    );
    $problem = $this->assertProblem(422, 'validation-failed');
    $this->assertArrayHasKey('optionUuid', $problem['errors']);

    $this->requestRaw(
      'POST',
      $this->votesUrl($question),
      sprintf('{"padding":"%s"}', str_repeat('a', 1024)),
      'application/json',
      'oversized-body-001',
    );
    $this->assertProblem(
      Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
      'payload-too-large',
    );

    $this->requestRaw(
      'POST',
      $this->votesUrl($question),
      'option_uuid=value',
      'application/x-www-form-urlencoded',
      'media-key-00001',
    );
    $this->assertProblem(
      Response::HTTP_UNSUPPORTED_MEDIA_TYPE,
      'unsupported-media-type',
    );

    $this->request(
      'POST',
      $this->votesUrl($question),
      ['option_uuid' => 'invalid'],
    );
    $problem = $this->assertProblem(422, 'validation-failed');
    $this->assertArrayHasKey('optionUuid', $problem['errors']);
    $this->assertArrayHasKey('idempotencyKey', $problem['errors']);

    $this->request(
      'POST',
      $this->votesUrl($question),
      [
        'option_uuid' => $other_option->uuid(),
        'question_id' => 999,
      ],
      'unknown-field-001',
    );
    $problem = $this->assertProblem(422, 'validation-failed');
    $this->assertArrayHasKey('request', $problem['errors']);

    $this->request(
      'POST',
      $this->votesUrl($question),
      ['option_uuid' => $other_option->uuid()],
      'tampered-key-001',
    );
    $this->assertProblem(422, 'invalid-option');
  }

  /**
   * Tests creation, idempotent replay, conflicts, and visible results.
   */
  public function testVoteIdempotencyAndResults(): void {
    $account = $this->createOauthUser([
      self::ACCESS_PERMISSION,
      self::VOTE_PERMISSION,
      self::RESULTS_PERMISSION,
    ]);
    $question = $this->createQuestion((int) $account->id(), 'idempotency');
    $first_option = $this->createOption($question, 'Blue', -10);
    $second_option = $this->createOption($question, 'Green', 10);
    $this->accessToken = $this->authorize($account, [
      self::READ_SCOPE,
      self::VOTE_SCOPE,
      self::RESULTS_SCOPE,
    ]);

    $detail = $this->request('GET', $this->questionUrl($question));
    $this->assertFalse($detail['data']['has_voted']);
    $this->assertTrue($detail['data']['can_vote']);

    $this->request('GET', $this->resultsUrl($question));
    $this->assertProblem(Response::HTTP_FORBIDDEN, 'access-denied');

    $created = $this->request(
      'POST',
      $this->votesUrl($question),
      ['option_uuid' => $first_option->uuid()],
      'idempotency-key-001',
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_CREATED);
    $this->assertJsonContentType();
    $this->assertSame('false', $this->responseHeader('Idempotency-Replayed'));
    $this->assertSame($question->uuid(), $created['data']['question_id']);
    $this->assertSame($first_option->uuid(), $created['data']['option_id']);
    $this->assertArrayNotHasKey('voter_id', $created['data']);

    $detail = $this->request('GET', $this->questionUrl($question));
    $this->assertTrue($detail['data']['has_voted']);
    $this->assertFalse($detail['data']['can_vote']);

    $replayed = $this->request(
      'POST',
      $this->votesUrl($question),
      ['option_uuid' => $first_option->uuid()],
      'idempotency-key-001',
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $this->assertSame('true', $this->responseHeader('Idempotency-Replayed'));
    $this->assertSame($created['data']['id'], $replayed['data']['id']);

    $this->request(
      'POST',
      $this->votesUrl($question),
      ['option_uuid' => $second_option->uuid()],
      'idempotency-key-001',
    );
    $this->assertProblem(Response::HTTP_CONFLICT, 'idempotency-conflict');

    $this->request(
      'POST',
      $this->votesUrl($question),
      ['option_uuid' => $first_option->uuid()],
      'new-request-key-001',
    );
    $this->assertProblem(Response::HTTP_CONFLICT, 'duplicate-vote');

    $results = $this->request('GET', $this->resultsUrl($question));
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $this->assertSame(1, $results['data']['total_votes']);
    $this->assertSame(1, $results['data']['options'][0]['votes']);
    $this->assertSame(
      100.0,
      (float) $results['data']['options'][0]['percentage'],
    );
    $this->assertSame(0, $results['data']['options'][1]['votes']);
    $this->assertSame('no-store, private', $this->responseHeader('Cache-Control'));
  }

  /**
   * Tests same-user and multi-user requests over concurrent HTTP connections.
   */
  public function testConcurrentVoteRequestsPreserveIntegrity(): void {
    $account = $this->createOauthUser([self::VOTE_PERMISSION]);
    $question = $this->createQuestion((int) $account->id(), 'concurrent-replay');
    $option = $this->createOption($question, 'Concurrent option');
    $token = $this->authorize($account, [self::VOTE_SCOPE]);
    $this->container->get('database')
      ->truncate(ApiMetricsStorageSchema::TABLE)
      ->execute();
    $same_user_requests = [
      $this->concurrentRequest($token, $option, 'concurrent-key-001'),
      $this->concurrentRequest($token, $option, 'concurrent-key-001'),
    ];

    $same_user_responses = $this->sendConcurrentVotes(
      $question,
      $same_user_requests,
    );
    $statuses = array_map(
      static fn (ResponseInterface $response): int => $response->getStatusCode(),
      $same_user_responses,
    );
    sort($statuses);
    $this->assertSame([
      Response::HTTP_OK,
      Response::HTTP_CREATED,
    ], $statuses);
    $this->assertSame(
      ['false', 'true'],
      $this->sortedResponseHeaders($same_user_responses, 'Idempotency-Replayed'),
    );
    $vote_ids = array_map(
      fn (ResponseInterface $response): string => $this->responseVoteId($response),
      $same_user_responses,
    );
    $this->assertSame($vote_ids[0], $vote_ids[1]);
    $this->assertSame(1, $this->voteCount($question));
    $this->assertRequestIdsWereEchoed($same_user_requests, $same_user_responses);

    $multi_question = $this->createQuestion((int) $account->id(), 'concurrent-users');
    $multi_option = $this->createOption($multi_question, 'Shared option');
    $multi_user_requests = [];
    for ($index = 1; $index <= self::CONCURRENT_VOTER_COUNT; $index++) {
      $voter = $this->createOauthUser([self::VOTE_PERMISSION]);
      $multi_user_requests[] = $this->concurrentRequest(
        $this->authorize($voter, [self::VOTE_SCOPE]),
        $multi_option,
        sprintf('concurrent-user-%03d', $index),
      );
    }

    $multi_user_responses = $this->sendConcurrentVotes(
      $multi_question,
      $multi_user_requests,
    );
    foreach ($multi_user_responses as $response) {
      $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());
    }
    $this->assertSame(
      self::CONCURRENT_VOTER_COUNT,
      $this->voteCount($multi_question),
    );
    $this->assertRequestIdsWereEchoed($multi_user_requests, $multi_user_responses);

    $metrics = $this->container
      ->get(ApiMetricsCollectorInterface::class)
      ->snapshot();
    $this->assertSame(self::CONCURRENT_VOTER_COUNT + 2, $metrics->totalRequests);
    $this->assertSame(
      self::CONCURRENT_VOTER_COUNT + 2,
      $metrics->routeCounts['nttdata_voting_api.vote_create'],
    );
    $this->assertSame(1, $metrics->statusCounts[Response::HTTP_OK]);
    $this->assertSame(
      self::CONCURRENT_VOTER_COUNT + 1,
      $metrics->statusCounts[Response::HTTP_CREATED],
    );
  }

  /**
   * Tests hidden results and the global voting shutdown.
   */
  public function testResultsAndAvailabilityPolicies(): void {
    $account = $this->createOauthUser([
      self::ACCESS_PERMISSION,
      self::VOTE_PERMISSION,
      self::RESULTS_PERMISSION,
    ]);
    $hidden = $this->createQuestion(
      (int) $account->id(),
      'hidden',
      FALSE,
    );
    $hidden_option = $this->createOption($hidden, 'Private option');
    $disabled = $this->createQuestion((int) $account->id(), 'disabled');
    $disabled_option = $this->createOption($disabled, 'Disabled option');
    $this->accessToken = $this->authorize($account, [
      self::READ_SCOPE,
      self::VOTE_SCOPE,
      self::RESULTS_SCOPE,
    ]);

    $this->request(
      'POST',
      $this->votesUrl($hidden),
      ['option_uuid' => $hidden_option->uuid()],
      'hidden-vote-key-001',
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_CREATED);
    $hidden_detail = $this->request('GET', $this->questionUrl($hidden));
    $this->assertTrue($hidden_detail['data']['has_voted']);
    $this->assertFalse($hidden_detail['data']['can_vote']);
    $this->request('GET', $this->resultsUrl($hidden));
    $this->assertProblem(Response::HTTP_FORBIDDEN, 'access-denied');

    $this->container->get('config.factory')
      ->getEditable('nttdata_voting.settings')
      ->set('enabled', FALSE)
      ->save();
    $collection = $this->request('GET', $this->collectionUrl());
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $this->assertFalse($collection['data'][0]['accepting_votes']);
    $detail = $this->request('GET', $this->questionUrl($disabled));
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $this->assertFalse($detail['data']['accepting_votes']);
    $this->assertFalse($detail['data']['has_voted']);
    $this->assertFalse($detail['data']['can_vote']);
    $this->request(
      'POST',
      $this->votesUrl($disabled),
      ['option_uuid' => $disabled_option->uuid()],
      'disabled-key-001',
    );
    $this->assertProblem(Response::HTTP_CONFLICT, 'voting-unavailable');
  }

  /**
   * Tests restrictive CORS and browser security response headers.
   */
  public function testCorsAndSecurityHeaders(): void {
    $allowed_origin = 'https://frontend.nttdata-voting.lndo.site';
    $this->sendRaw(
      'OPTIONS',
      $this->collectionUrl(),
      server: [
        'HTTP_ORIGIN' => $allowed_origin,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'Authorization',
      ],
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_NO_CONTENT);
    $this->assertSame(
      $allowed_origin,
      $this->responseHeader('Access-Control-Allow-Origin'),
    );
    $this->assertSame(
      'Accept, Authorization, Content-Type, Idempotency-Key, X-Request-ID',
      $this->responseHeader('Access-Control-Allow-Headers'),
    );
    $this->assertSame(
      'Idempotency-Replayed, Location, Retry-After, X-Request-ID',
      $this->responseHeader('Access-Control-Expose-Headers'),
    );
    $this->assertSame('600', $this->responseHeader('Access-Control-Max-Age'));
    $this->assertSecurityHeaders();

    $this->sendRaw(
      'OPTIONS',
      $this->collectionUrl(),
      server: [
        'HTTP_ORIGIN' => 'https://untrusted.example',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
      ],
    );
    $this->assertProblem(Response::HTTP_FORBIDDEN, 'access-denied');
    $this->assertNull(
      $this->browserResponse()->getHeader('Access-Control-Allow-Origin'),
    );
  }

  /**
   * Tests the per-user read limit and Retry-After response contract.
   */
  public function testAuthenticatedRateLimit(): void {
    $account = $this->createOauthUser([self::ACCESS_PERMISSION]);
    $this->accessToken = $this->authorize($account, [self::READ_SCOPE]);
    $this->config('nttdata_voting_api.settings')
      ->set('rate_limit.read.threshold', 1)
      ->set('rate_limit.read.window', 60)
      ->save();

    $this->request('GET', $this->collectionUrl());
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $metrics_before_rejection = $this->container
      ->get(ApiMetricsCollectorInterface::class)
      ->snapshot()
      ->totalRequests;
    $logs_before_rejection = $this->apiLogCount();

    $this->request('GET', $this->collectionUrl());
    $this->assertProblem(
      Response::HTTP_TOO_MANY_REQUESTS,
      'rate-limit-exceeded',
    );
    $this->assertSame('60', $this->responseHeader('Retry-After'));
    $this->assertNotSame('', $this->responseHeader('X-Request-ID'));
    $this->assertSame(
      $metrics_before_rejection,
      $this->container
        ->get(ApiMetricsCollectorInterface::class)
        ->snapshot()
        ->totalRequests,
    );
    $this->assertSame($logs_before_rejection, $this->apiLogCount());
  }

  /**
   * Tests anonymous IP isolation, privacy, OPTIONS, and throttled writes.
   */
  public function testAnonymousRateLimit(): void {
    $first_ip = '198.51.100.10';
    $second_ip = '198.51.100.11';
    $this->writeSettings([
      'settings' => [
        'reverse_proxy' => (object) [
          'value' => TRUE,
          'required' => TRUE,
        ],
        'reverse_proxy_addresses' => (object) [
          'value' => ['REMOTE_ADDR'],
          'required' => TRUE,
        ],
        'reverse_proxy_trusted_headers' => (object) [
          'value' => Request::HEADER_X_FORWARDED_FOR,
          'required' => TRUE,
        ],
      ],
    ]);
    $this->config('nttdata_voting_api.settings')
      ->set('rate_limit.read.threshold', 1)
      ->set('rate_limit.read.window', 60)
      ->save();

    $this->sendRaw(
      'GET',
      $this->collectionUrl(),
      server: ['HTTP_X_FORWARDED_FOR' => $first_ip],
    );
    $this->assertProblem(
      Response::HTTP_UNAUTHORIZED,
      'authentication-required',
    );

    $metrics_before_rejection = $this->container
      ->get(ApiMetricsCollectorInterface::class)
      ->snapshot()
      ->totalRequests;
    $logs_before_rejection = $this->apiLogCount();
    $this->sendRaw(
      'GET',
      $this->collectionUrl(),
      server: ['HTTP_X_FORWARDED_FOR' => $first_ip],
    );
    $this->assertProblem(
      Response::HTTP_TOO_MANY_REQUESTS,
      'rate-limit-exceeded',
    );
    $this->assertNotSame('', $this->responseHeader('X-Request-ID'));
    $this->assertSame(
      $metrics_before_rejection,
      $this->container
        ->get(ApiMetricsCollectorInterface::class)
        ->snapshot()
        ->totalRequests,
    );
    $this->assertSame($logs_before_rejection, $this->apiLogCount());

    $this->sendRaw(
      'GET',
      $this->collectionUrl(),
      server: ['HTTP_X_FORWARDED_FOR' => $second_ip],
    );
    $this->assertProblem(
      Response::HTTP_UNAUTHORIZED,
      'authentication-required',
    );

    $this->sendRaw(
      'OPTIONS',
      $this->collectionUrl(),
      server: [
        'HTTP_X_FORWARDED_FOR' => $first_ip,
        'HTTP_ORIGIN' => 'https://frontend.nttdata-voting.lndo.site',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
      ],
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_NO_CONTENT);

    $statement = $this->container->get('database')
      ->select('flood', 'flood')
      ->fields('flood', ['identifier'])
      ->condition('event', 'nttdata_voting_api.read')
      ->execute();
    if ($statement === NULL) {
      throw new \RuntimeException('Unable to inspect API flood identifiers.');
    }

    $identifiers = $statement->fetchCol();
    sort($identifiers);
    $expected = [
      'anonymous:' . hash(
        'sha256',
        $first_ip . "\0nttdata_voting_api.question_collection",
      ),
      'anonymous:' . hash(
        'sha256',
        $second_ip . "\0nttdata_voting_api.question_collection",
      ),
    ];
    sort($expected);
    $this->assertSame($expected, $identifiers);
    $this->assertStringNotContainsString(
      $first_ip,
      implode('|', $identifiers),
    );
    $this->assertStringNotContainsString(
      $second_ip,
      implode('|', $identifiers),
    );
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

    $private_path = 'private://oauth-private.key';
    $public_path = 'private://oauth-public.key';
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
   * Creates a user allowed to complete Authorization Code grants.
   *
   * @param list<string> $permissions
   *   Resource permissions for the test account.
   */
  private function createOauthUser(array $permissions): UserInterface {
    $permissions[] = 'grant simple_oauth codes';
    return $this->drupalCreateUser(
      array_values(array_unique($permissions)),
    );
  }

  /**
   * Obtains a bearer token through Authorization Code with PKCE S256.
   *
   * @param \Drupal\user\UserInterface $account
   *   Account authorizing the OAuth client.
   * @param list<string> $scopes
   *   Least-privilege scopes requested by the test.
   */
  private function authorize(UserInterface $account, array $scopes): string {
    $this->ensureLoggedIn($account);
    $verifier = $this->base64UrlEncode(random_bytes(64));
    $challenge = $this->base64UrlEncode(
      hash('sha256', $verifier, TRUE),
    );
    $state = $this->base64UrlEncode(random_bytes(24));
    $config = $this->config('nttdata_voting_api.settings');
    $redirect_uri = (string) $config->get('oauth.redirect_uris.0');
    $scope = implode(' ', $scopes);

    $this->drupalGet(Url::fromRoute('oauth2_token.authorize'), [
      'query' => [
        'response_type' => 'code',
        'client_id' => (string) $config->get('oauth.client_id'),
        'redirect_uri' => $redirect_uri,
        'scope' => $scope,
        'state' => $state,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
      ],
    ]);
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $this->assertSession()->buttonExists('Allow');

    $client = $this->browserClient();
    $client->followRedirects(FALSE);
    try {
      $this->submitForm([], 'Allow');
      $this->assertSession()->statusCodeEquals(Response::HTTP_FOUND);
      $location = $this->responseHeader('Location');
    }
    finally {
      $client->followRedirects(TRUE);
    }

    $query = $this->parseRedirectQuery($location);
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
        'scope' => $scope,
        'code' => $code,
        'code_verifier' => $verifier,
      ]),
    );
    $this->assertSession()->statusCodeEquals(Response::HTTP_OK);
    $token_response = json_decode(
      $this->browserResponse()->getContent(),
      TRUE,
      512,
      JSON_THROW_ON_ERROR,
    );
    if (!is_array($token_response)) {
      throw new \RuntimeException('The token response is invalid.');
    }

    $this->assertSame('Bearer', $token_response['token_type'] ?? NULL);
    $this->assertArrayHasKey('refresh_token', $token_response);
    $access_token = $token_response['access_token'] ?? NULL;
    if (!is_string($access_token) || $access_token === '') {
      throw new \RuntimeException('The token response has no access token.');
    }

    return $access_token;
  }

  /**
   * Logs in once for one test account's authorization grants.
   */
  private function ensureLoggedIn(UserInterface $account): void {
    $account_id = (int) $account->id();
    if ($this->loggedInUserId === $account_id) {
      return;
    }

    if ($this->loggedInUserId !== NULL) {
      $this->drupalLogout();
    }

    $this->drupalLogin($account);
    $this->loggedInUserId = $account_id;
  }

  /**
   * Parses query parameters from the trusted OAuth redirect response.
   *
   * @return array<string, string>
   *   Scalar redirect query parameters.
   */
  private function parseRedirectQuery(string $location): array {
    $query_string = parse_url($location, PHP_URL_QUERY);
    if (!is_string($query_string)) {
      return [];
    }

    parse_str($query_string, $values);
    $query = [];
    foreach ($values as $key => $value) {
      if (!is_string($key) || !is_string($value)) {
        continue;
      }

      $query[$key] = $value;
    }

    return $query;
  }

  /**
   * Encodes an OAuth PKCE value using unpadded base64url.
   */
  private function base64UrlEncode(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
  }

  /**
   * Asserts defense-in-depth API headers.
   */
  private function assertSecurityHeaders(): void {
    $this->assertSame(
      "default-src 'none'; frame-ancestors 'none'",
      $this->responseHeader('Content-Security-Policy'),
    );
    $this->assertSame(
      'no-referrer',
      $this->responseHeader('Referrer-Policy'),
    );
    $this->assertSame(
      'nosniff',
      $this->responseHeader('X-Content-Type-Options'),
    );
    $this->assertSame('DENY', $this->responseHeader('X-Frame-Options'));
    $this->assertNull($this->browserResponse()->getHeader('X-Generator'));
  }

  /**
   * Creates and persists a question.
   */
  private function createQuestion(
    int $owner_id,
    string $code,
    bool $show_results = TRUE,
    bool $active = TRUE,
  ): QuestionInterface {
    $question = Question::create([
      'code' => $code,
      'question' => sprintf('Question %s?', $code),
      'show_results' => $show_results,
      'active' => $active,
      'uid' => $owner_id,
    ]);
    $question->save();

    return $question;
  }

  /**
   * Creates and persists an option.
   */
  private function createOption(
    QuestionInterface $question,
    string $title,
    int $weight = 0,
    bool $active = TRUE,
  ): QuestionOptionInterface {
    $option = QuestionOption::create([
      'question_id' => $question->id(),
      'title' => $title,
      'weight' => $weight,
      'active' => $active,
    ]);
    $option->save();

    return $option;
  }

  /**
   * Builds one immutable concurrent request description.
   *
   * @return array{
   *   token: string,
   *   option_uuid: string,
   *   idempotency_key: string,
   *   request_id: string
   *   }
   *   Concurrent request values.
   */
  private function concurrentRequest(
    string $token,
    QuestionOptionInterface $option,
    string $idempotency_key,
  ): array {
    $option_uuid = $option->uuid();
    $this->assertIsString($option_uuid);

    return [
      'token' => $token,
      'option_uuid' => $option_uuid,
      'idempotency_key' => $idempotency_key,
      'request_id' => $this->container->get('uuid')->generate(),
    ];
  }

  /**
   * Sends vote requests over concurrently executing HTTP connections.
   *
   * @param \Drupal\nttdata_voting\Entity\QuestionInterface $question
   *   Target question.
   * @param array<int, array<string, string>> $requests
   *   Concurrent request descriptions.
   *
   * @phpstan-param list<array{token: string, option_uuid: string,
   *   idempotency_key: string, request_id: string}> $requests
   *
   * @return list<\Psr\Http\Message\ResponseInterface>
   *   Completed HTTP responses in request order.
   */
  private function sendConcurrentVotes(
    QuestionInterface $question,
    array $requests,
  ): array {
    $this->prepareRequest();
    $test_cookie = $this->getSession()->getCookie('SIMPLETEST_USER_AGENT');
    if (!is_string($test_cookie) || $test_cookie === '') {
      throw new \RuntimeException('The functional test cookie is unavailable.');
    }

    $url = $this->getAbsoluteUrl($this->votesUrl($question)->toString());
    $client = $this->concurrentHttpClient();
    $promises = [];
    foreach ($requests as $request) {
      $promises[] = $client->requestAsync('POST', $url, [
        'http_errors' => FALSE,
        'headers' => [
          'Accept' => 'application/json',
          'Authorization' => sprintf('Bearer %s', $request['token']),
          'Content-Type' => 'application/json',
          'Cookie' => sprintf('SIMPLETEST_USER_AGENT=%s', $test_cookie),
          'Idempotency-Key' => $request['idempotency_key'],
          'X-Request-ID' => $request['request_id'],
        ],
        'json' => ['option_uuid' => $request['option_uuid']],
      ]);
    }

    $responses = Utils::unwrap($promises);
    foreach ($responses as $response) {
      $this->assertInstanceOf(ResponseInterface::class, $response);
    }

    /** @var list<\Psr\Http\Message\ResponseInterface> $responses */
    return $responses;
  }

  /**
   * Gets the HTTP client configured by BrowserTestBase.
   */
  private function concurrentHttpClient(): ClientInterface {
    $browser = $this->browserClient();
    $this->assertInstanceOf(DrupalTestBrowser::class, $browser);

    return $browser->getClient();
  }

  /**
   * Gets and sorts one header across parallel responses.
   *
   * @param list<\Psr\Http\Message\ResponseInterface> $responses
   *   Concurrent responses.
   * @param string $name
   *   Response header name.
   *
   * @return list<string>
   *   Sorted header values.
   */
  private function sortedResponseHeaders(array $responses, string $name): array {
    $values = array_map(
      static fn (ResponseInterface $response): string => $response->getHeaderLine($name),
      $responses,
    );
    sort($values);

    return $values;
  }

  /**
   * Extracts a public vote ID from a concurrent response.
   */
  private function responseVoteId(ResponseInterface $response): string {
    $document = json_decode(
      (string) $response->getBody(),
      TRUE,
      512,
      JSON_THROW_ON_ERROR,
    );
    if (!is_array($document)) {
      throw new \RuntimeException('The concurrent vote response is invalid.');
    }

    $vote_id = $document['data']['id'] ?? NULL;
    if (!is_string($vote_id) || $vote_id === '') {
      throw new \RuntimeException('The concurrent response has no vote ID.');
    }

    return $vote_id;
  }

  /**
   * Counts persisted votes for one question through the aggregate query.
   */
  private function voteCount(QuestionInterface $question): int {
    $counts = $this->container
      ->get(VoteRepositoryInterface::class)
      ->countByQuestion((int) $question->id());

    return array_sum($counts);
  }

  /**
   * Asserts the server preserved every safe client request identifier.
   *
   * @param array<int, array<string, string>> $requests
   *   Concurrent request descriptions.
   * @param list<\Psr\Http\Message\ResponseInterface> $responses
   *   Concurrent responses.
   *
   * @phpstan-param list<array{token: string, option_uuid: string,
   *   idempotency_key: string, request_id: string}> $requests
   */
  private function assertRequestIdsWereEchoed(array $requests, array $responses): void {
    foreach ($requests as $index => $request) {
      $this->assertSame(
        $request['request_id'],
        $responses[$index]->getHeaderLine('X-Request-ID'),
      );
    }
  }

  /**
   * Asserts request correlation reached metrics and structured logs.
   */
  private function assertRequestWasMeasuredAndLogged(string $request_id): void {
    $metrics = $this->container
      ->get(ApiMetricsCollectorInterface::class)
      ->snapshot();
    $this->assertGreaterThanOrEqual(1, $metrics->totalRequests);
    $this->assertArrayHasKey(
      'nttdata_voting_api.question_collection',
      $metrics->routeCounts,
    );

    $statement = $this->container->get('database')
      ->select('watchdog', 'watchdog')
      ->fields('watchdog', ['wid', 'variables'])
      ->condition('type', 'nttdata_voting_api')
      ->execute();
    if ($statement === NULL) {
      throw new \RuntimeException('Unable to inspect API logs.');
    }

    $logged = array_filter(
      $statement->fetchAllKeyed(),
      static fn (mixed $variables): bool => str_contains(
        (string) $variables,
        $request_id,
      ),
    );
    $this->assertNotEmpty($logged);
  }

  /**
   * Counts structured API log records without creating another API request.
   */
  private function apiLogCount(): int {
    return (int) $this->container->get('database')
      ->select('watchdog', 'watchdog')
      ->condition('type', 'nttdata_voting_api')
      ->countQuery()
      ->execute()
      ?->fetchField();
  }

  /**
   * Sends a request with an optional JSON object body.
   *
   * @param string $method
   *   HTTP method.
   * @param \Drupal\Core\Url $url
   *   Target API URL.
   * @param array<string, mixed>|null $payload
   *   Optional JSON request object.
   * @param string|null $idempotency_key
   *   Optional idempotency header value.
   *
   * @return array<string, mixed>
   *   Decoded response document.
   */
  private function request(
    string $method,
    Url $url,
    ?array $payload = NULL,
    ?string $idempotency_key = NULL,
  ): array {
    $body = $payload === NULL ? '' : json_encode(
      $payload,
      JSON_THROW_ON_ERROR,
    );

    return $this->requestRaw(
      $method,
      $url,
      $body,
      $payload === NULL ? NULL : 'application/json',
      $idempotency_key,
    );
  }

  /**
   * Sends a raw BrowserKit request and decodes its JSON response.
   *
   * @param string $method
   *   HTTP method.
   * @param \Drupal\Core\Url $url
   *   Target API URL.
   * @param string $body
   *   Raw request content.
   * @param string|null $content_type
   *   Optional request media type.
   * @param string|null $idempotency_key
   *   Optional idempotency header value.
   * @param array<string, string> $server
   *   Additional BrowserKit server and request header values.
   *
   * @return array<string, mixed>
   *   Decoded response document.
   */
  private function requestRaw(
    string $method,
    Url $url,
    string $body,
    ?string $content_type = NULL,
    ?string $idempotency_key = NULL,
    array $server = [],
  ): array {
    $this->sendRaw(
      $method,
      $url,
      $body,
      $content_type,
      $idempotency_key,
      $server,
    );
    $content = $this->browserResponse()->getContent();
    $decoded = json_decode($content, TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertIsArray($decoded);

    return $decoded;
  }

  /**
   * Sends a raw BrowserKit request without assuming a JSON response.
   *
   * @param string $method
   *   HTTP method.
   * @param \Drupal\Core\Url $url
   *   Target API URL.
   * @param string $body
   *   Raw request content.
   * @param string|null $content_type
   *   Optional request media type.
   * @param string|null $idempotency_key
   *   Optional idempotency header value.
   * @param array<string, string> $server
   *   Additional BrowserKit server and request header values.
   */
  private function sendRaw(
    string $method,
    Url $url,
    string $body = '',
    ?string $content_type = NULL,
    ?string $idempotency_key = NULL,
    array $server = [],
  ): void {
    $server['HTTP_ACCEPT'] = 'application/json';
    if ($content_type !== NULL) {
      $server['CONTENT_TYPE'] = $content_type;
    }
    if ($idempotency_key !== NULL) {
      $server['HTTP_IDEMPOTENCY_KEY'] = $idempotency_key;
    }
    if ($this->accessToken !== NULL) {
      $server['HTTP_AUTHORIZATION'] = sprintf(
        'Bearer %s',
        $this->accessToken,
      );
    }

    $client = $this->browserClient();
    $client->request($method, $url->toString(), [], [], $server, $body);
  }

  /**
   * Asserts the common problem response contract.
   *
   * @return array<string, mixed>
   *   Decoded problem response.
   */
  private function assertProblem(int $status, string $type): array {
    $this->assertSession()->statusCodeEquals($status);
    $this->assertSame(
      'application/problem+json',
      $this->responseHeader('Content-Type'),
    );
    $content = $this->browserResponse()->getContent();
    $problem = json_decode($content, TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertIsArray($problem);
    $this->assertSame($status, $problem['status']);
    $this->assertSame(
      sprintf('urn:nttdata:voting:problem:%s', $type),
      $problem['type'],
    );

    return $problem;
  }

  /**
   * Asserts the JSON success response content type.
   */
  private function assertJsonContentType(): void {
    $this->assertSame('application/json', $this->responseHeader('Content-Type'));
  }

  /**
   * Gets a response header without silently accepting absence.
   */
  private function responseHeader(string $name): string {
    $value = $this->browserResponse()->getHeader($name);
    $this->assertIsString($value);

    return $value;
  }

  /**
   * Gets the BrowserKit client shared by Drupal login and API requests.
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
   * Builds the collection URL with optional query parameters.
   *
   * @param array<string, int> $query
   *   Query string values.
   */
  private function collectionUrl(array $query = []): Url {
    return Url::fromRoute(
      'nttdata_voting_api.question_collection',
      options: ['query' => $query],
    );
  }

  /**
   * Builds a question detail URL.
   */
  private function questionUrl(QuestionInterface $question): Url {
    return $this->questionRouteUrl(
      'nttdata_voting_api.question_detail',
      $question,
    );
  }

  /**
   * Builds a vote creation URL.
   */
  private function votesUrl(QuestionInterface $question): Url {
    return $this->questionRouteUrl(
      'nttdata_voting_api.vote_create',
      $question,
    );
  }

  /**
   * Builds a result URL.
   */
  private function resultsUrl(QuestionInterface $question): Url {
    return $this->questionRouteUrl(
      'nttdata_voting_api.question_results',
      $question,
    );
  }

  /**
   * Builds an API URL for a persisted question UUID.
   */
  private function questionRouteUrl(
    string $route,
    QuestionInterface $question,
  ): Url {
    $uuid = $question->uuid();
    $this->assertIsString($uuid);

    return Url::fromRoute($route, ['uuid' => $uuid]);
  }

}
