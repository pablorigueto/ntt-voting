<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents one public option image.
 */
final readonly class ImageDto implements \JsonSerializable {

  /**
   * Constructs the image DTO.
   */
  public function __construct(
    public string $url,
    public string $alt,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{url: string, alt: string}
   *   The serialized image.
   */
  public function jsonSerialize(): array {
    return [
      'url' => $this->url,
      'alt' => $this->alt,
    ];
  }

}
