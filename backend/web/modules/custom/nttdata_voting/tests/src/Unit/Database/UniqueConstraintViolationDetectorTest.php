<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Unit\Database;

use Drupal\Core\Database\IntegrityConstraintViolationException;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\nttdata_voting\Database\UniqueConstraintViolationDetector;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests explicit uniqueness violation detection through Drupal wrappers.
 */
#[Group('nttdata_voting')]
final class UniqueConstraintViolationDetectorTest extends UnitTestCase {

  /**
   * Tests nested database integrity violations are recognized.
   */
  public function testDetectsWrappedIntegrityViolation(): void {
    $integrity = new IntegrityConstraintViolationException('Duplicate key.');
    $storage = new EntityStorageException('Storage failed.', previous: $integrity);

    $this->assertTrue(
      (new UniqueConstraintViolationDetector())->isViolation($storage),
    );
  }

  /**
   * Tests unrelated storage failures are never treated as vote conflicts.
   */
  public function testRejectsUnrelatedStorageFailure(): void {
    $storage = new EntityStorageException(
      'Storage failed.',
      previous: new \RuntimeException('Connection unavailable.'),
    );

    $this->assertFalse(
      (new UniqueConstraintViolationDetector())->isViolation($storage),
    );
  }

}
