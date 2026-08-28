<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Database;

/**
 * Describes which selected content rows were acquired for a vote.
 */
enum VotingSelectionLockResult {

  case Acquired;
  case QuestionMissing;
  case OptionMissing;

}
