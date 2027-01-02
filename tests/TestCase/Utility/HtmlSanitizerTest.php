<?php
declare(strict_types=1);

namespace App\Test\TestCase\Utility;

use App\Utility\HtmlSanitizer;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Unit tests for {@see \App\Utility\HtmlSanitizer}.
 */
class HtmlSanitizerTest extends TestCase
{
    /**
     * Valid external HTTP(S) URLs.
     *
     * @return array<string, array{string, string}>
     */
    public static function validHttpUrlProvider(): array
    {
        return [
            'https root' => ['https://example.com', 'https://example.com'],
            'http with path' => ['http://example.com/about', 'http://example.com/about'],
            'https with query and fragment' => [
                'https://example.com/path?a=1&b=2#section',
                'https://example.com/path?a=1&b=2#section',
            ],
            'surrounding whitespace trimmed' => ['  https://github.com/cal-codes  ', 'https://github.com/cal-codes'],
            'uppercase scheme allowed' => ['HTTPS://EXAMPLE.COM/page', 'HTTPS://EXAMPLE.COM/page'],
            'port number' => ['http://localhost:8080/demo', 'http://localhost:8080/demo'],
        ];
    }

    /**
     * Unsafe or invalid URLs that sanitizeUrl() must reject.
     *
     * @return array<string, array{string|null}>
     */
    public static function invalidHttpUrlProvider(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
            'whitespace only' => ['   '],
            'javascript scheme' => ['javascript:alert(1)'],
            'uppercase javascript scheme' => ['JAVASCRIPT:alert(1)'],
            'javascript with leading whitespace' => ["  \tjavascript:alert(1)"],
            'vbscript scheme' => ['vbscript:msgbox(1)'],
            'data html uri' => ['data:text/html,<script>alert(1)</script>'],
            'ftp scheme' => ['ftp://example.com/file.zip'],
            'protocol-relative url' => ['//evil.example/path'],
            'relative path' => ['/projects/my-project'],
            'double-quote attribute breakout' => ['https://example.com" onclick="alert(1)'],
            'single-quote attribute breakout' => ["https://example.com'onmouseover=alert(1)"],
            'angle brackets in path' => ['https://example.com/<script>alert(1)</script>'],
            'embedded newline' => ["https://example.com\nhttps://evil.example"],
            'plain text' => ['not a url'],
        ];
    }

    #[DataProvider('validHttpUrlProvider')]
    public function testSanitizeUrlAllowsValidHttpUrls(string $input, string $expected): void
    {
        $this->assertSame($expected, HtmlSanitizer::sanitizeUrl($input));
        $this->assertTrue(HtmlSanitizer::isValidHttpUrl($input));
    }

    #[DataProvider('invalidHttpUrlProvider')]
    public function testSanitizeUrlRejectsUnsafeOrInvalidUrls(?string $input): void
    {
        $this->assertSame('', HtmlSanitizer::sanitizeUrl($input));
        $this->assertFalse(HtmlSanitizer::isValidHttpUrl($input));
    }

    public function testSanitizeHtmlHandlesNullAndEmpty(): void
    {
        $this->assertSame('', HtmlSanitizer::sanitizeHtml(null));
        $this->assertSame('', HtmlSanitizer::sanitizeHtml(''));
    }

    public function testSanitizeHtmlStripsScriptTagsAndContents(): void
    {
        $dirty = '<p>Hello</p><script>alert(1)</script><p>World</p>';
        $clean = HtmlSanitizer::sanitizeHtml($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertSame('<p>Hello</p><p>World</p>', $clean);
    }

    public function testSanitizeHtmlStripsEventHandlersAndUnsafeImageSrc(): void
    {
        $dirty = '<img src=x onerror=alert(1) onclick="evil()" alt="pic">';
        $clean = HtmlSanitizer::sanitizeHtml($dirty);

        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('src="x"', $clean);
        $this->assertStringContainsString('alt="pic"', $clean);
    }

    public function testSanitizeHtmlStripsDangerousAnchorHrefSchemes(): void
    {
        $dirty = '<a href="javascript:alert(1)">click</a>'
            . '<a href="&#106;avascript:alert(2)">entity</a>'
            . '<a href="java&#x09;script:alert(3)">tab</a>'
            . '<a href="vbscript:msgbox(1)">vb</a>'
            . '<a href="data:text/html,<script>alert(4)</script>">data</a>'
            . '<a href="//evil.example">proto-rel</a>';

        $clean = HtmlSanitizer::sanitizeHtml($dirty);

        $this->assertStringNotContainsString('href=', $clean);
        $this->assertStringNotContainsString('javascript:', strtolower($clean));
        $this->assertStringNotContainsString('vbscript:', strtolower($clean));
        $this->assertStringContainsString('<a>click</a>', $clean);
        $this->assertStringContainsString('<a>entity</a>', $clean);
    }

    public function testSanitizeHtmlStripsDangerousElements(): void
    {
        $dirty = '<p>Safe</p>'
            . '<iframe src="https://evil.example">fallback</iframe>'
            . '<object data="evil.swf"></object>'
            . '<embed src="evil.swf">'
            . '<form action="https://evil.example"><input type="text" value="x"></form>'
            . '<style>body { display: none; }</style>'
            . '<svg onload="alert(1)"><script>alert(2)</script></svg>'
            . '<meta http-equiv="refresh" content="0;url=https://evil.example">'
            . '<link rel="stylesheet" href="https://evil.example/a.css">'
            . '<base href="https://evil.example/">';

        $clean = HtmlSanitizer::sanitizeHtml($dirty);

        $this->assertSame('<p>Safe</p>', $clean);
    }

    public function testSanitizeHtmlStripsDangerousInlineStylesAndKeepsSafeOnes(): void
    {
        $dirty = '<span style="color: rgb(230, 0, 0); background: url(javascript:alert(1)); position: fixed;">Hi</span>'
            . '<span style="width: expression(alert(1))">Bad</span>';

        $clean = HtmlSanitizer::sanitizeHtml($dirty);

        $this->assertStringNotContainsString('javascript:', strtolower($clean));
        $this->assertStringNotContainsString('expression', strtolower($clean));
        $this->assertStringNotContainsString('position', strtolower($clean));

        $safeStyle = '<span style="color: rgb(230, 0, 0); background-color: #ffee00;">Colored</span>';
        $cleanSafe = HtmlSanitizer::sanitizeHtml($safeStyle);

        $this->assertStringContainsString('color:rgb(230, 0, 0)', $cleanSafe);
        $this->assertStringContainsString('background-color:#ffee00', $cleanSafe);
    }

    public function testSanitizeHtmlBlocksSvgAndHtmlDataUriImagesButAllowsRasterImages(): void
    {
        $svgImg = '<img src="data:image/svg+xml;base64,PHN2ZyBvbmxvYWQ9YWxlcnQoMSk+PC9zdmc+" alt="svg">';
        $cleanSvg = HtmlSanitizer::sanitizeHtml($svgImg);
        $this->assertStringNotContainsString('src=', $cleanSvg);

        $pngData = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
        $pngImg = '<img src="' . $pngData . '" alt="pixel">';
        $cleanPng = HtmlSanitizer::sanitizeHtml($pngImg);
        $this->assertStringContainsString('src="' . $pngData . '"', $cleanPng);
    }

    public function testSanitizeHtmlPreservesLegitimateQuillMarkupAndUtf8(): void
    {
        $quill = '<h1>Heading 1</h1>'
            . '<h2>Heading 2</h2>'
            . '<p>Hello — café 🚀 <strong>bold</strong>, <em>italic</em>, <u>underline</u>, <s>strike</s>.</p>'
            . '<ul><li>Item 1</li><li>Item 2</li></ul>'
            . '<ol><li>First</li></ol>'
            . '<blockquote><p>A wise quote</p></blockquote>'
            . '<pre class="ql-syntax"><code>echo "hello";</code></pre>'
            . '<p><a href="https://example.com" target="_blank" rel="noopener noreferrer">External</a> '
            . '<a href="mailto:user@example.com">Mail</a> '
            . '<a href="/projects/demo">Relative</a> '
            . '<a href="#about">Anchor</a></p>'
            . '<p><img src="/uploads/pic.png" alt="Upload">'
            . '<img src="https://example.com/pic.jpg" alt="Remote"></p>';

        $clean = HtmlSanitizer::sanitizeHtml($quill);

        $this->assertStringContainsString('<h1>Heading 1</h1>', $clean);
        $this->assertStringContainsString('<h2>Heading 2</h2>', $clean);
        $this->assertStringContainsString('Hello — café 🚀', $clean);
        $this->assertStringContainsString('<strong>bold</strong>', $clean);
        $this->assertStringContainsString('<em>italic</em>', $clean);
        $this->assertStringContainsString('<ul><li>Item 1</li><li>Item 2</li></ul>', $clean);
        $this->assertStringContainsString('<ol><li>First</li></ol>', $clean);
        $this->assertStringContainsString('<blockquote><p>A wise quote</p></blockquote>', $clean);
        $this->assertStringContainsString('<pre class="ql-syntax"><code>echo "hello";</code></pre>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('href="mailto:user@example.com"', $clean);
        $this->assertStringContainsString('href="/projects/demo"', $clean);
        $this->assertStringContainsString('href="#about"', $clean);
        $this->assertStringContainsString('src="/uploads/pic.png"', $clean);
        $this->assertStringContainsString('src="https://example.com/pic.jpg"', $clean);
    }

    public function testSanitizeHtmlPreservesKatexFormulaMarkupAndBlocksMathXss(): void
    {
        $katex = '<p>Formula: '
            . '<span class="ql-formula" data-value="x^2 + y^2">'
            . '<span class="katex">'
            . '<span class="katex-mathml">'
            . '<math xmlns="http://www.w3.org/1998/Math/MathML">'
            . '<semantics>'
            . '<mrow><msup><mi>x</mi><mn>2</mn></msup><mo>+</mo><msup><mi>y</mi><mn>2</mn></msup></mrow>'
            . '<annotation encoding="application/x-tex">x^2 + y^2</annotation>'
            . '</semantics>'
            . '</math>'
            . '</span>'
            . '<span class="katex-html" aria-hidden="true">'
            . '<span class="base">'
            . '<span class="strut" style="height:0.8141em;vertical-align:-0.0833em;"></span>'
            . '</span>'
            . '</span>'
            . '</span>'
            . '</span>'
            . '</p>';

        $clean = HtmlSanitizer::sanitizeHtml($katex);

        $this->assertStringContainsString('class="ql-formula"', $clean);
        $this->assertStringContainsString('data-value="x^2 + y^2"', $clean);
        $this->assertStringContainsString('<math xmlns="http://www.w3.org/1998/Math/MathML">', $clean);
        $this->assertStringContainsString('<msup><mi>x</mi><mn>2</mn></msup>', $clean);
        $this->assertStringContainsString('<annotation encoding="application/x-tex">x^2 + y^2</annotation>', $clean);
        $this->assertStringContainsString('style="height:0.8141em;vertical-align:-0.0833em"', $clean);

        // Verify MathML mXSS vectors are stripped
        $mathXss = '<math><annotation-xml><script>alert(1)</script></annotation-xml>'
            . '<maction actiontype="statusline#http://evil.example" xlink:href="javascript:alert(2)">click</maction>'
            . '<mi onclick="alert(3)">x</mi></math>';
        $cleanMathXss = HtmlSanitizer::sanitizeHtml($mathXss);

        $this->assertStringNotContainsString('<script', $cleanMathXss);
        $this->assertStringNotContainsString('annotation-xml', $cleanMathXss);
        $this->assertStringNotContainsString('maction', $cleanMathXss);
        $this->assertStringNotContainsString('onclick', $cleanMathXss);
        $this->assertStringNotContainsString('javascript:', $cleanMathXss);
    }
}
