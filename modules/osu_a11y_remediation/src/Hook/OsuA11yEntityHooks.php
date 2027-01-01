<?php

declare(strict_types=1);

namespace Drupal\osu_a11y_remediation\Hook;

use Drupal\block\BlockInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\node\NodeInterface;
use Drupal\pathauto\PathautoState;

/**
 * Entity Hooks.
 */
class OsuA11yEntityHooks {

  use StringTranslationTrait;

  public function __construct() {}

  /**
   * Implements hook_entity_base_field_info().
   *
   * Adds a new Field for collecting the Email of whom needs to be contacted for
   * accessibility remediation.
   */
  #[Hook('entity_base_field_info')]
  public function a11yFieldDefinition(EntityTypeInterface $entity_type): array {
    $fields = [];

    if ($entity_type->id() === 'node') {
      $fields['osu_a11y_remediation_email'] = BaseFieldDefinition::create('email')
        ->setLabel($this->t('Accessibility Remediation Contact'))
        ->setDescription($this->t('Email address to contact for accessibility remediation requests for this content.'))
        ->setRevisionable(TRUE)
        ->setTranslatable(TRUE)
        ->setDisplayOptions('form', [
          'type' => 'email_default',
          'weight' => 10,
          'settings' => [],
        ])
        ->setDisplayOptions('view', [
          'region' => 'hidden',
        ])
        ->setDisplayConfigurable('form', TRUE)
        ->setDisplayConfigurable('view', FALSE)
        ->setRequired(FALSE);
    }

    return $fields;
  }

  /**
   * Implements hook_ENTITY_TYPE_predelete() for block entities.
   *
   * Ensures that the "Preserve Contact" block cannot be deleted.
   */
  #[Hook('block_predelete')]
  public function blockPredelete(BlockInterface $block): void {
    if ($block->id() === 'madrone_views_block__preserve_contact_block_1'
      && !\Drupal::isConfigSyncing()
    ) {
      throw new \RuntimeException('This block is managed by code and cannot be deleted.');
    }
  }

  /**
   * Implements hook_entity_type_alter().
   */
  #[Hook('entity_type_alter')]
  public function entityAlter(array &$entity_types): void {
    $entity_types['node']->addConstraint('AccessibilityRemediationEmail');
  }

  /**
   * Implements hook_ENTITY_TYPE_presave().
   */
  #[Hook('node_presave')]
  public function nodePresave(NodeInterface $entity): void {
    $moderation_state = $entity->get('moderation_state')->getString();

    if ($moderation_state === 'preserve') {
      $entity->path->pathauto = PathautoState::SKIP;
    }
  }

}
