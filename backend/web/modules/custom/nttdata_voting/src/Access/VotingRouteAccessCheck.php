<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Application\VotingAvailabilityInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Protects the CMS voting route by account and availability.
 */
final readonly class VotingRouteAccessCheck implements AccessInterface {

  /**
   * Constructs the route access checker.
   */
  public function __construct(
    private VotingAvailabilityInterface $availability,
  ) {}

  /**
   * Checks whether the current account may access the voting page.
   */
  public function access(
    QuestionInterface $nttdata_question,
    AccountInterface $account,
  ): AccessResultInterface {
    $allowed = !$account->isAnonymous()
      && $this->availability->isAvailable($nttdata_question);

    return AccessResult::allowedIf($allowed)
      ->cachePerUser()
      ->addCacheTags(['config:nttdata_voting.settings'])
      ->addCacheableDependency($nttdata_question);
  }

}
