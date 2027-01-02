<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ProjectsTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ProjectsTable Test Case
 */
class ProjectsTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ProjectsTable
     */
    protected $Projects;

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
        $config = $this->getTableLocator()->exists('Projects') ? [] : ['className' => ProjectsTable::class];
        $this->Projects = $this->getTableLocator()->get('Projects', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Projects);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @uses \App\Model\Table\ProjectsTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $valid = $this->Projects->newEntity([
            'title' => 'New Project',
            'slug' => 'new-project',
            'overview' => 'Project description.',
            'github_url' => 'https://github.com/example/new-project',
            'live_url' => 'https://example.com/new-project',
            'status' => 'in_progress',
            'user_id' => 1,
        ]);
        $this->assertSame([], $valid->getErrors());

        $invalid = $this->Projects->newEntity([
            'title' => '',
            'slug' => 'Invalid Slug!',
            'github_url' => 'javascript:alert(1)',
            'status' => 'invalid_status',
        ]);
        $errors = $invalid->getErrors();
        $this->assertArrayHasKey('title', $errors);
        $this->assertArrayHasKey('slug', $errors);
        $this->assertArrayHasKey('github_url', $errors);
        $this->assertArrayHasKey('status', $errors);
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @uses \App\Model\Table\ProjectsTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $duplicate = $this->Projects->newEntity([
            'title' => 'Duplicate Slug Project',
            'slug' => 'portfolio-homebase',
            'status' => 'completed',
            'user_id' => 99999,
        ], ['validate' => false]);
        $this->assertFalse($this->Projects->checkRules($duplicate));
        $errors = $duplicate->getErrors();
        $this->assertArrayHasKey('slug', $errors);
        $this->assertArrayHasKey('user_id', $errors);

        $valid = $this->Projects->newEntity([
            'title' => 'Second Project',
            'slug' => 'second-project',
            'status' => 'in_progress',
            'user_id' => 1,
        ]);
        $this->assertTrue($this->Projects->checkRules($valid));
    }
}
