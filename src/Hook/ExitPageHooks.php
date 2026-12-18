<?php

declare(strict_types=1);

namespace Drupal\localgov_exit_page\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The "Exit this page" button and keyboard shortcut (Shift three times).
 *
 * Some pages are about situations where a visitor may be in danger if a
 * person who controls them sees the visit, for example domestic abuse or
 * child protection. Those pages get a button at the top that immediately
 * replaces the page with a neutral site, without leaving the page in the
 * browser history. The shortcut is the one used by the GOV.UK Design System
 * component "Exit this page": press Shift three times within five seconds.
 *
 * Which pages get the button is configuration, not code: path prefixes and
 * the neutral site in localgov_exit_page.settings, plus any boolean field
 * listed there that editors can switch on for a single page.
 *
 * @see https://design-system.service.gov.uk/components/exit-this-page/
 */
final class ExitPageHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly RouteMatchInterface $routeMatch,
    private readonly AdminContext $adminContext,
    private readonly RequestStack $requestStack,
    private readonly ModuleExtensionList $moduleList,
  ) {}

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.localgov_exit_page') {
      return NULL;
    }
    return '<p>' . $this->t('Adds an "Exit this page" button and keyboard shortcut (Shift three times) to pages where a visitor may be at risk if someone sees what they are reading. Choose the pages and the neutral site under <a href=":url">Exit this page</a>. Editors can also switch the button on for a single page with a checkbox field.', [
      ':url' => Url::fromRoute('localgov_exit_page.settings')->toString(),
    ]) . '</p>';
  }

  /**
   * Implements hook_locale_translation_projects_alter().
   *
   * Points the locale module at the .po files shipped with the module, so
   * they are imported wherever the module is installed (custom or contrib).
   */
  #[Hook('locale_translation_projects_alter')]
  public function localeTranslationProjectsAlter(array &$projects): void {
    if (isset($projects['localgov_exit_page'])) {
      $projects['localgov_exit_page']['info']['interface translation server pattern'] =
        $this->moduleList->getPath('localgov_exit_page') . '/translations/%project.%language.po';
    }
  }

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'localgov_exit_page' => [
        'variables' => [
          'url' => NULL,
          'label' => NULL,
          'help' => NULL,
          'safety_url' => NULL,
        ],
      ],
    ];
  }

  /**
   * Implements hook_page_top().
   *
   * Adds the button above everything else on pages that need it.
   */
  #[Hook('page_top')]
  public function pageTop(array &$page_top): void {
    $config = $this->configFactory->get('localgov_exit_page.settings');
    $cache = (new CacheableMetadata())
      ->addCacheableDependency($config)
      ->addCacheContexts(['url.path', 'route']);

    if ($this->pageNeedsButton($config->get('paths') ?? [], $config->get('fields') ?? [], $cache)) {
      $url = (string) ($config->get('url') ?: 'https://www.bbc.co.uk/weather');
      $page_top['localgov_exit_page'] = [
        '#theme' => 'localgov_exit_page',
        '#url' => $url,
        '#label' => $this->t('Exit this page'),
        '#help' => $this->t('The button takes you quickly to @site. You can also press Shift three times. Clear your browsing history if you are worried that someone will see what you have read.', [
          '@site' => preg_replace('/^www\./', '', (string) (parse_url($url, PHP_URL_HOST) ?: $url)),
        ]),
        '#safety_url' => $this->safetyUrl((string) $config->get('safety_page')),
        '#attached' => ['library' => ['localgov_exit_page/exit_page']],
      ];
    }
    // Merge, do not replace: applyTo() alone would drop the cache contexts
    // other modules have already added to $page_top.
    CacheableMetadata::createFromRenderArray($page_top)->merge($cache)->applyTo($page_top);
  }

  /**
   * The address of the safety advice page, or NULL when none is configured.
   */
  private function safetyUrl(string $page): ?string {
    if ($page === '') {
      return NULL;
    }
    return str_starts_with($page, '/')
      ? Url::fromUserInput($page)->toString()
      : $page;
  }

  /**
   * Is the current page under a configured path, or a node with the field on?
   *
   * @param string[] $paths
   *   Path prefixes, for example /children-and-families/domestic-abuse.
   * @param string[] $fields
   *   Names of boolean fields on nodes that switch the button on.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Cache metadata to add the node to when one is checked.
   */
  private function pageNeedsButton(array $paths, array $fields, CacheableMetadata $cache): bool {
    if ($this->adminContext->isAdminRoute()) {
      return FALSE;
    }
    $node = $this->routeMatch->getRouteName() === 'entity.node.canonical'
      ? $this->routeMatch->getParameter('node')
      : NULL;
    if ($node instanceof NodeInterface) {
      $cache->addCacheableDependency($node);
      foreach ($fields as $field) {
        if ($node->hasField($field) && (bool) $node->get($field)->value) {
          return TRUE;
        }
      }
    }
    $request = $this->requestStack->getCurrentRequest();
    if ($request === NULL) {
      return FALSE;
    }
    $path = rtrim($request->getPathInfo(), '/');
    foreach ($paths as $prefix) {
      $prefix = rtrim((string) $prefix, '/');
      if ($prefix !== '' && ($path === $prefix || str_starts_with($path, $prefix . '/'))) {
        return TRUE;
      }
    }
    return FALSE;
  }

}
