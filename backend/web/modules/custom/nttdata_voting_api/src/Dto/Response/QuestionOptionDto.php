<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents one public voting option.
 */
final readonly class QuestionOptionDto implements \JsonSerializable {

  /**
   * Constructs the option DTO.
   */
  public function __construct(
    public string $id,
    public string $title,
    public string $description,
    public ?ImageDto $image,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{id: string, title: string, description: string, image: ?ImageDto}
   *   The serialized option.
   */
  public function jsonSerialize(): array {
    return [
      'id' => $this->id,
      'title' => $this->title,
      'description' => $this->description,
      'image' => $this->image,
    ];
  }

}
