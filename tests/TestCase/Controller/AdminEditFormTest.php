<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use DOMDocument;
use DOMXPath;

/**
 * Verifies that admin edit pages render Delete postLink forms outside the edit form
 * without any nested <form> elements.
 */
class AdminEditFormTest extends TestCase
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
            'CREATE TABLE IF NOT EXISTS users ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'name VARCHAR(255) NOT NULL, '
            . 'email VARCHAR(255) NOT NULL, '
            . 'password VARCHAR(255) NOT NULL, '
            . 'role VARCHAR(50) NOT NULL DEFAULT "admin", '
            . 'created DATETIME NULL, '
            . 'modified DATETIME NULL'
            . ')',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS projects ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'title VARCHAR(255) NOT NULL, '
            . 'slug VARCHAR(255) NOT NULL, '
            . 'overview TEXT NULL, '
            . 'github_url VARCHAR(255) NULL, '
            . 'live_url VARCHAR(255) NULL, '
            . 'status VARCHAR(50) NULL, '
            . 'start_date DATE NULL, '
            . 'user_id INTEGER NULL, '
            . 'created DATETIME NULL, '
            . 'modified DATETIME NULL'
            . ')',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS posts ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'title VARCHAR(255) NOT NULL, '
            . 'slug VARCHAR(255) NOT NULL, '
            . 'text TEXT NULL, '
            . 'status VARCHAR(50) NULL, '
            . 'project_id INTEGER NULL, '
            . 'user_id INTEGER NULL, '
            . 'created DATETIME NULL, '
            . 'modified DATETIME NULL'
            . ')',
        );

        $connection->execute('DELETE FROM posts');
        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM users');

        $connection->execute(
            'INSERT INTO users (id, name, email, password, role, created, modified) '
            . 'VALUES (1, "Admin User", "admin@example.com", "hashed-password", "admin", "2026-01-01 00:00:00", "2026-01-01 00:00:00")',
        );

        $connection->execute(
            'INSERT INTO projects (id, title, slug, overview, status, user_id, created, modified) '
            . 'VALUES (1, "Test Project", "test-project", "<p>Overview</p>", "completed", 1, "2026-01-01 00:00:00", "2026-01-01 00:00:00")',
        );

        $connection->execute(
            'INSERT INTO posts (id, title, slug, text, status, project_id, user_id, created, modified) '
            . 'VALUES (1, "Test Post", "test-post", "<p>Body</p>", "published", 1, 1, "2026-01-01 00:00:00", "2026-01-01 00:00:00")',
        );

        $this->session([
            'Auth' => [
                'id' => 1,
                'name' => 'Admin User',
                'email' => 'admin@example.com',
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
     * Test that GET /admin/posts/edit/1 has no nested <form> tags and includes a separate delete form.
     *
     * @return void
     */
    public function testPostsEditHasNoNestedForms(): void
    {
        $this->assertAdminEditPageForms('/admin/posts/edit/1', '/admin/posts/delete/1');
    }

    /**
     * Test that GET /admin/projects/edit/1 has no nested <form> tags and includes a separate delete form.
     *
     * @return void
     */
    public function testProjectsEditHasNoNestedForms(): void
    {
        $this->assertAdminEditPageForms('/admin/projects/edit/1', '/admin/projects/delete/1');
    }

    /**
     * Test that GET /admin/users/edit/1 has no nested <form> tags and includes a separate delete form.
     *
     * @return void
     */
    public function testUsersEditHasNoNestedForms(): void
    {
        $this->assertAdminEditPageForms('/admin/users/edit/1', '/admin/users/delete/1');
    }

    /**
     * Request an admin edit page and assert its form structure via DOMDocument / XPath.
     *
     * @param string $editUrl The admin edit URL to request.
     * @param string $deleteAction The expected action URL of the separate delete form.
     * @return void
     */
    private function assertAdminEditPageForms(string $editUrl, string $deleteAction): void
    {
        $this->get($editUrl);
        $this->assertResponseOk();

        $html = (string)$this->_response->getBody();

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);

        $nestedForms = $xpath->query('//form//form');
        $this->assertNotFalse($nestedForms);
        $this->assertSame(
            0,
            $nestedForms->length,
            sprintf('Expected 0 nested <form> elements on %s, found %d.', $editUrl, $nestedForms->length),
        );

        $editForms = $xpath->query(sprintf('//form[@action="%s"]', $editUrl));
        $this->assertNotFalse($editForms);
        $this->assertSame(
            1,
            $editForms->length,
            sprintf('Expected 1 top-level edit form with action="%s".', $editUrl),
        );

        $deleteForms = $xpath->query(sprintf('//form[@action="%s"]', $deleteAction));
        $this->assertNotFalse($deleteForms);
        $this->assertSame(
            1,
            $deleteForms->length,
            sprintf('Expected 1 separate delete form with action="%s".', $deleteAction),
        );
    }
}
