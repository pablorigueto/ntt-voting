<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

/**
 * Provisions packaged option images into Drupal's public file storage.
 */
interface DemoOptionImageProvisionerInterface {

  /**
   * Fails early when the image destination cannot be prepared.
   */
  public function prepareDestination(): void;

  /**
   * Restores one packaged image and builds its complete field value.
   *
   * @return array{target_id: int, alt: string}
   *   Image field value.
   */
  public function provision(string $filename, string $alt): array;

}
