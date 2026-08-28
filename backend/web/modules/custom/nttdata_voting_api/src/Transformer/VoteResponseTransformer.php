<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Transformer;

use Drupal\nttdata_voting\Entity\VoteInterface;
use Drupal\nttdata_voting_api\Dto\Response\VoteDto;

/**
 * Maps immutable votes without exposing the voter or internal IDs.
 */
final readonly class VoteResponseTransformer {

  /**
   * Transforms one persisted vote.
   */
  public function transform(VoteInterface $vote): VoteDto {
    $question = $vote->getQuestion();
    $option = $vote->getOption();
    if ($question === NULL || $option === NULL) {
      throw new \LogicException('A vote must reference a question and option.');
    }

    return new VoteDto(
      $this->requiredUuid($vote->uuid()),
      $this->requiredUuid($question->uuid()),
      $this->requiredUuid($option->uuid()),
      gmdate(\DateTimeInterface::RFC3339, $vote->getCreatedTime()),
    );
  }

  /**
   * Gets a required public UUID.
   */
  private function requiredUuid(?string $uuid): string {
    if ($uuid === NULL || $uuid === '') {
      throw new \LogicException('A persisted entity UUID is required.');
    }

    return $uuid;
  }

}
