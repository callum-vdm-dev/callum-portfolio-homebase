<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\UsersTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\UsersTable Test Case
 */
class UsersTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\UsersTable
     */
    protected $Users;

    /**
     * Fixtures
     *
     * @var list<string>
     */
    protected array $fixtures = [
        'app.Users',
        'app.Projects',
        'app.Posts',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('Users') ? [] : ['className' => UsersTable::class];
        $this->Users = $this->getTableLocator()->get('Users', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Users);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @uses \App\Model\Table\UsersTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $valid = $this->Users->newEntity([
            'name' => 'Viewer User',
            'email' => 'viewer@example.com',
            'password' => 'strong-password-123',
            'role' => 'viewer',
        ]);
        $this->assertSame([], $valid->getErrors());

        $invalid = $this->Users->newEntity([
            'name' => '',
            'email' => 'not-an-email',
            'password' => '',
            'role' => '',
        ]);
        $errors = $invalid->getErrors();
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('password', $errors);
        $this->assertArrayHasKey('role', $errors);
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @uses \App\Model\Table\UsersTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $duplicate = $this->Users->newEntity([
            'name' => 'Duplicate Admin',
            'email' => 'admin@example.com',
            'password' => 'strong-password-123',
            'role' => 'admin',
        ], ['validate' => false]);
        $this->assertFalse($this->Users->checkRules($duplicate));
        $this->assertArrayHasKey('email', $duplicate->getErrors());

        $unique = $this->Users->newEntity([
            'name' => 'Another User',
            'email' => 'another@example.com',
            'password' => 'strong-password-123',
            'role' => 'viewer',
        ]);
        $this->assertTrue($this->Users->checkRules($unique));
    }
}
