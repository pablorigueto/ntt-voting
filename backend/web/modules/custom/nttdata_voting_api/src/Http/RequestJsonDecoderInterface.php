<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Http;

use Symfony\Component\HttpFoundation\Request;

/**
 * Defines strict decoding of JSON request objects.
 */
interface RequestJsonDecoderInterface {

  /**
   * Decodes a request body into an associative object representation.
   *
   * @return array<string, mixed>
   *   The decoded JSON object.
   */
  public function decode(Request $request): array;

}
