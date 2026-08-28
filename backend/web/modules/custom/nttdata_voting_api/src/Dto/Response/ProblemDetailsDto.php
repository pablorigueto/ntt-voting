<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents an RFC 9457 compatible API error document.
 */
final readonly class ProblemDetailsDto implements \JsonSerializable {

  /**
   * Constructs the problem document.
   *
   * @param string $type
   *   Stable problem type URI.
   * @param string $title
   *   Short problem title.
   * @param int $status
   *   HTTP status code.
   * @param string $detail
   *   Safe public explanation.
   * @param string $instance
   *   Request URI that produced the problem.
   * @param array<string, list<string>> $errors
   *   Optional validation messages grouped by field.
   */
  public function __construct(
    public string $type,
    public string $title,
    public int $status,
    public string $detail,
    public string $instance,
    public array $errors = [],
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array<string, int|string|array<string, list<string>>>
   *   The serialized problem document.
   */
  public function jsonSerialize(): array {
    $document = [
      'type' => $this->type,
      'title' => $this->title,
      'status' => $this->status,
      'detail' => $this->detail,
      'instance' => $this->instance,
    ];

    if ($this->errors !== []) {
      $document['errors'] = $this->errors;
    }

    return $document;
  }

}
