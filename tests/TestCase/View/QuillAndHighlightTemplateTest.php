<?php
declare(strict_types=1);

namespace App\Test\TestCase\View;

use App\View\AppView;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;

/**
 * Tests for Quill v2 semantic HTML output, legacy .ql-ui hiding, and Highlight.js initialization.
 */
class QuillAndHighlightTemplateTest extends TestCase
{
    /**
     * Test that quill_editor_setup renders getSemanticHTML() sync logic with fallback.
     *
     * @return void
     */
    public function testQuillEditorSetupUsesSemanticHtml(): void
    {
        $this->loadRoutes();
        $view = new AppView(new ServerRequest());
        $output = $view->element('quill_editor_setup', [
            'editorId' => 'post-editor',
            'fieldName' => 'text',
            'initialContent' => '<p>Hello world</p>',
        ]);

        $this->assertStringContainsString('id="post-editor"', $output);
        $this->assertStringContainsString('id="post-editor-toolbar"', $output);
        $this->assertStringContainsString('name="text"', $output);
        $this->assertStringContainsString('value="&lt;p&gt;Hello world&lt;/p&gt;"', $output);
        $this->assertStringContainsString('data-quill-editor="true"', $output);
        $this->assertStringNotContainsString('<script', $output);

        $scriptBlock = $view->fetch('script');
        $this->assertStringContainsString('admin/quill-setup.js', $scriptBlock);

        $quillJs = (string)file_get_contents(WWW_ROOT . 'js' . DS . 'admin' . DS . 'quill-setup.js');
        $this->assertStringContainsString("typeof quill.getSemanticHTML === 'function'", $quillJs);
        $this->assertStringContainsString('return quill.getSemanticHTML();', $quillJs);
        $this->assertStringContainsString('return quill.root.innerHTML;', $quillJs);
        $this->assertStringContainsString('hiddenInput.value = getEditorHtml();', $quillJs);
        $this->assertStringNotContainsString('hiddenInput.value = quill.root.innerHTML;', $quillJs);
    }

    /**
     * Test that public-facing lists.css hides legacy .ql-ui elements and styles code blocks.
     *
     * @return void
     */
    public function testPublicListsCssHidesQuillUiChrome(): void
    {
        $cssPath = WWW_ROOT . 'css' . DS . 'public-facing' . DS . 'lists.css';
        $this->assertFileExists($cssPath);

        $css = (string)file_get_contents($cssPath);
        $this->assertMatchesRegularExpression('/\.ql-ui\s*\{[^}]*display:\s*none\s*!important;/s', $css);
        $this->assertStringContainsString('.ql-code-block-container', $css);
        $this->assertStringContainsString('pre code.hljs', $css);
    }

    /**
     * Test that public layout initializes Highlight.js on DOMContentLoaded for semantic and legacy blocks.
     *
     * @return void
     */
    public function testPublicLayoutInitializesHighlightJs(): void
    {
        $layoutPath = ROOT . DS . 'templates' . DS . 'layout' . DS . 'public.php';
        $this->assertFileExists($layoutPath);

        $layout = (string)file_get_contents($layoutPath);
        $this->assertStringContainsString('highlight.min.js', $layout);
        $this->assertStringContainsString('public-facing/site.js', $layout);
        $this->assertDoesNotMatchRegularExpression('/<script(?:\s[^>]*)?>\s*(?!<\/script>)\S/', $layout);

        $siteJsPath = WWW_ROOT . 'js' . DS . 'public-facing' . DS . 'site.js';
        $this->assertFileExists($siteJsPath);

        $siteJs = (string)file_get_contents($siteJsPath);
        $this->assertMatchesRegularExpression(
            '/DOMContentLoaded.*?typeof hljs !== \'undefined\'.*?hljs\.highlightAll\(\);/s',
            $siteJs,
        );
        $this->assertStringContainsString("document.querySelectorAll('.content-dark .ql-code-block')", $siteJs);
        $this->assertStringContainsString('hljs.highlightElement(el);', $siteJs);
    }
}
