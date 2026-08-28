<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityHandlerInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controls administrative access to voting options.
 */
final class QuestionOptionAccessControlHandler extends EntityAccessControlHandler implements EntityHandlerInterface {

  /**
   * Constructs the access handler.
   */
  public function __construct(
    EntityTypeInterface $entity_type,
    protected readonly VoteRepositoryInterface $voteRepository,
  ) {
    parent::__construct($entity_type);
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(
    ContainerInterface $container,
    EntityTypeInterface $entity_type,
  ): static {
    return new static(
      $entity_type,
      $container->get(VoteRepositoryInterface::class),
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(
    EntityInterface $entity,
    $operation,
    AccountInterface $account,
  ): AccessResultInterface {
    if (!$entity instanceof QuestionOptionInterface) {
      return parent::checkAccess($entity, $operation, $account);
    }

    return match ($operation) {
      'view', 'update' => $this->manageAccess($account),
      'delete' => $this->deleteAccess($entity, $account),
      default => parent::checkAccess($entity, $operation, $account),
    };
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account requesting access.
   * @param array<string, mixed> $context
   *   The access context.
   * @param string|null $entity_bundle
   *   The entity bundle, when applicable.
   */
  protected function checkCreateAccess(
    AccountInterface $account,
    array $context,
    $entity_bundle = NULL,
  ): AccessResultInterface {
    return $this->manageAccess($account);
  }

  /**
   * Gets access to manage options.
   */
  private function manageAccess(AccountInterface $account): AccessResultInterface {
    return AccessResult::allowedIfHasPermissions($account, [
      'manage nttdata voting questions',
      'administer nttdata voting',
    ], 'OR');
  }

  /**
   * Gets access to delete an option.
   */
  private function deleteAccess(
    QuestionOptionInterface $option,
    AccountInterface $account,
  ): AccessResultInterface {
    $permission = AccessResult::allowedIfHasPermissions($account, [
      'delete nttdata voting content',
      'administer nttdata voting',
    ], 'OR');
    if (!$permission->isAllowed()) {
      return $permission;
    }

    $option_id = $option->id();
    $has_votes = $option_id !== NULL
      && $this->voteRepository->hasVotesForOption((int) $option_id);

    return $permission
      ->andIf(AccessResult::allowedIf(!$has_votes)->setCacheMaxAge(0))
      ->addCacheableDependency($option);
  }

}
