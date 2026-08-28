<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;

/**
 * Reads global and question-specific voting availability.
 */
final readonly class VotingAvailability implements VotingAvailabilityInterface {

  private const CONFIG_NAME = 'nttdata_voting.settings';

  /**
   * Constructs the availability policy.
   */
  public function __construct(
    private ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function isGloballyEnabled(): bool {
    return (bool) $this->configFactory
      ->get(self::CONFIG_NAME)
      ->get('enabled');
  }

  /**
   * {@inheritdoc}
   */
  public function isAvailable(QuestionInterface $question): bool {
    return $question->isActive() && $this->isGloballyEnabled();
  }

}
