<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Core\Configure;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Tests removal of leftover CakePHP diagnostic template and robots configuration.
 */
class HomeOriginalAndRobotsTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Ensure leftover templates/Pages/home_original.php is removed and returns 404.
     *
     * @return void
     */
    public function testHomeOriginalTemplateRemovedAndReturnsNotFound(): void
    {
        $this->assertFileDoesNotExist(ROOT . DS . 'templates' . DS . 'Pages' . DS . 'home_original.php');

        Configure::write('debug', false);
        $this->get('/pages/home_original');
        $this->assertResponseCode(404);
    }

    /**
     * Ensure webroot/robots.txt has no stale .html rules or wrong /posts/uploadImage path.
     *
     * @return void
     */
    public function testRobotsTxtIsClean(): void
    {
        $robotsPath = WWW_ROOT . 'robots.txt';
        $this->assertFileExists($robotsPath);

        $contents = (string)file_get_contents($robotsPath);
        $this->assertStringNotContainsString('.html', $contents);
        $this->assertStringNotContainsString('/posts/uploadImage', $contents);
        $this->assertStringContainsString('User-agent: *', $contents);
        $this->assertStringContainsString('Disallow: /admin/', $contents);
    }

    /**
     * Ensure admin layout includes noindex, nofollow robots meta tag.
     *
     * @return void
     */
    public function testAdminLayoutHasNoindexMetaTag(): void
    {
        $adminLayoutPath = ROOT . DS . 'templates' . DS . 'layout' . DS . 'admin.php';
        $this->assertFileExists($adminLayoutPath);

        $contents = (string)file_get_contents($adminLayoutPath);
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow" />', $contents);
    }
}
