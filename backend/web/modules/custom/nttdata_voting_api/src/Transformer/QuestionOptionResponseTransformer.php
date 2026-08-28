<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Transformer;

use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting_api\Dto\Response\ImageDto;
use Drupal\nttdata_voting_api\Dto\Response\QuestionOptionDto;

/**
 * Maps voting options to their explicit public representation.
 */
final readonly class QuestionOptionResponseTransformer {

  /**
   * Constructs the transformer.
   */
  public function __construct(
    private FileUrlGeneratorInterface $fileUrlGenerator,
  ) {}

  /**
   * Transforms one option.
   */
  public function transform(QuestionOptionInterface $option): QuestionOptionDto {
    return new QuestionOptionDto(
      $this->requiredString($option->uuid(), 'option UUID'),
      $option->getTitle(),
      $option->getDescription(),
      $this->transformImage($option),
    );
  }

  /**
   * Transforms the optional managed image.
   */
  private function transformImage(
    QuestionOptionInterface $option,
  ): ?ImageDto {
    $image = $option->getImage();
    if ($image === NULL) {
      return NULL;
    }

    return new ImageDto(
      $this->fileUrlGenerator->generateAbsoluteString(
        $this->requiredString($image->getFileUri(), 'image URI'),
      ),
      $option->getImageAlt(),
    );
  }

  /**
   * Gets a required storage string.
   */
  private function requiredString(?string $value, string $name): string {
    if ($value === NULL || $value === '') {
      throw new \LogicException(sprintf('A persisted %s is required.', $name));
    }

    return $value;
  }

}
