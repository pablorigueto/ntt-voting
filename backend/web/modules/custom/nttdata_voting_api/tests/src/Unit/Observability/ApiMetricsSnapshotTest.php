<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting_api\Unit\Observability;

use Drupal\nttdata_voting_api\Observability\ApiMetricsSnapshot;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests bounded API metric calculations.
 */
#[Group('nttdata_voting_api')]
final class ApiMetricsSnapshotTest extends UnitTestCase {

  /**
   * Tests averages and HTTP status class totals.
   */
  public function testCalculatesBoundedAggregates(): void {
    $snapshot = new ApiMetricsSnapshot(
      4,
      50.0,
      20.0,
      [200 => 2, 201 => 1, 409 => 1],
      ['nttdata_voting_api.vote_create' => 4],
      'de305d54-75b4-431b-adb2-eb6b9e546014',
      409,
      1_700_000_000,
    );

    $this->assertSame(12.5, $snapshot->averageDurationMilliseconds());
    $this->assertSame(3, $snapshot->countStatusClass(2));
    $this->assertSame(1, $snapshot->countStatusClass(4));
    $this->assertSame(0, $snapshot->countStatusClass(5));
  }

}
