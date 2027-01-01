<?php

declare(strict_types=1);

namespace Drupal\osu_a11y_remediation\Hook;

use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\node\NodeInterface;

/**
 * Form hooks.
 */
class OsuA11yFormHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly MessengerInterface $messenger,
  ) {}

  /**
   * Implements hook_form_block_admin_display_form_alter().
   *
   * Remove the operations links (configure/delete) from the "Preserve Contact"
   * block.
   */
  #[Hook('form_block_admin_display_form_alter')]
  public function blockAdminDisplayFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $protected_block_id = 'madrone_views_block__preserve_contact_block_1';

    if (isset($form['blocks'][$protected_block_id])) {
      // Remove the operations links (configure/delete).
      unset($form['blocks'][$protected_block_id]['operations']);
      // Make the region field read-only.
      $form['blocks'][$protected_block_id]['region-theme']['region']['#attributes']['disabled'] = TRUE;
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter().
   *
   * Set a message and disable the form for the "Preserve Contact" block.
   */
  #[Hook('form_block_form_alter')]
  public function blockFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $form_object = $form_state->getFormObject();

    if (!$form_object instanceof EntityFormInterface) {
      return;
    }

    $block = $form_object->getEntity();

    if ($block->id() === 'madrone_views_block__preserve_contact_block_1') {
      $this->messenger->addWarning($this->t('This block is managed by code and cannot be modified.'));

      foreach (array_keys($form) as $key) {
        if (str_starts_with($key, '#')) {
          continue;
        }
        $form[$key]['#disabled'] = TRUE;
      }
      $form['actions']['#access'] = FALSE;
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter().
   */
  #[Hook('form_content_moderation_entity_moderation_form_alter')]
  public function formContentModerationEntityModerationFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $form['#validate'][] = [$this, 'moderationEntityValidate'];
  }

  /**
   * Validates the moderation entity form for accessibility remediation.
   *
   * Ensures that the "Accessibility Remediation Contact" field is populated
   * when the target moderation state is set to "Preserve". If the field is
   * empty,
   * an error is added to the form state under the "new_state" field.
   *
   * @param array &$form
   *   The form structure array being validated.
   * @param \Drupal\Core\Form\FormStateInterface &$form_state
   *   The current state of the form, including user input and triggering
   *   elements.
   */
  public function moderationEntityValidate(array &$form, FormStateInterface &$form_state): void {
    $entity = $form_state->get('entity');
    $to_state = $form_state->getValue('new_state');

    if ($to_state === 'preserve') {
      if ($entity instanceof NodeInterface
        && $entity->hasField('osu_a11y_remediation_email')
        && $entity->get('osu_a11y_remediation_email')
          ->isEmpty()) {
        $form_state->setErrorByName('new_state', $this->t('The "Accessibility Remediation Contact" field is required when the moderation state is set to "Preserved".'));
      }
    }
  }

  /**
   * Validates the moderation sidebar form for accessibility remediation.
   *
   * Checks whether the "Accessibility Remediation Contact" field is provided
   * when the moderation operation is set to "Preserve". If the field is empty,
   * an error is added to the form state.
   *
   * @param array &$form
   *   The form structure array being validated.
   * @param \Drupal\Core\Form\FormStateInterface &$form_state
   *   The current state of the form.
   */
  public function moderationSidebarFormValidate(array &$form, FormStateInterface &$form_state): void {
    $entity = $form_state->get('entity');
    $triggering_element = $form_state->getTriggeringElement();

    if (isset($triggering_element['#id']) && $triggering_element['#id'] === 'preserve') {
      if ($entity instanceof NodeInterface
        && $entity->hasField('osu_a11y_remediation_email')
        && $entity->get('osu_a11y_remediation_email')
          ->isEmpty()) {
        $form_state->setError($triggering_element, $this->t('The "Accessibility Remediation Contact" field is required when the moderation state is set to "Preserve".<br/>
Please use the <em>Edit content</em> button to add the field.'));
      }
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter().
   */
  #[Hook('form_moderation_sidebar_quick_transition_form_alter')]
  public function moderationSidebarQuickTransitionAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $form['#validate'][] = [$this, 'moderationSidebarFormValidate'];
  }

}
