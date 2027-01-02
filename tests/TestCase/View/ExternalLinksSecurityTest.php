<?php
declare(strict_types=1);

namespace App\Test\TestCase\View;

use App\Model\Entity\Project;
use App\Model\Entity\User;
use App\View\AppView;
use Cake\Collection\Collection;
use Cake\Datasource\Paging\PaginatedResultSet;
use Cake\Http\ServerRequest;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Verifies external links opened in a new tab include rel="noopener noreferrer"
 * and that the footer HTML5 UP link uses HTTPS.
 */
class ExternalLinksSecurityTest extends TestCase
{
    /**
     * Load fallback routes so HtmlHelper/PaginatorHelper can build URLs without booting the full app.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Router::reload();
        Router::createRouteBuilder('/')->fallbacks();
    }

    /**
     * Build a sample Project entity with external live_url and github_url values.
     *
     * @return \App\Model\Entity\Project
     */
    private function createSampleProject(): Project
    {
        return new Project([
            'id' => 1,
            'title' => 'Portfolio App',
            'slug' => 'portfolio-app',
            'overview' => '<h2>Overview</h2><p>Sample project summary.</p>',
            'live_url' => 'https://example.com/demo',
            'github_url' => 'https://github.com/example/portfolio-app',
            'status' => 'completed',
            'start_date' => new Date('2025-01-01'),
            'created' => new DateTime('2025-01-01 00:00:00'),
            'modified' => new DateTime('2025-01-02 00:00:00'),
            'user' => new User(['id' => 1, 'name' => 'Callum']),
            'project_photos' => [],
            'posts' => [],
        ]);
    }

    /**
     * Create an AppView configured with a Projects request context and no layout.
     *
     * @param string $action Controller action name for routing context.
     * @return \App\View\AppView
     */
    private function createView(string $action = 'index'): AppView
    {
        $request = new ServerRequest([
            'params' => [
                'controller' => 'Projects',
                'action' => $action,
                'plugin' => null,
            ],
        ]);
        Router::setRequest($request);

        $view = new AppView($request);
        $view->disableAutoLayout();

        return $view;
    }

    /**
     * Assert every anchor with target="_blank" in the rendered HTML has rel containing
     * both "noopener" and "noreferrer", and at least the expected number of such links exist.
     *
     * @param string $html Rendered template HTML.
     * @param int $expectedCount Minimum number of target="_blank" anchors expected.
     * @return void
     */
    private function assertAllBlankTargetLinksHaveSafeRel(string $html, int $expectedCount): void
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $links = $xpath->query('//a[@target="_blank"]');

        $this->assertNotFalse($links);
        $this->assertGreaterThanOrEqual(
            $expectedCount,
            $links->length,
            sprintf('Expected at least %d target="_blank" links, found %d.', $expectedCount, $links->length),
        );

        foreach ($links as $link) {
            $this->assertInstanceOf(DOMElement::class, $link);
            $relTokens = preg_split('/\s+/', trim($link->getAttribute('rel'))) ?: [];
            $href = $link->getAttribute('href');

            $this->assertContains(
                'noopener',
                $relTokens,
                sprintf('Link "%s" with target="_blank" is missing "noopener" in rel.', $href),
            );
            $this->assertContains(
                'noreferrer',
                $relTokens,
                sprintf('Link "%s" with target="_blank" is missing "noreferrer" in rel.', $href),
            );
        }
    }

    /**
     * Test that Projects/public_list external links include rel="noopener noreferrer".
     *
     * @return void
     */
    public function testPublicListExternalLinksHaveNoopenerNoreferrer(): void
    {
        $project = $this->createSampleProject();
        $paginated = new PaginatedResultSet(new Collection([$project]), [
            'alias' => 'Projects',
            'count' => 1,
            'totalCount' => 1,
            'pageCount' => 1,
            'currentPage' => 1,
            'perPage' => 20,
            'start' => 1,
            'end' => 1,
            'hasPrevPage' => false,
            'hasNextPage' => false,
        ]);

        $view = $this->createView('publicList');
        $view->Paginator->setPaginated($paginated);
        $view->set([
            'projects' => $paginated,
            'projectsContent' => ['title' => 'Projects', 'intro' => 'My work'],
        ]);

        $html = $view->render('Projects/public_list');

        $this->assertAllBlankTargetLinksHaveSafeRel($html, 2);
    }

    /**
     * Test that Projects/public_view external links include rel="noopener noreferrer".
     *
     * @return void
     */
    public function testPublicViewExternalLinksHaveNoopenerNoreferrer(): void
    {
        $view = $this->createView('publicView');
        $view->set([
            'project' => $this->createSampleProject(),
        ]);

        $html = $view->render('Projects/public_view');

        $this->assertAllBlankTargetLinksHaveSafeRel($html, 2);
    }

    /**
     * Test that Projects/index external links include rel="noopener noreferrer".
     *
     * @return void
     */
    public function testProjectsIndexExternalLinksHaveNoopenerNoreferrer(): void
    {
        $project = $this->createSampleProject();
        $paginated = new PaginatedResultSet(new Collection([$project]), [
            'alias' => 'Projects',
            'count' => 1,
            'totalCount' => 1,
            'pageCount' => 1,
            'currentPage' => 1,
            'perPage' => 20,
            'start' => 1,
            'end' => 1,
            'hasPrevPage' => false,
            'hasNextPage' => false,
        ]);

        $view = $this->createView('index');
        $view->Paginator->setPaginated($paginated);
        $view->set([
            'projects' => $paginated,
        ]);

        $html = $view->render('Projects/index');

        $this->assertAllBlankTargetLinksHaveSafeRel($html, 2);
    }

    /**
     * Test that cell/FooterLinks/display uses HTTPS for HTML5 UP and safe rel on all target="_blank" links.
     *
     * @return void
     */
    public function testFooterLinksUseHttpsAndNoopenerNoreferrer(): void
    {
        $view = $this->createView('index');
        $view->set([
            'footerContents' => [
                'GitHub' => 'https://github.com/example',
                'LinkedIn' => 'https://linkedin.com/in/example',
                'Email' => 'hello@example.com',
                'copyright' => 'Callum',
            ],
        ]);

        $html = $view->render('cell/FooterLinks/display');

        $this->assertAllBlankTargetLinksHaveSafeRel($html, 3);
        $this->assertStringNotContainsString('http://html5up.net', $html);

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $html5upLinks = $xpath->query('//a[@href="https://html5up.net"]');

        $this->assertNotFalse($html5upLinks);
        $this->assertSame(1, $html5upLinks->length, 'Expected HTML5 UP footer link to use https://html5up.net.');
    }
}
