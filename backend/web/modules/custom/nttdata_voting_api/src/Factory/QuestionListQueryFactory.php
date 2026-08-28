<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Factory;

use Drupal\nttdata_voting_api\Dto\Request\QuestionListQueryDto;
use Symfony\Component\HttpFoundation\Request;

/**
 * Builds pagination input without trusting nested query parameter types.
 */
final readonly class QuestionListQueryFactory {

  /**
   * Creates the immutable pagination DTO.
   */
  public function create(Request $request): QuestionListQueryDto {
    $query = $request->query->all();
    $page = $query['page'] ?? [];
    if (!is_array($page)) {
      return new QuestionListQueryDto('', '');
    }

    return new QuestionListQueryDto(
      $this->scalarString($page['offset'] ?? '0'),
      $this->scalarString(
        $page['limit'] ?? (string) QuestionListQueryDto::DEFAULT_LIMIT,
      ),
    );
  }

  /**
   * Normalizes a scalar query value or produces an invalid marker.
   */
  private function scalarString(mixed $value): string {
    return is_string($value) || is_int($value) ? (string) $value : '';
  }

}
