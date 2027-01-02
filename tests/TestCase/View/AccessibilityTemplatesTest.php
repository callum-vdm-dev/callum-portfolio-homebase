<?php
declare(strict_types=1);

namespace App\Test\TestCase\View;

use Cake\TestSuite\TestCase;

/**
 * Accessibility and HTML semantics regression tests for templates.
 */
class AccessibilityTemplatesTest extends TestCase
{
    /**
     * Verify public layout sets html lang, allows pinch-to-zoom, and fetches meta block.
     *
     * @return void
     */
    public function testPublicLayoutAccessibility(): void
    {
        $content = (string)file_get_contents(ROOT . '/templates/layout/public.php');

        $this->assertStringContainsString('<html lang="en">', $content);
        $this->assertStringContainsString(
            '<meta name="viewport" content="width=device-width, initial-scale=1" />',
            $content,
        );
        $this->assertStringNotContainsString('user-scalable=no', $content);
        $this->assertStringContainsString("\$this->fetch('meta')", $content);
    }

    /**
     * Verify scroll-to-top element uses an accessible button, guards docHeight, and respects reduced motion.
     *
     * @return void
     */
    public function testScrollToTopElementAccessibility(): void
    {
        $content = (string)file_get_contents(ROOT . '/templates/element/scroll_to_top.php');
        $siteJs = (string)file_get_contents(WWW_ROOT . 'js' . DS . 'public-facing' . DS . 'site.js');

        $this->assertStringContainsString(
            '<button type="button" id="scrollTopBtn" class="scroll-top-btn" aria-label="Scroll to top">',
            $content,
        );
        $this->assertStringContainsString('<i class="fa fa-arrow-up" aria-hidden="true"></i>', $content);
        $this->assertStringNotContainsString('javascript:void(0)', $content);
        $this->assertStringNotContainsString('<script', $content);
        $this->assertStringContainsString('if (docHeight <= 0)', $siteJs);
        $this->assertStringContainsString("window.matchMedia('(prefers-reduced-motion: reduce)').matches", $siteJs);
        $this->assertStringContainsString('window.scrollTo(0, 0);', $siteJs);
    }

    /**
     * Verify Projects public_view uses an h1 for the project title and labels icon-only related post links.
     *
     * @return void
     */
    public function testProjectsPublicViewAccessibility(): void
    {
        $content = (string)file_get_contents(ROOT . '/templates/Projects/public_view.php');

        $this->assertStringContainsString('<h1 class="mb-3 text-light"><?= h($project->title) ?></h1>', $content);
        $this->assertStringNotContainsString('<h2 class="mb-3 text-light"><?= h($project->title) ?></h2>', $content);
        $this->assertStringContainsString("aria-label=\"<?= h(__('Read {0}', \$post->title)) ?>\"", $content);
        $this->assertStringContainsString('<i class="fa fa-arrow-right" aria-hidden="true"></i>', $content);
    }

    /**
     * Verify admin Post and Project add/edit templates associate labels with the quill-editor element ID.
     *
     * @return void
     */
    public function testAdminQuillFormLabelsMatchEditorId(): void
    {
        $templates = [
            ROOT . '/templates/Posts/add.php',
            ROOT . '/templates/Posts/edit.php',
            ROOT . '/templates/Projects/add.php',
            ROOT . '/templates/Projects/edit.php',
        ];

        foreach ($templates as $templatePath) {
            $content = (string)file_get_contents($templatePath);

            $this->assertStringContainsString(
                '<label for="quill-editor" class="form-label">',
                $content,
                sprintf('Expected label for="quill-editor" in %s', $templatePath),
            );
            $this->assertStringNotContainsString(
                '<label for="editor"',
                $content,
                sprintf('Unexpected label for="editor" in %s', $templatePath),
            );
            $this->assertStringContainsString(
                "'editorId' => 'quill-editor'",
                $content,
                sprintf('Expected editorId quill-editor in %s', $templatePath),
            );
        }
    }
}
