<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

/**
 * Creates the stable local demonstration dataset.
 */
interface DemoContentSeederInterface {

  /**
   * Creates missing demo records without changing existing records.
   */
  public function seed(): DemoContentSeedResult;

}
