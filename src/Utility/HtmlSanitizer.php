<?php
declare(strict_types=1);

namespace App\Utility;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Utility for sanitizing rich-text HTML (e.g. Quill + KaTeX output) and URLs.
 *
 * Uses PHP's built-in DOMDocument with an explicit allowlist of safe elements,
 * attributes, URL schemes, and inline CSS properties so untrusted markup cannot
 * execute scripts or inject unsafe URIs.
 */
class HtmlSanitizer
{
    /**
     * Wrapper element ID used to isolate fragments inside DOMDocument.
     */
    private const ROOT_ID = '__sanitizer_root__';

    /**
     * Elements whose entire subtree (including inner text) is always removed.
     *
     * @var array<string, true>
     */
    private const DROP_CONTENT_ELEMENTS = [
        'annotation-xml' => true,
        'applet' => true,
        'audio' => true,
        'base' => true,
        'button' => true,
        'canvas' => true,
        'embed' => true,
        'fieldset' => true,
        'form' => true,
        'frame' => true,
        'frameset' => true,
        'head' => true,
        'iframe' => true,
        'input' => true,
        'link' => true,
        'maction' => true,
        'marquee' => true,
        'meta' => true,
        'mglyph' => true,
        'noembed' => true,
        'noframes' => true,
        'noscript' => true,
        'object' => true,
        'optgroup' => true,
        'option' => true,
        'plaintext' => true,
        'portal' => true,
        'script' => true,
        'select' => true,
        'source' => true,
        'style' => true,
        'svg' => true,
        'template' => true,
        'textarea' => true,
        'title' => true,
        'track' => true,
        'video' => true,
        'xmp' => true,
    ];

    /**
     * Allowlisted HTML and KaTeX MathML element names.
     *
     * @var array<string, true>
     */
    private const ALLOWED_TAGS = [
        // Standard HTML & Quill rich-text tags
        'a' => true,
        'abbr' => true,
        'b' => true,
        'blockquote' => true,
        'br' => true,
        'caption' => true,
        'cite' => true,
        'code' => true,
        'col' => true,
        'colgroup' => true,
        'dd' => true,
        'del' => true,
        'div' => true,
        'dl' => true,
        'dt' => true,
        'em' => true,
        'figcaption' => true,
        'figure' => true,
        'h1' => true,
        'h2' => true,
        'h3' => true,
        'h4' => true,
        'h5' => true,
        'h6' => true,
        'hr' => true,
        'i' => true,
        'img' => true,
        'ins' => true,
        'kbd' => true,
        'li' => true,
        'mark' => true,
        'ol' => true,
        'p' => true,
        'pre' => true,
        's' => true,
        'samp' => true,
        'small' => true,
        'span' => true,
        'strong' => true,
        'sub' => true,
        'sup' => true,
        'table' => true,
        'tbody' => true,
        'td' => true,
        'tfoot' => true,
        'th' => true,
        'thead' => true,
        'tr' => true,
        'u' => true,
        'ul' => true,
        'var' => true,

        // Benign MathML tags produced by KaTeX
        'annotation' => true,
        'math' => true,
        'menclose' => true,
        'mfrac' => true,
        'mi' => true,
        'mn' => true,
        'mo' => true,
        'mpadded' => true,
        'mphantom' => true,
        'mroot' => true,
        'mrow' => true,
        'mspace' => true,
        'msqrt' => true,
        'mstyle' => true,
        'msub' => true,
        'msubsup' => true,
        'msup' => true,
        'mtable' => true,
        'mtd' => true,
        'mtext' => true,
        'mtr' => true,
        'munder' => true,
        'munderover' => true,
        'mover' => true,
        'semantics' => true,
    ];

    /**
     * Global safe attributes allowed on any allowlisted element.
     *
     * @var array<string, true>
     */
    private const GLOBAL_ALLOWED_ATTRIBUTES = [
        'aria-hidden' => true,
        'aria-label' => true,
        'class' => true,
        'dir' => true,
        'lang' => true,
        'role' => true,
        'title' => true,
    ];

    /**
     * Tag-specific allowlisted attributes.
     *
     * @var array<string, array<string, true>>
     */
    private const TAG_ALLOWED_ATTRIBUTES = [
        'a' => [
            'href' => true,
            'rel' => true,
            'target' => true,
        ],
        'annotation' => [
            'encoding' => true,
        ],
        'col' => [
            'span' => true,
        ],
        'colgroup' => [
            'span' => true,
        ],
        'img' => [
            'alt' => true,
            'height' => true,
            'loading' => true,
            'src' => true,
            'width' => true,
        ],
        'math' => [
            'display' => true,
            'xmlns' => true,
        ],
        'mfrac' => [
            'linethickness' => true,
        ],
        'mi' => [
            'mathvariant' => true,
        ],
        'mn' => [
            'mathvariant' => true,
        ],
        'mo' => [
            'fence' => true,
            'lspace' => true,
            'mathvariant' => true,
            'rspace' => true,
            'separator' => true,
            'stretchy' => true,
            'symmetric' => true,
        ],
        'mpadded' => [
            'depth' => true,
            'height' => true,
            'lspace' => true,
            'width' => true,
        ],
        'mspace' => [
            'depth' => true,
            'height' => true,
            'width' => true,
        ],
        'mstyle' => [
            'displaystyle' => true,
            'mathvariant' => true,
            'scriptlevel' => true,
        ],
        'mtable' => [
            'columnalign' => true,
            'columnspacing' => true,
            'rowspacing' => true,
        ],
        'mtd' => [
            'columnalign' => true,
            'columnspan' => true,
            'rowspan' => true,
        ],
        'ol' => [
            'start' => true,
            'type' => true,
        ],
        'td' => [
            'colspan' => true,
            'rowspan' => true,
        ],
        'th' => [
            'colspan' => true,
            'rowspan' => true,
            'scope' => true,
        ],
    ];

    /**
     * Inline CSS length properties used by Quill and KaTeX.
     *
     * @var array<string, true>
     */
    private const SAFE_CSS_LENGTH_PROPERTIES = [
        'border-bottom-width' => true,
        'border-top-width' => true,
        'bottom' => true,
        'font-size' => true,
        'height' => true,
        'left' => true,
        'line-height' => true,
        'margin' => true,
        'margin-bottom' => true,
        'margin-left' => true,
        'margin-right' => true,
        'margin-top' => true,
        'max-width' => true,
        'min-width' => true,
        'padding' => true,
        'padding-bottom' => true,
        'padding-left' => true,
        'padding-right' => true,
        'padding-top' => true,
        'right' => true,
        'top' => true,
        'width' => true,
    ];

    /**
     * Validate and return an external http:// or https:// URL, or '' if unsafe/invalid.
     *
     * Rejects non-HTTP(S) schemes (javascript:, data:, vbscript:, ftp:, etc.),
     * protocol-relative URLs, control characters, whitespace, quotes, and angle brackets.
     *
     * @param string|null $url Raw URL string.
     * @return string Safe http(s) URL or empty string.
     */
    public static function sanitizeUrl(?string $url): string
    {
        if ($url === null) {
            return '';
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        // Reject control chars, spaces, quotes, angle brackets, and backticks
        if (preg_match('/[\x00-\x20\x7F"\'<>`]/', $trimmed) === 1) {
            return '';
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts)) {
            return '';
        }

        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = (string)($parts['host'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return '';
        }

        return $trimmed;
    }

    /**
     * Check whether a string is a valid http:// or https:// URL.
     *
     * @param string|null $url Raw URL string.
     * @return bool
     */
    public static function isValidHttpUrl(?string $url): bool
    {
        return self::sanitizeUrl($url) !== '';
    }

    /**
     * Sanitize rich-text HTML using PHP's DOMDocument with an explicit allowlist.
     *
     * Preserves legitimate Quill and KaTeX markup while stripping dangerous tags,
     * event handler attributes (on*), and unsafe URI schemes.
     *
     * @param string|null $html Raw HTML fragment.
     * @return string Sanitized UTF-8 HTML fragment.
     */
    public static function sanitizeHtml(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $cleanInput = str_replace("\0", '', $html);
        if ($cleanInput === '') {
            return '';
        }

        $wrapped = '<!DOCTYPE html><html><head>'
            . '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            . '</head><body>'
            . '<div id="' . self::ROOT_ID . '">' . $cleanInput . '</div>'
            . '</body></html>';

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previousUseErrors = libxml_use_internal_errors(true);

        try {
            $dom->loadHTML($wrapped, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousUseErrors);
        }

        $root = $dom->getElementById(self::ROOT_ID);
        if (!$root instanceof DOMElement) {
            return '';
        }

        self::sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= (string)$dom->saveHTML($child);
        }

        return $output;
    }

    /**
     * Recursively sanitize all child nodes of a parent DOM node.
     *
     * @param \DOMNode $parent Parent node whose children will be sanitized.
     * @return void
     */
    private static function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            self::sanitizeNode($child);
        }
    }

    /**
     * Sanitize a single DOM node in place.
     *
     * @param \DOMNode $node Node to inspect and sanitize.
     * @return void
     */
    private static function sanitizeNode(DOMNode $node): void
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return;
        }

        $parent = $node->parentNode;
        if ($parent === null) {
            return;
        }

        // Remove comments, processing instructions, CDATA, etc.
        if (!$node instanceof DOMElement) {
            $parent->removeChild($node);

            return;
        }

        $tag = strtolower($node->nodeName);

        if (isset(self::DROP_CONTENT_ELEMENTS[$tag])) {
            $parent->removeChild($node);

            return;
        }

        if (!isset(self::ALLOWED_TAGS[$tag])) {
            // Unwrap unknown non-dangerous tags after sanitizing their children
            self::sanitizeChildren($node);
            while ($node->firstChild !== null) {
                $parent->insertBefore($node->firstChild, $node);
            }
            $parent->removeChild($node);

            return;
        }

        self::sanitizeAttributes($node, $tag);

        if ($tag === 'annotation') {
            // KaTeX <annotation> elements should contain plain text only
            self::stripChildElements($node);

            return;
        }

        self::sanitizeChildren($node);
    }

    /**
     * Strip all non-text child nodes from a node (e.g. inside MathML <annotation>).
     *
     * @param \DOMElement $element Element to restrict to text nodes.
     * @return void
     */
    private static function stripChildElements(DOMElement $element): void
    {
        $children = [];
        foreach ($element->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType !== XML_TEXT_NODE) {
                $element->removeChild($child);
            }
        }
    }

    /**
     * Sanitize attributes on an allowlisted element.
     *
     * @param \DOMElement $element Element to clean.
     * @param string $tag Lowercase element tag name.
     * @return void
     */
    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $attrs = [];
        foreach ($element->attributes as $attr) {
            $attrs[$attr->name] = $attr->value;
        }

        $tagAllowed = self::TAG_ALLOWED_ATTRIBUTES[$tag] ?? [];

        foreach ($attrs as $rawName => $rawValue) {
            $name = strtolower($rawName);

            // Always block event handlers and dangerous URI/form attributes
            if (
                str_starts_with($name, 'on')
                || in_array(
                    $name,
                    ['action', 'background', 'dynsrc', 'formaction', 'lowsrc', 'srcdoc', 'srcset', 'xlink:href'],
                    true,
                )
            ) {
                $element->removeAttribute($rawName);
                continue;
            }

            $isDataAttr = preg_match('/^data-[a-z0-9][a-z0-9_-]*$/', $name) === 1;
            $isAllowed = isset(self::GLOBAL_ALLOWED_ATTRIBUTES[$name])
                || isset($tagAllowed[$name])
                || $isDataAttr
                || $name === 'style';

            if (!$isAllowed) {
                $element->removeAttribute($rawName);
                continue;
            }

            $sanitizedValue = self::sanitizeAttributeValue($tag, $name, $rawValue);
            if ($sanitizedValue === null) {
                $element->removeAttribute($rawName);
                continue;
            }

            if ($sanitizedValue !== $rawValue || $rawName !== $name) {
                $element->removeAttribute($rawName);
                $element->setAttribute($name, $sanitizedValue);
            }
        }
    }

    /**
     * Validate or sanitize an individual attribute value.
     *
     * Returns null when the attribute must be removed.
     *
     * @param string $tag Lowercase element tag name.
     * @param string $name Lowercase attribute name.
     * @param string $value Raw attribute value.
     * @return string|null Sanitized attribute value, or null to drop the attribute.
     */
    private static function sanitizeAttributeValue(string $tag, string $name, string $value): ?string
    {
        if ($name === 'href' && $tag === 'a') {
            $safe = self::sanitizeHref($value);

            return $safe !== '' ? $safe : null;
        }

        if ($name === 'src' && $tag === 'img') {
            $safe = self::sanitizeImgSrc($value);

            return $safe !== '' ? $safe : null;
        }

        if ($name === 'style') {
            $safe = self::sanitizeStyle($value);

            return $safe !== '' ? $safe : null;
        }

        if ($name === 'target') {
            $normalized = strtolower(trim($value));

            return in_array($normalized, ['_blank', '_self', '_parent', '_top'], true) ? $normalized : null;
        }

        if ($name === 'dir') {
            $normalized = strtolower(trim($value));

            return in_array($normalized, ['ltr', 'rtl', 'auto'], true) ? $normalized : null;
        }

        if ($name === 'aria-hidden') {
            $normalized = strtolower(trim($value));

            return in_array($normalized, ['true', 'false'], true) ? $normalized : null;
        }

        if ($name === 'xmlns') {
            $trimmed = trim($value);

            return $trimmed === 'http://www.w3.org/1998/Math/MathML' ? $trimmed : null;
        }

        if ($name === 'loading') {
            $normalized = strtolower(trim($value));

            return in_array($normalized, ['eager', 'lazy'], true) ? $normalized : null;
        }

        if (in_array($name, ['colspan', 'columnspan', 'rowspan', 'span', 'start'], true)) {
            $trimmed = trim($value);

            return preg_match('/^\d{1,4}$/', $trimmed) === 1 ? $trimmed : null;
        }

        if ($name === 'encoding') {
            $trimmed = trim($value);

            return preg_match('/^[a-z0-9.+_-]+\/[a-z0-9.+_-]+$/i', $trimmed) === 1 ? $trimmed : null;
        }

        return $value;
    }

    /**
     * Sanitize an <a href="..."> value.
     *
     * Allows http(s)://, mailto:, single-slash relative paths, ./ and ../ paths,
     * and #fragment anchors. Rejects javascript:, vbscript:, data:, protocol-relative //, etc.
     *
     * @param string $href Raw href attribute value.
     * @return string Safe href or empty string.
     */
    private static function sanitizeHref(string $href): string
    {
        $trimmed = trim($href);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F"\'<>`]/', $trimmed) === 1) {
            return '';
        }

        if (str_starts_with($trimmed, '#')) {
            return $trimmed;
        }

        if (
            (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//'))
            || str_starts_with($trimmed, './')
            || str_starts_with($trimmed, '../')
        ) {
            return $trimmed;
        }

        if (str_starts_with(strtolower($trimmed), 'mailto:')) {
            $remainder = substr($trimmed, 7);
            $emailPart = explode('?', $remainder, 2)[0];
            if ($emailPart !== '' && filter_var($emailPart, FILTER_VALIDATE_EMAIL) !== false) {
                return 'mailto:' . $remainder;
            }

            return '';
        }

        return self::sanitizeUrl($trimmed);
    }

    /**
     * Sanitize an <img src="..."> value.
     *
     * Allows http(s)://, single-slash/relative paths (e.g. /uploads/...), and
     * base64-encoded raster images (png, jpeg, jpg, gif, webp). Explicitly blocks
     * SVG data URIs, HTML data URIs, javascript:, and protocol-relative URLs.
     *
     * @param string $src Raw src attribute value.
     * @return string Safe src or empty string.
     */
    private static function sanitizeImgSrc(string $src): string
    {
        $trimmed = trim($src);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F"\'<>`]/', $trimmed) === 1) {
            return '';
        }

        if (
            (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//'))
            || str_starts_with($trimmed, './')
            || str_starts_with($trimmed, '../')
        ) {
            return $trimmed;
        }

        if (preg_match('/^data:image\/(png|jpeg|jpg|gif|webp);base64,[A-Za-z0-9+\/=]+$/i', $trimmed) === 1) {
            return $trimmed;
        }

        return self::sanitizeUrl($trimmed);
    }

    /**
     * Sanitize an inline style attribute to allow only safe Quill and KaTeX CSS rules.
     *
     * @param string $style Raw style attribute value.
     * @return string Sanitized CSS declaration list, or empty string.
     */
    private static function sanitizeStyle(string $style): string
    {
        if (
            preg_match('/url\s*\(|expression\s*\(|javascript:|vbscript:|behavior\s*:|@import|\/\*|\\\\/i', $style) === 1
        ) {
            return '';
        }

        $safeDeclarations = [];
        $declarations = explode(';', $style);

        foreach ($declarations as $declaration) {
            $declaration = trim($declaration);
            if ($declaration === '' || !str_contains($declaration, ':')) {
                continue;
            }

            [$rawProperty, $rawValue] = explode(':', $declaration, 2);
            $property = strtolower(trim($rawProperty));
            $value = trim($rawValue);

            if ($property === '' || $value === '' || preg_match('/["\'<>`\\\\]/', $value) === 1) {
                continue;
            }

            if (self::isSafeCssDeclaration($property, $value)) {
                $safeDeclarations[] = $property . ':' . $value;
            }
        }

        return implode(';', $safeDeclarations);
    }

    /**
     * Check whether an individual CSS property/value pair is safe to keep.
     *
     * @param string $property Lowercase CSS property name.
     * @param string $value Trimmed CSS value.
     * @return bool
     */
    private static function isSafeCssDeclaration(string $property, string $value): bool
    {
        if ($property === 'color' || $property === 'background-color') {
            return preg_match(
                '/^(?:#[0-9a-f]{3,8}|(?:rgb|rgba|hsl|hsla)\(\s*[\d.,%\s]+\s*\)|[a-z]{3,20})$/i',
                $value,
            ) === 1;
        }

        if ($property === 'text-align') {
            return in_array(strtolower($value), ['left', 'right', 'center', 'justify', 'start', 'end'], true);
        }

        if ($property === 'vertical-align') {
            return in_array(
                strtolower($value),
                ['baseline', 'sub', 'super', 'top', 'text-top', 'middle', 'bottom', 'text-bottom'],
                true,
            ) || preg_match('/^-?\d*\.?\d+(?:em|rem|px|%|ex|ch|pt)$/', $value) === 1;
        }

        if (isset(self::SAFE_CSS_LENGTH_PROPERTIES[$property])) {
            return preg_match(
                '/^(?:(?:0|-?\d*\.?\d+(?:em|rem|px|%|ex|ch|pt|cm|mm)|auto)(?:\s+|$)){1,4}$/',
                $value,
            ) === 1;
        }

        return false;
    }
}
