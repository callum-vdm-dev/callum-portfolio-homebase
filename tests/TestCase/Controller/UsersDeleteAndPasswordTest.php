<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\User;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Cache\Cache;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Integration tests for safe user deletion guards and password mass-assignment protection.
 *
 * @uses \App\Controller\UsersController
 * @uses \App\Model\Entity\User
 */
class UsersDeleteAndPasswordTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Set up minimal test tables idempotently on the test connection.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Cache::clear('default');

        $connection = ConnectionManager::get('test');
        $connection->execute('PRAGMA foreign_keys = ON');

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(50) NOT NULL,
                created DATETIME DEFAULT CURRENT_TIMESTAMP,
                modified DATETIME DEFAULT CURRENT_TIMESTAMP
            )',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL UNIQUE,
                overview TEXT DEFAULT NULL,
                github_url VARCHAR(255) DEFAULT NULL,
                live_url VARCHAR(255) DEFAULT NULL,
                status VARCHAR(50) NOT NULL DEFAULT \'in_progress\',
                start_date DATE DEFAULT NULL,
                created DATETIME DEFAULT CURRENT_TIMESTAMP,
                modified DATETIME DEFAULT CURRENT_TIMESTAMP,
                user_id INTEGER DEFAULT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE NO ACTION
            )',
        );

        $connection->execute(
            'CREATE TABLE IF NOT EXISTS posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL UNIQUE,
                text TEXT DEFAULT NULL,
                created DATETIME DEFAULT CURRENT_TIMESTAMP,
                modified DATETIME DEFAULT CURRENT_TIMESTAMP,
                status VARCHAR(50) NOT NULL DEFAULT \'draft\',
                project_id INTEGER DEFAULT NULL,
                user_id INTEGER NOT NULL,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE NO ACTION
            )',
        );

        $this->cleanTables();
        $this->enableCsrfToken();
    }

    /**
     * Clean up test rows after each test.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $this->cleanTables();
        parent::tearDown();
    }

    /**
     * Delete all rows from test tables in FK-safe order.
     *
     * @return void
     */
    private function cleanTables(): void
    {
        $connection = ConnectionManager::get('test');
        $connection->execute('DELETE FROM posts');
        $connection->execute('DELETE FROM projects');
        $connection->execute('DELETE FROM users');
    }

    /**
     * Insert a user directly and return its persisted entity.
     *
     * @param string $name User display name.
     * @param string $email User email.
     * @param string $role User role ('admin' or 'viewer').
     * @param string $password Plaintext password to hash.
     * @return \App\Model\Entity\User
     */
    private function createUser(
        string $name,
        string $email,
        string $role = 'admin',
        string $password = 'SecretPass123!',
    ): User {
        /** @var \App\Model\Table\UsersTable $users */
        $users = TableRegistry::getTableLocator()->get('Users');
        $user = $users->newEntity(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => $role,
            ],
            ['accessibleFields' => ['password' => true, 'role' => true]],
        );

        return $users->saveOrFail($user);
    }

    /**
     * Test that a logged-in user cannot delete their own account.
     *
     * @return void
     */
    public function testDeleteBlocksSelfDeletion(): void
    {
        $admin = $this->createUser('Admin One', 'admin1@example.com', 'admin');
        $this->createUser('Admin Two', 'admin2@example.com', 'admin');

        $this->session(['Auth' => $admin]);
        $this->post('/admin/users/delete/' . $admin->id);

        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $this->assertFlashMessage('You cannot delete your own account.');

        $users = TableRegistry::getTableLocator()->get('Users');
        $this->assertTrue($users->exists(['id' => $admin->id]));
    }

    /**
     * Test that deleting the last remaining admin account is blocked.
     *
     * @return void
     */
    public function testDeleteBlocksLastRemainingAdmin(): void
    {
        $soleAdmin = $this->createUser('Sole Admin', 'sole-admin@example.com', 'admin');
        $actingAdmin = new User([
            'id' => 999,
            'name' => 'Acting Admin',
            'email' => 'acting-admin@example.com',
        ]);
        $actingAdmin->role = 'admin';

        $this->session(['Auth' => $actingAdmin]);
        $this->post('/admin/users/delete/' . $soleAdmin->id);

        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $this->assertFlashMessage('You cannot delete the last remaining admin account.');

        $users = TableRegistry::getTableLocator()->get('Users');
        $this->assertTrue($users->exists(['id' => $soleAdmin->id]));
    }

    /**
     * Test that deleting a user who owns a post is blocked gracefully instead of throwing a 500.
     *
     * @return void
     */
    public function testDeleteBlocksUserOwningPost(): void
    {
        $admin = $this->createUser('Admin User', 'admin@example.com', 'admin');
        $author = $this->createUser('Author User', 'author@example.com', 'viewer');

        $connection = ConnectionManager::get('test');
        $connection->execute(
            'INSERT INTO posts (title, slug, text, status, user_id) VALUES (?, ?, ?, ?, ?)',
            ['Owned Post', 'owned-post', 'Post body', 'published', $author->id],
        );

        $this->session(['Auth' => $admin]);
        $this->post('/admin/users/delete/' . $author->id);

        $this->assertResponseCode(302);
        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $this->assertFlashMessage(
            'Cannot delete a user who owns existing posts or projects. Reassign or delete their content first.',
        );

        $users = TableRegistry::getTableLocator()->get('Users');
        $this->assertTrue($users->exists(['id' => $author->id]));
    }

    /**
     * Test that deleting a user who owns a project is blocked gracefully instead of throwing a 500.
     *
     * @return void
     */
    public function testDeleteBlocksUserOwningProject(): void
    {
        $admin = $this->createUser('Admin User', 'admin@example.com', 'admin');
        $owner = $this->createUser('Project Owner', 'owner@example.com', 'viewer');

        $connection = ConnectionManager::get('test');
        $connection->execute(
            'INSERT INTO projects (title, slug, overview, status, user_id) VALUES (?, ?, ?, ?, ?)',
            ['Owned Project', 'owned-project', 'Overview', 'completed', $owner->id],
        );

        $this->session(['Auth' => $admin]);
        $this->post('/admin/users/delete/' . $owner->id);

        $this->assertResponseCode(302);
        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $this->assertFlashMessage(
            'Cannot delete a user who owns existing posts or projects. Reassign or delete their content first.',
        );

        $users = TableRegistry::getTableLocator()->get('Users');
        $this->assertTrue($users->exists(['id' => $owner->id]));
    }

    /**
     * Test that deleting a user with no content who is neither self nor last admin succeeds.
     *
     * @return void
     */
    public function testDeleteSucceedsForEligibleUser(): void
    {
        $admin = $this->createUser('Admin User', 'admin@example.com', 'admin');
        $removable = $this->createUser('Removable User', 'removable@example.com', 'viewer');

        $this->session(['Auth' => $admin]);
        $this->post('/admin/users/delete/' . $removable->id);

        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $this->assertFlashMessage('The user has been deleted.');

        $users = TableRegistry::getTableLocator()->get('Users');
        $this->assertFalse($users->exists(['id' => $removable->id]));
    }

    /**
     * Test that POST /admin/users/edit/{id} cannot overwrite a user's password via mass-assignment.
     *
     * @return void
     */
    public function testEditDoesNotOverwritePassword(): void
    {
        $admin = $this->createUser('Admin User', 'admin@example.com', 'admin');
        $target = $this->createUser('Target User', 'target@example.com', 'viewer', 'OriginalPassword123!');
        $originalHash = $target->password;

        $this->session(['Auth' => $admin]);
        $this->post('/admin/users/edit/' . $target->id, [
            'name' => 'Updated Target',
            'email' => 'target@example.com',
            'role' => 'viewer',
            'password' => 'HackedPassword999!',
        ]);

        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $this->assertFlashMessage('The user has been saved.');

        $users = TableRegistry::getTableLocator()->get('Users');
        $updated = $users->get($target->id);
        $this->assertSame('Updated Target', $updated->name);
        $this->assertSame($originalHash, $updated->password);

        $hasher = new DefaultPasswordHasher();
        $this->assertTrue($hasher->check('OriginalPassword123!', $updated->password));
        $this->assertFalse($hasher->check('HackedPassword999!', $updated->password));
    }

    /**
     * Test that POST /admin/users/add still hashes and stores the password properly.
     *
     * @return void
     */
    public function testAddCreatesUserWithHashedPassword(): void
    {
        $admin = $this->createUser('Admin User', 'admin@example.com', 'admin');

        $this->session(['Auth' => $admin]);
        $this->post('/admin/users/add', [
            'name' => 'Brand New User',
            'email' => 'newuser@example.com',
            'password' => 'NewUserPass123!',
            'role' => 'viewer',
        ]);

        $this->assertRedirect(['controller' => 'Users', 'action' => 'index']);
        $this->assertFlashMessage('The user has been saved.');

        $users = TableRegistry::getTableLocator()->get('Users');
        $created = $users->find()->where(['email' => 'newuser@example.com'])->firstOrFail();

        $this->assertNotSame('NewUserPass123!', $created->password);
        $this->assertTrue((new DefaultPasswordHasher())->check('NewUserPass123!', $created->password));
    }
}
