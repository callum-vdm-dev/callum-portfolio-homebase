<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Cache\Cache;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Verifies role-based authorization on admin routes and User::$role mass-assignment protection.
 */
class AdminAuthorizationTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();

        Cache::clear('default');

        $connection = ConnectionManager::get('test');
        $connection->execute(<<<'SQL'
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(50) NOT NULL,
                created DATETIME DEFAULT CURRENT_TIMESTAMP,
                modified DATETIME DEFAULT CURRENT_TIMESTAMP
            )
            SQL);
        $connection->execute(<<<'SQL'
            CREATE TABLE IF NOT EXISTS contents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug VARCHAR(255) NOT NULL,
                title VARCHAR(255) NOT NULL,
                content TEXT NULL,
                modified DATETIME DEFAULT CURRENT_TIMESTAMP,
                type VARCHAR(50) NOT NULL DEFAULT 'text'
            )
            SQL);
        $connection->execute(<<<'SQL'
            CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL UNIQUE,
                overview TEXT NULL,
                github_url VARCHAR(255) NULL,
                live_url VARCHAR(255) NULL,
                status VARCHAR(50) NOT NULL DEFAULT 'in_progress',
                start_date DATE NULL,
                created DATETIME DEFAULT CURRENT_TIMESTAMP,
                modified DATETIME DEFAULT CURRENT_TIMESTAMP,
                user_id INTEGER NULL
            )
            SQL);
        $connection->execute(<<<'SQL'
            CREATE TABLE IF NOT EXISTS posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL UNIQUE,
                text TEXT NULL,
                created DATETIME DEFAULT CURRENT_TIMESTAMP,
                modified DATETIME DEFAULT CURRENT_TIMESTAMP,
                status VARCHAR(50) NOT NULL DEFAULT 'draft',
                project_id INTEGER NULL,
                user_id INTEGER NOT NULL
            )
            SQL);

        $connection->execute('DELETE FROM posts');
        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM contents');
        $connection->execute('DELETE FROM users');

        TableRegistry::getTableLocator()->clear();
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $connection = ConnectionManager::get('test');
        $connection->execute('DELETE FROM posts');
        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM contents');
        $connection->execute('DELETE FROM users');

        TableRegistry::getTableLocator()->clear();
        Cache::clear('default');
        Cache::clear('rate_limit');

        parent::tearDown();
    }

    /**
     * Inserts a user row directly for testing and returns the freshly loaded entity.
     *
     * @param string $role Role value ('admin' or 'viewer').
     * @param string $email Unique email address.
     * @return \App\Model\Entity\User
     */
    protected function createUser(string $role, string $email): object
    {
        $users = TableRegistry::getTableLocator()->get('Users');
        $user = $users->newEntity(
            [
                'name' => ucfirst($role) . ' User',
                'email' => $email,
                'password' => 'secret-pass-123',
                'role' => $role,
            ],
            ['accessibleFields' => ['password' => true, 'role' => true]],
        );
        $saved = $users->saveOrFail($user);

        return $users->get($saved->id);
    }

    /**
     * Verifies an unauthenticated request to /admin redirects rather than granting access.
     *
     * @return void
     */
    public function testUnauthenticatedUserIsRedirectedFromAdmin(): void
    {
        $this->get('/admin');
        $this->assertRedirectContains('/');
    }

    /**
     * Verifies a viewer user receives 403 Forbidden across all admin routes.
     *
     * @return void
     */
    public function testViewerIsForbiddenFromAllAdminRoutes(): void
    {
        $viewer = $this->createUser('viewer', 'viewer@example.com');

        $adminUrls = [
            '/admin',
            '/admin/users',
            '/admin/posts',
            '/admin/projects',
            '/admin/contents',
        ];

        foreach ($adminUrls as $url) {
            $this->session(['Auth' => $viewer]);
            $this->get($url);
            $this->assertResponseCode(403, sprintf('Expected 403 Forbidden for viewer requesting %s', $url));
        }
    }

    /**
     * Verifies a viewer cannot escalate their own role via POST /admin/users/edit/{id}.
     *
     * @return void
     */
    public function testViewerCannotEscalateRoleViaEditEndpoint(): void
    {
        $viewer = $this->createUser('viewer', 'viewer-escalate@example.com');

        $this->session(['Auth' => $viewer]);
        $this->enableCsrfToken();
        $this->post('/admin/users/edit/' . $viewer->id, [
            'name' => $viewer->name,
            'email' => $viewer->email,
            'role' => 'admin',
        ]);

        $this->assertResponseCode(403);

        $reloaded = TableRegistry::getTableLocator()->get('Users')->get($viewer->id);
        $this->assertSame('viewer', $reloaded->role);
    }

    /**
     * Verifies a viewer cannot upload images via POST /admin/posts/uploadImage.
     *
     * @return void
     */
    public function testViewerCannotUploadPostImages(): void
    {
        $viewer = $this->createUser('viewer', 'viewer-upload@example.com');

        $this->session(['Auth' => $viewer]);
        $this->enableCsrfToken();
        $this->post('/admin/posts/uploadImage');

        $this->assertResponseCode(403);
    }

    /**
     * Verifies a logged-in viewer is still able to log out.
     *
     * @return void
     */
    public function testViewerCanLogOut(): void
    {
        $viewer = $this->createUser('viewer', 'viewer-logout@example.com');

        $this->session(['Auth' => $viewer]);
        $this->enableCsrfToken();
        $this->post('/logout');

        $this->assertRedirect();
        $this->assertNull($this->_requestSession->read('Auth'));
    }

    /**
     * Verifies a logged-in viewer visiting /login is redirected to the homepage rather than /admin.
     *
     * @return void
     */
    public function testLoggedInViewerVisitingLoginRedirectsToHome(): void
    {
        $viewer = $this->createUser('viewer', 'viewer-login@example.com');

        $this->session(['Auth' => $viewer]);
        $this->get('/login');

        $this->assertRedirect('/');
    }

    /**
     * Verifies POST /login redirects viewers to home and admins to the admin dashboard.
     *
     * @return void
     */
    public function testLoginPostRedirectsByRole(): void
    {
        $this->createUser('viewer', 'viewer-post@example.com');
        $this->createUser('admin', 'admin-post@example.com');

        $this->enableCsrfToken();
        $this->post('/login', [
            'email' => 'viewer-post@example.com',
            'password' => 'secret-pass-123',
        ]);
        $this->assertRedirect('/');

        $this->session([]);
        $this->enableCsrfToken();
        $this->post('/login', [
            'email' => 'admin-post@example.com',
            'password' => 'secret-pass-123',
        ]);
        $this->assertRedirect(['controller' => 'Users', 'action' => 'dashboard']);
    }

    /**
     * Verifies an admin user can access the admin dashboard and users index.
     *
     * @return void
     */
    public function testAdminCanAccessDashboardAndAdminUsers(): void
    {
        $admin = $this->createUser('admin', 'admin@example.com');

        $this->session(['Auth' => $admin]);
        $this->get('/admin');
        $this->assertResponseOk();

        $this->session(['Auth' => $admin]);
        $this->get('/admin/users');
        $this->assertResponseOk();
    }

    /**
     * Verifies an admin user can assign and update roles via /admin/users/add and /admin/users/edit.
     *
     * @return void
     */
    public function testAdminCanAssignAndEditUserRole(): void
    {
        $admin = $this->createUser('admin', 'admin-manage@example.com');

        $this->session(['Auth' => $admin]);
        $this->enableCsrfToken();
        $this->post('/admin/users/add', [
            'name' => 'New Viewer',
            'email' => 'new-viewer@example.com',
            'password' => 'strong-password-123',
            'role' => 'viewer',
        ]);
        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);

        $usersTable = TableRegistry::getTableLocator()->get('Users');
        $created = $usersTable->find()->where(['email' => 'new-viewer@example.com'])->firstOrFail();
        $this->assertSame('viewer', $created->role);

        $this->session(['Auth' => $admin]);
        $this->enableCsrfToken();
        $this->post('/admin/users/edit/' . $created->id, [
            'name' => 'Promoted Admin',
            'email' => 'new-viewer@example.com',
            'role' => 'admin',
        ]);
        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);

        $updated = $usersTable->get($created->id);
        $this->assertSame('admin', $updated->role);
    }

    /**
     * Verifies public routes remain accessible to unauthenticated visitors.
     *
     * @return void
     */
    public function testPublicRoutesRemainAccessibleUnauthenticated(): void
    {
        $admin = $this->createUser('admin', 'project-owner@example.com');
        $projectsTable = TableRegistry::getTableLocator()->get('Projects');
        $projectsTable->saveOrFail($projectsTable->newEntity([
            'title' => 'Demo Project',
            'slug' => 'demo-project',
            'overview' => 'Public project overview',
            'status' => 'completed',
            'user_id' => $admin->id,
        ]));

        $this->get('/');
        $this->assertResponseOk();

        $this->get('/blog');
        $this->assertResponseOk();

        $this->get('/login');
        $this->assertResponseOk();

        $this->get('/projects/demo-project');
        $this->assertResponseOk();

        // ProjectsController::publicList() uses MySQL-specific ISNULL() in SQLite,
        // so verify it is neither forbidden (403) nor redirected for auth (302).
        $this->get('/projects');
        $this->assertNotEquals(403, $this->_response->getStatusCode());
        $this->assertNotEquals(302, $this->_response->getStatusCode());
    }

    /**
     * Verifies public routes remain accessible to logged-in viewer users without 403.
     *
     * @return void
     */
    public function testPublicRoutesRemainAccessibleForViewer(): void
    {
        $viewer = $this->createUser('viewer', 'viewer-public@example.com');
        $projectsTable = TableRegistry::getTableLocator()->get('Projects');
        $projectsTable->saveOrFail($projectsTable->newEntity([
            'title' => 'Viewer Visible Project',
            'slug' => 'viewer-visible-project',
            'overview' => 'Public project overview',
            'status' => 'completed',
            'user_id' => $viewer->id,
        ]));

        $this->session(['Auth' => $viewer]);
        $this->get('/');
        $this->assertResponseOk();

        $this->session(['Auth' => $viewer]);
        $this->get('/blog');
        $this->assertResponseOk();

        $this->session(['Auth' => $viewer]);
        $this->get('/projects/viewer-visible-project');
        $this->assertResponseOk();

        $this->session(['Auth' => $viewer]);
        $this->get('/projects');
        $this->assertNotEquals(403, $this->_response->getStatusCode());
        $this->assertNotEquals(302, $this->_response->getStatusCode());
    }

    /**
     * Verifies User::$_accessible['role'] blocks mass assignment on newEntity() and patchEntity().
     *
     * @return void
     */
    public function testUserRoleCannotBeMassAssignedByDefault(): void
    {
        $usersTable = TableRegistry::getTableLocator()->get('Users');

        $newUser = $usersTable->newEntity([
            'name' => 'Mass Assigned',
            'email' => 'mass-assigned@example.com',
            'password' => 'secret-pass-123',
            'role' => 'admin',
        ]);
        $this->assertNull($newUser->get('role'));

        $viewer = $this->createUser('viewer', 'patch-target@example.com');
        $patched = $usersTable->patchEntity($viewer, [
            'name' => 'Updated Name',
            'role' => 'admin',
        ]);
        $this->assertSame('Updated Name', $patched->name);
        $this->assertSame('viewer', $patched->role);

        $explicitlyPatched = $usersTable->patchEntity(
            $viewer,
            ['role' => 'admin'],
            ['accessibleFields' => ['role' => true]],
        );
        $this->assertSame('admin', $explicitlyPatched->role);
    }
}
