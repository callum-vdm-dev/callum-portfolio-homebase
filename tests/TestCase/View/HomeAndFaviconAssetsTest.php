<?php
declare(strict_types=1);

namespace App\Test\TestCase\View;

use App\View\AppView;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;

/**
 * Tests for favicon links in layouts and asset URLs / alt text in Pages/home.
 */
class HomeAndFaviconAssetsTest extends TestCase
{
    /**
     * Public layout should reference favicon.ico and must not reference nonexistent favicon.svg.
     *
     * @return void
     */
    public function testPublicLayoutOmitsBrokenFaviconSvg(): void
    {
        $template = (string)file_get_contents(ROOT . '/templates/layout/public.php');

        $this->assertStringContainsString('/images/favicon.ico', $template);
        $this->assertStringNotContainsString('favicon.svg', $template);
    }

    /**
     * Admin layout should reference favicon.ico and must not reference nonexistent favicon.svg.
     *
     * @return void
     */
    public function testAdminLayoutOmitsBrokenFaviconSvg(): void
    {
        $template = (string)file_get_contents(ROOT . '/templates/layout/admin.php');

        $this->assertStringContainsString('/images/favicon.ico', $template);
        $this->assertStringNotContainsString('favicon.svg', $template);
    }

    /**
     * Home template should render rooted default asset URLs and non-empty alt text for the About image.
     *
     * @return void
     */
    public function testHomeTemplateUsesRootedDefaultAssetsAndAboutAltText(): void
    {
        $view = new AppView(new ServerRequest());
        $view->set('homepageContents', []);
        $html = $view->render('Pages/home', false);

        $activeHtml = (string)preg_replace('/<!--.*?-->/s', '', $html);
        $this->assertStringNotContainsString('src="images/', $activeHtml);
        $this->assertStringContainsString('src="/images/about_me_picture.jpg" alt="About me portrait"', $html);
        $this->assertStringContainsString('src="/images/project-1.jpg"', $html);
        $this->assertStringContainsString('src="/images/project-2.jpg"', $html);
        $this->assertStringContainsString('href="/documents/resume.pdf"', $html);
    }

    /**
     * Home template should use configured homepageContents filenames and strip path traversal via basename().
     *
     * @return void
     */
    public function testHomeTemplateRespectsHomepageContentsAndStripsTraversal(): void
    {
        $view = new AppView(new ServerRequest());
        $view->set('homepageContents', [
            'about_image' => '../../secret/my portrait.jpg',
            'project_1_image' => '../custom-project-1.png',
            'project_2_image' => 'subdir/custom-project-2.webp',
            'resume_file' => '../../private/callum resume 2026.pdf',
        ]);
        $html = $view->render('Pages/home', false);

        $this->assertStringContainsString('src="/images/my%20portrait.jpg" alt="About me portrait"', $html);
        $this->assertStringContainsString('src="/images/custom-project-1.png"', $html);
        $this->assertStringContainsString('src="/images/custom-project-2.webp"', $html);
        $this->assertStringContainsString('href="/documents/callum%20resume%202026.pdf"', $html);
        $this->assertStringNotContainsString('/secret/', $html);
        $this->assertStringNotContainsString('/private/', $html);
        $this->assertStringNotContainsString('/subdir/', $html);
    }
}
