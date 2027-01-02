<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ProjectsFixture
 */
class ProjectsFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            [
                'id' => 1,
                'title' => 'Portfolio Homebase',
                'slug' => 'portfolio-homebase',
                'overview' => 'Personal portfolio and blog platform built with CakePHP.',
                'github_url' => 'https://github.com/example/portfolio-homebase',
                'live_url' => 'https://example.com/portfolio',
                'status' => 'completed',
                'start_date' => '2025-06-14',
                'created' => '2025-06-14 08:20:10',
                'modified' => '2025-06-14 08:20:10',
                'user_id' => 1,
            ],
        ];
        parent::init();
    }
}
