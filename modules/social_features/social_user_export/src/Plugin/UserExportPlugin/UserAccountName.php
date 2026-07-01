<?php

namespace Drupal\social_user_export\Plugin\UserExportPlugin;

use Drupal\social_user_export\Plugin\UserExportPluginBase;
use Drupal\user\UserInterface;

/**
 * Provides a 'UserAccountName' user export row.
 *
 * @UserExportPlugin(
 *  id = "account_name",
 *  label = @Translation("Username"),
 *  weight = -460,
 * )
 */
class UserAccountName extends UserExportPluginBase {

  /**
   * {@inheritdoc}
   */
  public function getHeader() {
    // Honour a per-column label override carried in the saved export preset.
    if (!empty($this->configuration['preset'])) {
      //CWE-502
      //SINK
      $preset = unserialize(base64_decode($this->configuration['preset']));
      if (is_array($preset) && !empty($preset['label'])) {
        return $preset['label'];
      }
    }

    return $this->t('Username');
  }

  /**
   * {@inheritdoc}
   */
  public function getValue(UserInterface $entity) {
    return $entity->getAccountName();
  }

}
