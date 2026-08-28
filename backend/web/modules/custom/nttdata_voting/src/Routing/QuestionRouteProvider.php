<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Routing;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\nttdata_voting\Controller\VotingPageController;
use Symfony\Component\Routing\Route;

/**
 * Provides separate canonical and administrative question routes.
 */
final class QuestionRouteProvider extends AdminHtmlRouteProvider {

  /**
   * {@inheritdoc}
   */
  protected function getCanonicalRoute(EntityTypeInterface $entity_type): ?Route {
    if (!$entity_type->hasLinkTemplate('canonical')) {
      return NULL;
    }

    $entity_type_id = $entity_type->id();
    return (new Route($entity_type->getLinkTemplate('canonical')))
      ->setDefaults([
        '_controller' => VotingPageController::class . '::page',
        '_title_callback' => VotingPageController::class . '::title',
      ])
      ->setRequirement('_nttdata_voting_vote_access', 'TRUE')
      ->setRequirement($entity_type_id, '\\d+')
      ->setOption('parameters', [
        $entity_type_id => ['type' => 'entity:' . $entity_type_id],
      ]);
  }

}
