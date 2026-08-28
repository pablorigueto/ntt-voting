<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Http;

use Drupal\nttdata_voting_api\Exception\PayloadTooLargeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/**
 * Decodes JSON bodies without relying on JSON:API or REST resources.
 */
final readonly class RequestJsonDecoder implements RequestJsonDecoderInterface {

  /**
   * Maximum accepted JSON request size, including insignificant whitespace.
   */
  public const MAX_BODY_BYTES = 1024;

  /**
   * {@inheritdoc}
   */
  public function decode(Request $request): array {
    if ($request->getContentTypeFormat() !== 'json') {
      throw new UnsupportedMediaTypeHttpException(
        'Content-Type must be application/json.',
      );
    }

    $this->guardDeclaredLength($request);
    $content = trim($this->readBoundedContent($request));
    if ($content === '') {
      throw new BadRequestHttpException('A JSON request body is required.');
    }

    try {
      $decoded = json_decode($content, FALSE, 512, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException $exception) {
      throw new BadRequestHttpException(
        'The JSON request body is malformed.',
        $exception,
      );
    }

    if (!$decoded instanceof \stdClass) {
      throw new BadRequestHttpException('The JSON body must be an object.');
    }

    return $this->normalizeObject($decoded);
  }

  /**
   * Rejects an explicitly oversized Content-Length before reading the stream.
   */
  private function guardDeclaredLength(Request $request): void {
    $content_length = $request->headers->get('Content-Length');
    if (
      is_string($content_length)
      && ctype_digit($content_length)
      && (int) $content_length > self::MAX_BODY_BYTES
    ) {
      throw new PayloadTooLargeException();
    }
  }

  /**
   * Reads at most one byte beyond the limit to catch absent or forged headers.
   */
  private function readBoundedContent(Request $request): string {
    $stream = $request->getContent(TRUE);
    $content = stream_get_contents($stream, self::MAX_BODY_BYTES + 1);
    if ($content === FALSE) {
      throw new BadRequestHttpException('The JSON request body could not be read.');
    }

    if (strlen($content) > self::MAX_BODY_BYTES) {
      throw new PayloadTooLargeException();
    }

    return $content;
  }

  /**
   * Converts decoded JSON objects into the associative transport shape.
   *
   * @return array<string, mixed>
   *   Normalized associative JSON object.
   */
  private function normalizeObject(\stdClass $object): array {
    $normalized = [];
    foreach (get_object_vars($object) as $key => $value) {
      $normalized[$key] = $this->normalizeValue($value);
    }

    return $normalized;
  }

  /**
   * Recursively normalizes nested JSON objects while preserving JSON arrays.
   */
  private function normalizeValue(mixed $value): mixed {
    if ($value instanceof \stdClass) {
      return $this->normalizeObject($value);
    }

    if (!is_array($value)) {
      return $value;
    }

    return array_map($this->normalizeValue(...), $value);
  }

}
