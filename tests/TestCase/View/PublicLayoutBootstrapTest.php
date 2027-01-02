<?php
declare(strict_types=1);

namespace App\Test\TestCase\View;

use App\View\AppView;
use Cake\TestSuite\TestCase;
use Cake\View\Cell;

/**
 * Verifies the public layout loads matching Bootstrap 5.2.3 CSS/JS assets
 * and uses Bootstrap 5 accessibility utility classes.
 */
class PublicLayoutBootstrapTest extends TestCase
{
    /**
     * Render the public layout without hitting the database for footer cell data.
     *
     * @return string
     */
    private function renderPublicLayout(): string
    {
        $view = new class extends AppView {
            /**
             * @inheritDoc
             */
            public function cell(string $cell, array $data = [], array $options = []): Cell
            {
                return new class ($this->getRequest(), $this->getResponse()) extends Cell {
                    /**
                     * @inheritDoc
                     */
                    public function render(?string $template = null): string
                    {
                        return '';
                    }
                };
            }
        };

        $view->setLayout('public');

        return $view->renderLayout('<main>Test content</main>', 'public');
    }

    /**
     * Public layout should load Bootstrap 5.2.3 CSS matching Bootstrap 5.2.3 JS
     * and must not load Bootstrap 4.3.1 CSS.
     *
     * @return void
     */
    public function testPublicLayoutLoadsBootstrap523CssAndJs(): void
    {
        $html = $this->renderPublicLayout();

        $this->assertStringContainsString(
            'https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css',
            $html,
        );
        $this->assertStringContainsString(
            'integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65"',
            $html,
        );
        $this->assertStringContainsString(
            'https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js',
            $html,
        );
        $this->assertStringContainsString(
            'integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4"',
            $html,
        );
        $this->assertStringNotContainsString(
            'bootstrap@4.3.1',
            $html,
        );
    }

    /**
     * Public layout should use Bootstrap 5 .visually-hidden instead of removed .sr-only.
     *
     * @return void
     */
    public function testPublicLayoutUsesVisuallyHiddenInsteadOfSrOnly(): void
    {
        $html = $this->renderPublicLayout();

        $this->assertStringContainsString('<span class="visually-hidden">Toggle navigation</span>', $html);
        $this->assertStringNotContainsString('sr-only', $html);
    }
}
