<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\Http;

use Drupal\nttdata_voting_api\Exception\PayloadTooLargeException;
use Drupal\nttdata_voting_api\Http\RequestJsonDecoder;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/**
 * Tests strict transport JSON decoding.
 */
#[Group('nttdata_voting_api')]
final class RequestJsonDecoderTest extends UnitTestCase {

  /**
   * Tests successful decoding of a JSON object.
   */
  public function testDecodesJsonObject(): void {
    $request = $this->request(
      '{"option_uuid":"value","metadata":{"source":"test"}}',
    );

    $this->assertSame(
      [
        'option_uuid' => 'value',
        'metadata' => ['source' => 'test'],
      ],
      (new RequestJsonDecoder())->decode($request),
    );
  }

  /**
   * Tests that an empty object remains an object-shaped empty payload.
   */
  public function testDecodesEmptyJsonObject(): void {
    $this->assertSame(
      [],
      (new RequestJsonDecoder())->decode($this->request('{}')),
    );
  }

  /**
   * Tests that a valid body exactly at the byte limit is accepted.
   */
  public function testAcceptsBodyAtExactLimit(): void {
    $body = sprintf(
      '{"value":"%s"}',
      str_repeat('a', RequestJsonDecoder::MAX_BODY_BYTES - 12),
    );
    $this->assertSame(RequestJsonDecoder::MAX_BODY_BYTES, strlen($body));

    $decoded = (new RequestJsonDecoder())->decode($this->request($body));
    $this->assertSame(
      RequestJsonDecoder::MAX_BODY_BYTES - 12,
      strlen($decoded['value']),
    );
  }

  /**
   * Tests fast rejection from an oversized declared request length.
   */
  public function testRejectsOversizedDeclaredContentLength(): void {
    $request = $this->request(
      '{}',
      content_length: (string) (RequestJsonDecoder::MAX_BODY_BYTES + 1),
    );

    $this->expectException(PayloadTooLargeException::class);
    (new RequestJsonDecoder())->decode($request);
  }

  /**
   * Tests bounded stream reading when Content-Length is absent or forged.
   */
  public function testRejectsOversizedActualBodyWithForgedLength(): void {
    $body = str_repeat(' ', RequestJsonDecoder::MAX_BODY_BYTES + 1);
    $request = $this->request($body, content_length: '2');

    $this->expectException(PayloadTooLargeException::class);
    (new RequestJsonDecoder())->decode($request);
  }

  /**
   * Tests malformed JSON handling.
   */
  public function testRejectsMalformedJson(): void {
    $this->expectException(BadRequestHttpException::class);
    (new RequestJsonDecoder())->decode($this->request('{invalid'));
  }

  /**
   * Tests that a top-level JSON array is not accepted as a request DTO.
   */
  public function testRejectsJsonArray(): void {
    $this->expectException(BadRequestHttpException::class);
    (new RequestJsonDecoder())->decode($this->request('[]'));
  }

  /**
   * Tests explicit media type enforcement.
   */
  public function testRejectsUnsupportedMediaType(): void {
    $request = $this->request('{}', 'text/plain');

    $this->expectException(UnsupportedMediaTypeHttpException::class);
    (new RequestJsonDecoder())->decode($request);
  }

  /**
   * Creates a request with the selected body and media type.
   */
  private function request(
    string $body,
    string $content_type = 'application/json',
    ?string $content_length = NULL,
  ): Request {
    $server = ['CONTENT_TYPE' => $content_type];
    if ($content_length !== NULL) {
      $server['CONTENT_LENGTH'] = $content_length;
    }

    return Request::create(
      '/api/v1/questions/example/votes',
      'POST',
      server: $server,
      content: $body,
    );
  }

}
