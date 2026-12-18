<?php

declare(strict_types=1);

namespace Drupal\localgov_exit_page\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Settings: which pages get the button and where it leads.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'localgov_exit_page_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['localgov_exit_page.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('localgov_exit_page.settings');

    $form['url'] = [
      '#type' => 'url',
      '#title' => $this->t('Neutral site'),
      '#description' => $this->t('The button and the keyboard shortcut replace the current page with this site. Choose something unremarkable, such as a weather forecast.'),
      '#default_value' => $config->get('url'),
      '#required' => TRUE,
    ];
    $form['safety_page'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Safety advice page (optional)'),
      '#description' => $this->t('A page on this site, such as <code>/how-to-stay-safe-online</code>, or a full address. The help text under the button links to it. The GOV.UK pattern recommends such a page: private browsing, clearing history, and that clearing cookies also removes saved passwords.'),
      '#default_value' => $config->get('safety_page'),
    ];
    $form['paths'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Pages that get the button'),
      '#description' => $this->t('One path per line, starting with a slash. The page and every page below it get the button, for example <code>/children-and-families/domestic-abuse</code>.'),
      '#default_value' => implode("\n", $config->get('paths') ?? []),
      '#rows' => 6,
    ];
    $form['fields'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Checkbox fields on content'),
      '#description' => $this->t('Machine names of boolean fields, one per line. A page whose field is checked gets the button. The module provides the field <code>localgov_exit_page</code>; add it to a content type to let editors choose per page.'),
      '#default_value' => implode("\n", $config->get('fields') ?? []),
      '#rows' => 3,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    foreach ($this->lines($form_state->getValue('paths')) as $path) {
      if (!str_starts_with($path, '/')) {
        $form_state->setErrorByName('paths', $this->t('The path %path must start with a slash.', ['%path' => $path]));
      }
    }
    foreach ($this->lines($form_state->getValue('fields')) as $field) {
      if (!preg_match('/^[a-z0-9_]+$/', $field)) {
        $form_state->setErrorByName('fields', $this->t('%field is not a valid field machine name.', ['%field' => $field]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('localgov_exit_page.settings')
      ->set('url', $form_state->getValue('url'))
      ->set('safety_page', trim((string) $form_state->getValue('safety_page')))
      ->set('paths', $this->lines($form_state->getValue('paths')))
      ->set('fields', $this->lines($form_state->getValue('fields')))
      ->save();
    parent::submitForm($form, $form_state);
  }

  /**
   * Splits a textarea into trimmed, non-empty lines.
   *
   * @return string[]
   *   The lines.
   */
  private function lines(?string $text): array {
    $lines = array_map('trim', preg_split('/\R/', (string) $text) ?: []);
    return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
  }

}
