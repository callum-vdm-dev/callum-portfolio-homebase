<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Integration tests verifying nested contains in admin ProjectsController::view()
 * and UsersController::view().
 */
class AdminViewNestedContainTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();

        $connection = ConnectionManager::get('test');

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS users (' .
            'id INTEGER PRIMARY KEY AUTOINCREMENT, ' .
            'name VARCHAR(255) NOT NULL, ' .
            'email VARCHAR(255) NOT NULL, ' .
            'password VARCHAR(255) NOT NULL, ' .
            'role VARCHAR(50) NOT NULL, ' .
            'created DATETIME DEFAULT NULL, ' .
            'modified DATETIME DEFAULT NULL' .
            ')',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS projects (' .
            'id INTEGER PRIMARY KEY AUTOINCREMENT, ' .
            'user_id INTEGER DEFAULT NULL, ' .
            'title VARCHAR(255) NOT NULL, ' .
            'slug VARCHAR(255) NOT NULL, ' .
            'overview TEXT DEFAULT NULL, ' .
            'status VARCHAR(50) NOT NULL, ' .
            'github_url VARCHAR(255) DEFAULT NULL, ' .
            'live_url VARCHAR(255) DEFAULT NULL, ' .
            'start_date DATE DEFAULT NULL, ' .
            'created DATETIME DEFAULT NULL, ' .
            'modified DATETIME DEFAULT NULL' .
            ')',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS posts (' .
            'id INTEGER PRIMARY KEY AUTOINCREMENT, ' .
            'user_id INTEGER DEFAULT NULL, ' .
            'project_id INTEGER DEFAULT NULL, ' .
            'title VARCHAR(255) NOT NULL, ' .
            'slug VARCHAR(255) NOT NULL, ' .
            'text TEXT DEFAULT NULL, ' .
            'status VARCHAR(50) NOT NULL, ' .
            'created DATETIME DEFAULT NULL, ' .
            'modified DATETIME DEFAULT NULL' .
            ')',
        );

        $connection->execute('DELETE FROM posts');
        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM users');

        TableRegistry::getTableLocator()->clear();

        $connection->execute(
            'INSERT INTO users (id, name, email, password, role, created, modified) VALUES ' .
            "(1, 'Callum Admin', 'callum@example.com', 'secret', 'admin', '2025-01-01 00:00:00', '2025-01-01 00:00:00'), " .
            "(2, 'Post Author', 'author@example.com', 'secret', 'editor', '2025-01-01 00:00:00', '2025-01-01 00:00:00')",
        );

        $connection->execute(
            'INSERT INTO projects (id, user_id, title, slug, overview, status, created, modified) VALUES ' .
            "(1, 1, 'Portfolio Homebase', 'portfolio-homebase', '<p>Overview</p>', 'published', '2025-01-01 00:00:00', '2025-01-01 00:00:00')",
        );

        $connection->execute(
            'INSERT INTO posts (id, user_id, project_id, title, slug, text, status, created, modified) VALUES ' .
            "(1, 2, 1, 'Launch Announcement', 'launch-announcement', '<p>Body</p>', 'published', '2025-01-02 00:00:00', '2025-01-02 00:00:00'), " .
            "(2, 1, 1, 'Admin Update', 'admin-update', '<p>Update</p>', 'published', '2025-01-03 00:00:00', '2025-01-03 00:00:00')",
        );

        $this->session([
            'Auth' => [
                'id' => 1,
                'name' => 'Callum Admin',
                'email' => 'callum@example.com',
                'role' => 'admin',
            ],
        ]);
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $connection = ConnectionManager::get('test');
        $connection->execute('DELETE FROM posts');
        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM users');

        parent::tearDown();
    }

    /**
     * Verify admin project view renders the related post author's name linked to their user view.
     *
     * @return void
     */
    public function testProjectViewRendersRelatedPostAuthor(): void
    {
        $this->get('/admin/projects/view/1');

        $this->assertResponseOk();
        $this->assertResponseContains('Launch Announcement');
        $this->assertResponseContains('<a href="/admin/users/view/2">Post Author</a>');
    }

    /**
     * Verify admin user view renders the related post's project title linked to the project view.
     *
     * @return void
     */
    public function testUserViewRendersRelatedPostProject(): void
    {
        $this->get('/admin/users/view/1');

        $this->assertResponseOk();
        $this->assertResponseContains('Admin Update');
        $this->assertResponseContains('<a href="/admin/projects/view/1">Portfolio Homebase</a>');
    }
}
