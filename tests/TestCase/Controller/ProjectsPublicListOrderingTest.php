<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Verifies portable SQL ordering on ProjectsController::publicList().
 */
class ProjectsPublicListOrderingTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * setUp method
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
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(50) NOT NULL DEFAULT "admin",
                created DATETIME NULL,
                modified DATETIME NULL
            )',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS contents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug VARCHAR(255) NOT NULL,
                title VARCHAR(255) NOT NULL,
                content TEXT NULL,
                type VARCHAR(50) NULL,
                created DATETIME NULL,
                modified DATETIME NULL
            )',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                overview TEXT NULL,
                github_url VARCHAR(255) NULL,
                live_url VARCHAR(255) NULL,
                status VARCHAR(50) NOT NULL DEFAULT "in_progress",
                start_date DATE NULL,
                end_date DATE NULL,
                user_id INTEGER NULL,
                created DATETIME NULL,
                modified DATETIME NULL
            )',
        );

        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM contents');
        $connection->execute('DELETE FROM users');

        $connection->execute(
            'INSERT INTO users (id, name, email, password, role, created, modified)
             VALUES (1, "Callum", "callum@example.com", "secret", "admin", "2025-01-01 00:00:00", "2025-01-01 00:00:00")',
        );
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $connection = ConnectionManager::get('test');
        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM contents');
        $connection->execute('DELETE FROM users');

        parent::tearDown();
    }

    /**
     * Ensures GET /projects succeeds on SQLite, orders dated projects before
     * undated ones, orders undated ones by created DESC, and excludes archived.
     *
     * @return void
     */
    public function testPublicListOrdersProjectsPortablyOnSqlite(): void
    {
        $connection = ConnectionManager::get('test');

        $rows = [
            [
                'Dated Older',
                'dated-older',
                'completed',
                '2024-01-10',
                '2025-05-01 00:00:00',
            ],
            [
                'Dated Newer',
                'dated-newer',
                'in_progress',
                '2025-03-15',
                '2024-01-01 00:00:00',
            ],
            [
                'Undated Older',
                'undated-older',
                'completed',
                null,
                '2025-01-01 10:00:00',
            ],
            [
                'Undated Newer',
                'undated-newer',
                'in_progress',
                null,
                '2025-06-01 10:00:00',
            ],
            [
                'Archived Project',
                'archived-project',
                'archived',
                '2026-01-01',
                '2026-01-01 00:00:00',
            ],
        ];

        foreach ($rows as [$title, $slug, $status, $startDate, $created]) {
            $connection->execute(
                'INSERT INTO projects (title, slug, overview, status, start_date, user_id, created, modified)
                 VALUES (?, ?, ?, ?, ?, 1, ?, ?)',
                [$title, $slug, 'Overview text', $status, $startDate, $created, $created],
            );
        }

        $this->get('/projects');
        $this->assertResponseOk();

        $projects = $this->viewVariable('projects');
        $this->assertNotNull($projects);

        $slugs = [];
        foreach ($projects as $project) {
            $slugs[] = $project->slug;
        }

        $this->assertSame(
            ['dated-newer', 'dated-older', 'undated-newer', 'undated-older'],
            $slugs,
        );
        $this->assertResponseNotContains('Archived Project');
    }
}
