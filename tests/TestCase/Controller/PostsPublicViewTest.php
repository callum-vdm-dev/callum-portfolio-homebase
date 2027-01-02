<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Integration tests for PostsController::publicView().
 */
class PostsPublicViewTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Set up minimal test schema and seed a user row.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $connection = ConnectionManager::get('test');

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email VARCHAR(255) NOT NULL,
                password VARCHAR(255) NOT NULL,
                name VARCHAR(255) NOT NULL,
                created DATETIME NULL,
                modified DATETIME NULL
            )',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                text TEXT NULL,
                status VARCHAR(50) NOT NULL DEFAULT "in_progress",
                user_id INTEGER NOT NULL,
                created DATETIME NULL,
                modified DATETIME NULL
            )',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                text TEXT NULL,
                status VARCHAR(50) NOT NULL DEFAULT "draft",
                project_id INTEGER NULL,
                user_id INTEGER NOT NULL,
                created DATETIME NULL,
                modified DATETIME NULL
            )',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS contents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug VARCHAR(255) NOT NULL,
                key_name VARCHAR(255) NOT NULL,
                value TEXT NULL,
                created DATETIME NULL,
                modified DATETIME NULL
            )',
        );

        $connection->execute('DELETE FROM posts');
        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM users');

        $now = '2026-01-01 12:00:00';
        $connection->insert('users', [
            'id' => 1,
            'email' => 'author@example.com',
            'password' => 'hashed-password',
            'name' => 'Test Author',
            'role' => 'admin',
            'created' => $now,
            'modified' => $now,
        ]);
    }

    /**
     * Clean up test rows.
     *
     * @return void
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
     * Published post with no linked project renders HTTP 200 without Related Project.
     *
     * @return void
     */
    public function testPublicViewWithNoProjectRendersWithoutRelatedProject(): void
    {
        $connection = ConnectionManager::get('test');
        $now = '2026-01-01 12:00:00';

        $connection->insert('posts', [
            'id' => 1,
            'title' => 'Standalone Post',
            'slug' => 'standalone-post',
            'text' => '<p>Standalone body</p>',
            'status' => 'published',
            'project_id' => null,
            'user_id' => 1,
            'created' => $now,
            'modified' => $now,
        ]);

        $this->get('/blog/standalone-post');

        $this->assertResponseOk();
        $this->assertResponseContains('Standalone Post');
        $this->assertResponseNotContains('Related Project:');
    }

    /**
     * Published post linked to an archived project renders HTTP 200 and hides the archived project.
     *
     * @return void
     */
    public function testPublicViewHidesArchivedRelatedProject(): void
    {
        $connection = ConnectionManager::get('test');
        $now = '2026-01-01 12:00:00';

        $connection->insert('projects', [
            'id' => 10,
            'title' => 'Secret Archived Project',
            'slug' => 'secret-archived-project',
            'overview' => '<p>Archived details</p>',
            'status' => 'archived',
            'user_id' => 1,
            'created' => $now,
            'modified' => $now,
        ]);

        $connection->insert('posts', [
            'id' => 2,
            'title' => 'Post About Archived Work',
            'slug' => 'post-about-archived-work',
            'text' => '<p>Published body</p>',
            'status' => 'published',
            'project_id' => 10,
            'user_id' => 1,
            'created' => $now,
            'modified' => $now,
        ]);

        $this->get('/blog/post-about-archived-work');

        $this->assertResponseOk();
        $this->assertResponseContains('Post About Archived Work');
        $this->assertResponseNotContains('Related Project:');
        $this->assertResponseNotContains('Secret Archived Project');
        $this->assertResponseNotContains('/projects/secret-archived-project');
    }

    /**
     * Published post linked to an active project renders HTTP 200 and displays the project link.
     *
     * @return void
     */
    public function testPublicViewShowsActiveRelatedProject(): void
    {
        $connection = ConnectionManager::get('test');
        $now = '2026-01-01 12:00:00';

        $connection->insert('projects', [
            'id' => 20,
            'title' => 'Public Portfolio Project',
            'slug' => 'public-portfolio-project',
            'overview' => '<p>Active details</p>',
            'status' => 'completed',
            'user_id' => 1,
            'created' => $now,
            'modified' => $now,
        ]);

        $connection->insert('posts', [
            'id' => 3,
            'title' => 'Post About Active Work',
            'slug' => 'post-about-active-work',
            'text' => '<p>Published body</p>',
            'status' => 'published',
            'project_id' => 20,
            'user_id' => 1,
            'created' => $now,
            'modified' => $now,
        ]);

        $this->get('/blog/post-about-active-work');

        $this->assertResponseOk();
        $this->assertResponseContains('Post About Active Work');
        $this->assertResponseContains('Related Project:');
        $this->assertResponseContains('Public Portfolio Project');
        $this->assertResponseContains('/projects/public-portfolio-project');
    }

    /**
     * Draft post returns HTTP 404 on public view.
     *
     * @return void
     */
    public function testPublicViewDraftPostReturnsNotFound(): void
    {
        $connection = ConnectionManager::get('test');
        $now = '2026-01-01 12:00:00';

        $connection->insert('posts', [
            'id' => 4,
            'title' => 'Hidden Draft Post',
            'slug' => 'hidden-draft-post',
            'text' => '<p>Draft body</p>',
            'status' => 'draft',
            'project_id' => null,
            'user_id' => 1,
            'created' => $now,
            'modified' => $now,
        ]);

        $this->get('/blog/hidden-draft-post');

        $this->assertResponseCode(404);
    }
}
