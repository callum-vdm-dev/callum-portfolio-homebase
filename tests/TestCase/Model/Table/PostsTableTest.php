<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\PostsTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\PostsTable Test Case
 */
class PostsTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\PostsTable
     */
    protected $Posts;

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
        $config = $this->getTableLocator()->exists('Posts') ? [] : ['className' => PostsTable::class];
        $this->Posts = $this->getTableLocator()->get('Posts', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Posts);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @uses \App\Model\Table\PostsTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $valid = $this->Posts->newEntity([
            'title' => 'New Post',
            'slug' => 'new-post',
            'text' => 'Post body content.',
            'status' => 'draft',
            'project_id' => 1,
            'user_id' => 1,
        ]);
        $this->assertSame([], $valid->getErrors());

        $invalid = $this->Posts->newEntity([
            'title' => '',
            'slug' => 'Invalid Slug!',
            'status' => 'invalid_status',
            'user_id' => '',
        ]);
        $errors = $invalid->getErrors();
        $this->assertArrayHasKey('title', $errors);
        $this->assertArrayHasKey('slug', $errors);
        $this->assertArrayHasKey('status', $errors);
        $this->assertArrayHasKey('user_id', $errors);
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @uses \App\Model\Table\PostsTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $invalid = $this->Posts->newEntity([
            'title' => 'Duplicate Slug Post',
            'slug' => 'building-my-portfolio',
            'status' => 'draft',
            'project_id' => 99999,
            'user_id' => 99999,
        ], ['validate' => false]);
        $this->assertFalse($this->Posts->checkRules($invalid));
        $errors = $invalid->getErrors();
        $this->assertArrayHasKey('slug', $errors);
        $this->assertArrayHasKey('project_id', $errors);
        $this->assertArrayHasKey('user_id', $errors);

        $valid = $this->Posts->newEntity([
            'title' => 'Second Post',
            'slug' => 'second-post',
            'status' => 'published',
            'project_id' => 1,
            'user_id' => 1,
        ]);
        $this->assertTrue($this->Posts->checkRules($valid));
    }
}
