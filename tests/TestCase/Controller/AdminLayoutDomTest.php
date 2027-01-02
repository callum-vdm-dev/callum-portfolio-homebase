<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use DOMDocument;
use DOMXPath;

/**
 * Verifies the rendered DOM structure of the admin layout and dashboard.
 */
class AdminLayoutDomTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Tests that GET /admin renders a single #layoutSidenav_content, a single <main>,
     * a properly nested sidebar footer inside #sidenavAccordion/#layoutSidenav_nav,
     * and the authenticated user's name instead of the hardcoded placeholder.
     *
     * @return void
     */
    public function testAdminDashboardHasValidLayoutDomAndSidebarUser(): void
    {
        $this->session([
            'Auth' => [
                'id' => 1,
                'name' => 'Callum Admin',
                'email' => 'callum@example.com',
                'role' => 'admin',
            ],
        ]);

        $this->get('/admin');
        $this->assertResponseOk();

        $body = (string)$this->_response->getBody();
        $xpath = $this->createXPath($body);

        $this->assertSame(
            1,
            $xpath->query('//*[@id="layoutSidenav_content"]')->length,
            'Expected exactly one #layoutSidenav_content element.',
        );
        $this->assertSame(
            1,
            $xpath->query('//main')->length,
            'Expected exactly one <main> element.',
        );
        $this->assertSame(
            1,
            $xpath->query('//div[@id="layoutSidenav"]/div[@id="layoutSidenav_content"]/main')->length,
            'Expected <main> to be nested directly inside #layoutSidenav > #layoutSidenav_content.',
        );

        $footerNodes = $xpath->query(
            '//div[@id="layoutSidenav"]/div[@id="layoutSidenav_nav"]'
            . '/nav[@id="sidenavAccordion"]/div[contains(@class, "sb-sidenav-footer")]',
        );
        $this->assertSame(
            1,
            $footerNodes->length,
            'Expected .sb-sidenav-footer to be nested inside #layoutSidenav_nav > #sidenavAccordion.',
        );

        $footerText = $footerNodes->item(0)?->textContent ?? '';
        $this->assertStringContainsString('Callum Admin', $footerText);
        $this->assertStringNotContainsString('Start Bootstrap', $footerText);
        $this->assertStringNotContainsString('Start Bootstrap', $body);
    }

    /**
     * Tests that the sidebar footer falls back to "Admin" when the identity name is empty.
     *
     * @return void
     */
    public function testAdminSidebarFooterFallsBackWhenIdentityNameIsEmpty(): void
    {
        $this->session([
            'Auth' => [
                'id' => 2,
                'name' => '',
                'email' => 'admin@example.com',
                'role' => 'admin',
            ],
        ]);

        $this->get('/admin');
        $this->assertResponseOk();

        $body = (string)$this->_response->getBody();
        $xpath = $this->createXPath($body);

        $footerNodes = $xpath->query(
            '//div[@id="layoutSidenav_nav"]/nav[@id="sidenavAccordion"]/div[contains(@class, "sb-sidenav-footer")]',
        );
        $this->assertSame(1, $footerNodes->length);

        $footerText = $footerNodes->item(0)?->textContent ?? '';
        $this->assertStringContainsString('Admin', $footerText);
        $this->assertStringNotContainsString('Start Bootstrap', $footerText);
    }

    /**
     * Parses an HTML string into a DOMXPath instance.
     *
     * @param string $html Rendered HTML response body.
     * @return \DOMXPath
     */
    private function createXPath(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($dom);
    }
}
