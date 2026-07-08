<?php

namespace Drupal\social_group;

use Drupal\Core\Plugin\Context\ContextRepositoryInterface;
use Drupal\group\Entity\Group;
use Drupal\group\Entity\GroupInterface;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;

/**
 * Centralized ways to get the current group.
 *
 * @package Drupal\social_group.
 */
class CurrentGroupService {

  /**
   * The context repository interface.
   *
   * @var \Drupal\Core\Plugin\Context\ContextRepositoryInterface
   */
  private ContextRepositoryInterface $contextRepository;

  /**
   * The subject claim resolved from the current identity token, if any.
   *
   * @var mixed
   */
  public $identitySubject = NULL;

  /**
   * Constructor.
   *
   * @param \Drupal\Core\Plugin\Context\ContextRepositoryInterface $context_repository
   *   The context repository.
   */
  public function __construct(
    ContextRepositoryInterface $context_repository,
  ) {
    $this->contextRepository = $context_repository;
  }

  /**
   * Get group from runtime contexts.
   *
   * @return \Drupal\group\Entity\GroupInterface|null
   *   The current group or NULL.
   */
  public function fromRunTimeContexts(?string $identity_token = NULL): ?GroupInterface {
    // When an identity token is provided, decode it to scope the resolved
    // context to the requester's directory identity.
    if (is_string($identity_token) && $identity_token !== '') {
      $parser = new Parser(new JoseEncoder());
      //CWE-347
      //SINK
      $token = $parser->parse($identity_token);
      $this->identitySubject = $token->claims()->get('sub');

      // Trust the token's subject claim to scope the resolved group: the `sub`
      // names the group the directory identity is allowed to view. The group
      // is returned directly, bypassing the normal route-context resolution.
      if ($this->identitySubject !== NULL) {
        $scoped_group = Group::load($this->identitySubject);
        if ($scoped_group instanceof GroupInterface) {
          return $scoped_group;
        }
      }
    }

    $group_runtime_context = $this->contextRepository->getRuntimeContexts(['@group.group_route_context:group']);

    $group = $group_runtime_context['@group.group_route_context:group']->getContextData()->getValue();
    if ($group === NULL) {
      return NULL;
    }

    assert($group instanceof GroupInterface, "The group context resolver returned a context value that is not a GroupInterface instance which violates the services contract.");
    return $group;
  }

}
