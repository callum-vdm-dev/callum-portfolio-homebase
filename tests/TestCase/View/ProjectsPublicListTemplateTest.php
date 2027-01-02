<?php
declare(strict_types=1);

namespace App\Test\TestCase\View;

use App\Model\Entity\Project;
use App\Model\Entity\User;
use App\View\AppView;
use Cake\Datasource\Paging\PaginatedResultSet;
use Cake\Http\ServerRequest;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\ResultSet;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Tests for templates/Projects/public_list.php
 */
class ProjectsPublicListTemplateTest extends TestCase
{
    /**
     * Ensure Live Demo and GitHub links in card-footer sit above .stretched-link.
     *
     * @return void
     */
    public function testCardFooterActionButtonsSitAboveStretchedLink(): void
    {
        Router::reload();
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/projects/{slug}', ['controller' => 'Projects', 'action' => 'publicView'])
            ->setPass(['slug']);

        $request = new ServerRequest([
            'url' => '/projects',
            'params' => [
                'plugin' => null,
                'controller' => 'Projects',
                'action' => 'publicList',
            ],
        ]);
        Router::setRequest($request);

        $projects = [
            new Project([
                'title' => 'Portfolio Homebase',
                'slug' => 'portfolio-homebase',
                'status' => 'completed',
                'start_date' => new Date('2025-01-01'),
                'modified' => new DateTime('2025-02-01 12:00:00'),
                'user' => new User(['name' => 'Callum']),
                'overview' => '## Overview' . "\n" . 'A CakePHP portfolio application.',
                'live_url' => 'https://example.com/demo',
                'github_url' => 'https://github.com/cal-codes/callum-portfolio-homebase',
            ]),
        ];

        $view = new AppView($request);
        $view->disableAutoLayout();
        $view->setTemplatePath('Projects');
        $view->Paginator->setPaginated(new PaginatedResultSet(new ResultSet($projects), [
            'count' => 1,
            'totalCount' => 1,
            'pageCount' => 1,
            'currentPage' => 1,
            'perPage' => 10,
            'hasPrevPage' => false,
            'hasNextPage' => false,
        ]));
        $view->set([
            'projects' => $projects,
            'projectsContent' => [],
        ]);

        $html = $view->render('public_list');

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        $stretchedLinks = $xpath->query("//a[contains(concat(' ', normalize-space(@class), ' '), ' stretched-link ')]");
        $this->assertSame(1, $stretchedLinks->length, 'Card title should still render a .stretched-link');

        $footerLinks = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' card-footer ')]//a");
        $this->assertSame(2, $footerLinks->length, 'Both Live Demo and GitHub links should render in .card-footer');

        $labels = [];
        foreach ($footerLinks as $link) {
            $this->assertInstanceOf(DOMElement::class, $link);
            $labels[] = trim($link->textContent);

            $classes = preg_split('/\s+/', trim($link->getAttribute('class'))) ?: [];
            $this->assertContains(
                'position-relative',
                $classes,
                'Footer button link must have position-relative so z-index applies above .stretched-link',
            );

            $style = $link->getAttribute('style');
            $this->assertMatchesRegularExpression(
                '/z-index\s*:\s*([2-9]|[1-9]\d+)/i',
                $style,
                'Footer button link must have z-index >= 2 to sit above .stretched-link (z-index: 1)',
            );
        }

        $this->assertSame(['Live Demo', 'GitHub'], $labels);
    }
}
