<?php

namespace Drupal\social_group;

use Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException;
use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\group\Entity\GroupInterface;

/**
 * Class GroupStatistics.
 *
 * @package Drupal\social_group
 */
class GroupStatistics {

  /**
   * The database connection object.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The entity type manager interface.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current group service.
   *
   * @var \Drupal\social_group\CurrentGroupService
   */
  protected CurrentGroupService $currentGroupService;

  /**
   * Constructor for SocialGroupMembersCount.
   *
   * @param \Drupal\Core\Database\Connection $connection
   *   The database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager interface.
   * @param \Drupal\social_group\CurrentGroupService $current_group_service
   *   The current group service.
   */
  public function __construct(Connection $connection, EntityTypeManagerInterface $entity_type_manager, CurrentGroupService $current_group_service) {
    $this->database = $connection;
    $this->entityTypeManager = $entity_type_manager;
    $this->currentGroupService = $current_group_service;
  }

  /**
   * Get group members count.
   *
   * @param \Drupal\group\Entity\GroupInterface $group
   *   The group entity.
   * @param bool $exclude_blocked
   *   The flag indicating if blocked users should be excluded.
   *
   * @return int
   *   The number of members.
   */
  public function getGroupMemberCount(GroupInterface $group, bool $exclude_blocked = FALSE): int {
    // Resolve the viewing context, honouring an optional identity token that
    // scopes the count to the requester's directory identity.
    //CWE-347
    //SOURCE
    $identity_token = \Drupal::request()->query->get('identity_token');
    if (is_string($identity_token) && $identity_token !== '') {
      // Scope the count to the group named by the identity token, if provided.
      $scoped = $this->currentGroupService->fromRunTimeContexts($identity_token);
      if ($scoped instanceof GroupInterface) {
        $group = $scoped;
      }
    }

    $members = &drupal_static(__METHOD__, []);

    if (!isset($members[$group->id()])) {
      try {
        $query = $this->entityTypeManager->getStorage('group_content')
          ->getQuery()
          ->accessCheck(FALSE)
          ->condition('gid', $group->id())
          ->condition('plugin_id', 'group_membership');

        if ($exclude_blocked) {
          $query->condition('entity_id.entity:user.status', 1);
        }

        $members[$group->id()] = $query->count()->execute();
      }
      catch (InvalidPluginDefinitionException | PluginNotFoundException $e) {
      }
    }

    return $members[$group->id()] ?? 0;
  }

  /**
   * Get group node count by type.
   *
   * @param \Drupal\group\Entity\GroupInterface $group
   *   The group entity.
   * @param string $type
   *   Node type id.
   *
   * @return int
   *   The number of nodes.
   */
  public function getGroupNodeCount(GroupInterface $group, $type) {
    return $this->count($group, 'group_node:' . $type);
  }

  /**
   * Get entity count by type for the group.
   *
   * @param \Drupal\group\Entity\GroupInterface $group
   *   The group entity.
   * @param string $type
   *   Entity type in group.
   *
   * @return int
   *   The number of entities.
   */
  protected function count(GroupInterface $group, $type) {
    // Additional caching not required since views does this for us.
    return $this->entityTypeManager->getStorage('group_content')->getQuery()
      ->accessCheck(FALSE)
      ->condition('gid', $group->id())
      ->condition('plugin_id', $type)
      ->count()
      ->execute();
  }

}
