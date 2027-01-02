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
 * Integration tests for the admin Change Password flow.
 */
class UsersChangePasswordTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Clean test tables and enable CSRF tokens before each test.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Cache::clear('default');
        Cache::clear('rate_limit');
        $this->cleanTables();
        $this->enableCsrfToken();
        $this->enableSecurityToken();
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
     * Create and persist a test user.
     *
     * @param string $email User email.
     * @param string $role User role.
     * @param string $password Plaintext password.
     * @return \App\Model\Entity\User
     */
    private function createUser(
        string $email = 'admin@example.com',
        string $role = 'admin',
        string $password = 'CurrentSecret123!',
    ): User {
        /** @var \App\Model\Table\UsersTable $users */
        $users = TableRegistry::getTableLocator()->get('Users');
        $user = $users->newEntity(
            [
                'name' => 'Test User',
                'email' => $email,
                'password' => $password,
                'role' => $role,
            ],
            ['accessibleFields' => ['password' => true, 'role' => true]],
        );

        return $users->saveOrFail($user);
    }

    /**
     * Unauthenticated visitors are redirected to /login.
     *
     * @return void
     */
    public function testUnauthenticatedRedirectsToLogin(): void
    {
        $this->get('/admin/users/change-password');

        $this->assertRedirectContains('/login');
    }

    /**
     * Non-admin users receive 403 Forbidden.
     *
     * @return void
     */
    public function testViewerIsForbidden(): void
    {
        $viewer = $this->createUser('viewer@example.com', 'viewer');
        $this->session(['Auth' => $viewer]);

        $this->get('/admin/users/change-password');

        $this->assertResponseCode(403);
    }

    /**
     * Authenticated admin can view the Change Password form.
     *
     * @return void
     */
    public function testAdminCanViewForm(): void
    {
        $admin = $this->createUser();
        $this->session(['Auth' => $admin]);

        $this->get('/admin/users/change-password');

        $this->assertResponseOk();
        $this->assertResponseContains('Change Password');
        $this->assertResponseContains('name="current_password"');
        $this->assertResponseContains('name="new_password"');
        $this->assertResponseContains('name="confirm_password"');
    }

    /**
     * Submitting an incorrect current password rejects the change.
     *
     * @return void
     */
    public function testRejectsIncorrectCurrentPassword(): void
    {
        $admin = $this->createUser();
        $originalHash = $admin->password;
        $this->session(['Auth' => $admin]);

        $this->post('/admin/users/change-password', [
            'current_password' => 'WrongPassword123!',
            'new_password' => 'BrandNewSecret456!',
            'confirm_password' => 'BrandNewSecret456!',
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('Current password is incorrect.');

        $updated = TableRegistry::getTableLocator()->get('Users')->get($admin->id);
        $this->assertSame($originalHash, $updated->password);
    }

    /**
     * Submitting mismatched new and confirm passwords rejects the change.
     *
     * @return void
     */
    public function testRejectsMismatchedConfirmation(): void
    {
        $admin = $this->createUser();
        $originalHash = $admin->password;
        $this->session(['Auth' => $admin]);

        $this->post('/admin/users/change-password', [
            'current_password' => 'CurrentSecret123!',
            'new_password' => 'BrandNewSecret456!',
            'confirm_password' => 'DifferentSecret789!',
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('New password and confirmation do not match.');

        $updated = TableRegistry::getTableLocator()->get('Users')->get($admin->id);
        $this->assertSame($originalHash, $updated->password);
    }

    /**
     * Submitting a new password shorter than 12 characters fails validation.
     *
     * @return void
     */
    public function testRejectsShortNewPassword(): void
    {
        $admin = $this->createUser();
        $originalHash = $admin->password;
        $this->session(['Auth' => $admin]);

        $this->post('/admin/users/change-password', [
            'current_password' => 'CurrentSecret123!',
            'new_password' => 'TooShort1!',
            'confirm_password' => 'TooShort1!',
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains(
            'Your password could not be updated. Password must be at least 12 characters long.',
        );

        $updated = TableRegistry::getTableLocator()->get('Users')->get($admin->id);
        $this->assertSame($originalHash, $updated->password);
    }

    /**
     * Submitting the same password as current password is rejected.
     *
     * @return void
     */
    public function testRejectsReusingCurrentPassword(): void
    {
        $admin = $this->createUser();
        $originalHash = $admin->password;
        $this->session(['Auth' => $admin]);

        $this->post('/admin/users/change-password', [
            'current_password' => 'CurrentSecret123!',
            'new_password' => 'CurrentSecret123!',
            'confirm_password' => 'CurrentSecret123!',
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('New password must be different from your current password.');

        $updated = TableRegistry::getTableLocator()->get('Users')->get($admin->id);
        $this->assertSame($originalHash, $updated->password);
    }

    /**
     * Submitting valid current and matching new password updates the stored hash.
     *
     * @return void
     */
    public function testUpdatesPasswordSuccessfully(): void
    {
        $admin = $this->createUser();
        $this->session(['Auth' => $admin]);

        $this->post('/admin/users/change-password', [
            'current_password' => 'CurrentSecret123!',
            'new_password' => 'RotatedStrongPass999!',
            'confirm_password' => 'RotatedStrongPass999!',
        ]);

        $this->assertRedirect(['controller' => 'Users', 'action' => 'dashboard']);
        $this->assertFlashMessage('Your password has been updated.');

        $updated = TableRegistry::getTableLocator()->get('Users')->get($admin->id);
        $hasher = new DefaultPasswordHasher();
        $this->assertTrue($hasher->check('RotatedStrongPass999!', $updated->password));
        $this->assertFalse($hasher->check('CurrentSecret123!', $updated->password));
    }
}
