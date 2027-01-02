<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\User;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Integration tests for POST-only logout, auth redirects, and admin layout links.
 */
class LogoutAndAuthRedirectTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Set up minimal users table for standalone SQLite test runs.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $connection = ConnectionManager::get('test');
        $connection->execute(
            'CREATE TABLE IF NOT EXISTS users ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'name VARCHAR(255) NOT NULL, '
            . 'email VARCHAR(255) NOT NULL UNIQUE, '
            . 'password VARCHAR(255) NOT NULL, '
            . 'role VARCHAR(50) NOT NULL DEFAULT \'admin\', '
            . 'created DATETIME NULL, '
            . 'modified DATETIME NULL'
            . ')',
        );
    }

    /**
     * Clean up users rows after each test.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $connection = ConnectionManager::get('test');
        $connection->execute('DELETE FROM users');

        parent::tearDown();
    }

    /**
     * Create and return an authenticated test User entity.
     *
     * @return \App\Model\Entity\User
     */
    private function createTestUser(): User
    {
        $users = $this->getTableLocator()->get('Users');
        $user = $users->newEntity(
            [
                'name' => 'Admin Tester',
                'email' => 'admin@example.com',
                'password' => 'SecretPass123!',
                'role' => 'admin',
            ],
            ['accessibleFields' => ['password' => true, 'role' => true]],
        );
        $users->saveOrFail($user);

        return $user;
    }

    /**
     * Authenticated GET /logout must be rejected with 405 and keep session logged in.
     *
     * @return void
     */
    public function testGetLogoutIsRejectedAndPreservesSession(): void
    {
        $user = $this->createTestUser();
        $this->session(['Auth' => $user]);

        $this->get('/logout');

        $this->assertResponseCode(405);
        $this->assertSession($user->id, 'Auth.id');
    }

    /**
     * Authenticated POST /logout with CSRF token logs out and redirects directly to /.
     *
     * @return void
     */
    public function testPostLogoutLogsOutAndRedirectsToHome(): void
    {
        $user = $this->createTestUser();
        $this->session(['Auth' => $user]);
        $this->enableCsrfToken();

        $this->post('/logout');

        $this->assertRedirect('/');
        $this->assertHeader('Location', 'http://localhost/');
        $this->assertSession(null, 'Auth');
    }

    /**
     * Unauthenticated GET /admin must redirect to /login with redirect query param.
     *
     * @return void
     */
    public function testUnauthenticatedAdminRedirectsToLogin(): void
    {
        $this->get('/admin');

        $this->assertResponseCode(302);
        $this->assertHeader('Location', '/login?redirect=%2Fadmin');
    }

    /**
     * Rendered /admin layout uses a POST form for Logout and links brand directly to /.
     *
     * @return void
     */
    public function testAdminLayoutUsesPostFormForLogoutAndRootBrandLink(): void
    {
        $user = $this->createTestUser();
        $this->session(['Auth' => $user]);

        $this->get('/admin');

        $this->assertResponseOk();
        $this->assertResponseContains('<a class="navbar-brand ps-3" href="/">My Portfolio</a>');
        $this->assertResponseNotContains('href="/pages"');
        $this->assertResponseRegExp(
            '/<form[^>]+method="post"[^>]+action="\/logout"[^>]*>/',
        );
        $this->assertResponseNotContains('<a class="dropdown-item" href="/logout">Logout</a>');
    }
}
