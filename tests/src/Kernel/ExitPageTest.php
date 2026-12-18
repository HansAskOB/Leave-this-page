<?php

declare(strict_types=1);

namespace Drupal\Tests\localgov_exit_page\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\localgov_exit_page\Hook\ExitPageHooks;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests which pages get the "Exit this page" button.
 *
 * @group localgov_exit_page
 */
#[RunTestsInSeparateProcesses]
class ExitPageTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'node',
    'localgov_exit_page',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installConfig(['localgov_exit_page']);
    $this->config('localgov_exit_page.settings')
      ->set('url', 'https://example.com/')
      ->set('paths', ['/abuse', '/children/protection'])
      ->save();
  }

  /**
   * Runs hook_page_top() for a request to the given path.
   */
  private function pageTop(string $path): array {
    $request = Request::create($path);
    $this->container->get('request_stack')->push($request);
    $page_top = [];
    $this->container->get(ExitPageHooks::class)->pageTop($page_top);
    $this->container->get('request_stack')->pop();
    return $page_top;
  }

  /**
   * A configured path and everything below it get the button.
   */
  public function testConfiguredPaths(): void {
    $this->assertArrayHasKey('localgov_exit_page', $this->pageTop('/abuse'));
    $this->assertArrayHasKey('localgov_exit_page', $this->pageTop('/abuse/'));
    $this->assertArrayHasKey('localgov_exit_page', $this->pageTop('/children/protection/report'));
    $this->assertArrayNotHasKey('localgov_exit_page', $this->pageTop('/abuse-statistics'));
    $this->assertArrayNotHasKey('localgov_exit_page', $this->pageTop('/children'));
    $this->assertArrayNotHasKey('localgov_exit_page', $this->pageTop('/'));
  }

  /**
   * The render array carries the neutral site, help text and library.
   */
  public function testRenderArray(): void {
    $element = $this->pageTop('/abuse')['localgov_exit_page'];
    $this->assertSame('localgov_exit_page', $element['#theme']);
    $this->assertSame('https://example.com/', $element['#url']);
    $this->assertStringContainsString('example.com', (string) $element['#help']);
    $this->assertNull($element['#safety_url']);
    $this->assertContains('localgov_exit_page/exit_page', $element['#attached']['library']);
  }

  /**
   * A relative safety page becomes a link; an absolute one is kept as is.
   */
  public function testSafetyPage(): void {
    $this->config('localgov_exit_page.settings')->set('safety_page', '/stay-safe')->save();
    $this->assertSame('/stay-safe', $this->pageTop('/abuse')['localgov_exit_page']['#safety_url']);
    $this->config('localgov_exit_page.settings')->set('safety_page', 'https://example.org/safe')->save();
    $this->assertSame('https://example.org/safe', $this->pageTop('/abuse')['localgov_exit_page']['#safety_url']);
  }

  /**
   * The field storage shipped with the module exists and can be added.
   */
  public function testFieldStorageExists(): void {
    $storage = $this->container->get('entity_type.manager')
      ->getStorage('field_storage_config')
      ->load('node.localgov_exit_page');
    $this->assertNotNull($storage);
    $this->assertSame('boolean', $storage->getType());
  }

  /**
   * A node outside the configured paths does not get the button.
   */
  public function testNodeOutsideConfiguredPaths(): void {
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $node = Node::create(['type' => 'page', 'title' => 'Help']);
    $node->save();
    $this->assertArrayNotHasKey('localgov_exit_page', $this->pageTop('/node/' . $node->id()));
  }

}
