<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * PostsFixture
 */
class PostsFixture extends TestFixture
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
                'title' => 'Building My Portfolio',
                'slug' => 'building-my-portfolio',
                'text' => 'An overview of how I designed and built my personal portfolio site.',
                'created' => '2025-06-14 08:19:38',
                'modified' => '2025-06-14 08:19:38',
                'status' => 'published',
                'project_id' => 1,
                'user_id' => 1,
            ],
        ];
        parent::init();
    }
}
