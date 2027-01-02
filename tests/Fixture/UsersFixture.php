<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * UsersFixture
 */
class UsersFixture extends TestFixture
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
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'password' => '$2y$10$j1J6cDrZFW7WLVuIB/Q6B.gvRI3uHVOO3j1oKxgBcBjAlfwOJvqZW',
                'role' => 'admin',
                'created' => '2025-06-14 08:20:27',
                'modified' => '2025-06-14 08:20:27',
            ],
        ];
        parent::init();
    }
}
