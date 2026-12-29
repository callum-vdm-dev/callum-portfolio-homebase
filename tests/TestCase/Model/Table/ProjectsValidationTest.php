<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ProjectsTable;
use Cake\TestSuite\TestCase;
use Cake\Validation\Validator;

/**
 * ProjectsTable validationDefault() Test Case.
 *
 * These tests are DB-free: the validator is exercised directly and the
 * unique-slug rule (which requires a database) is removed before validating.
 */
class ProjectsValidationTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ProjectsTable
     */
    protected $Projects;

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->Projects = $this->getTableLocator()->get('Projects', [
            'className' => ProjectsTable::class,
        ]);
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
     * Returns the default validator without the database-backed unique rule.
     *
     * @return \Cake\Validation\Validator
     */
    protected function validator(): Validator
    {
        $validator = $this->Projects->validationDefault(new Validator());
        $validator->remove('slug', 'unique');

        return $validator;
    }

    /**
     * Test valid input produces no errors.
     *
     * @return void
     */
    public function testValidInput(): void
    {
        $errors = $this->validator()->validate([
            'title' => 'My Project',
            'slug' => 'my-project',
            'status' => 'in_progress',
            'github_url' => 'https://github.com/example/repo',
            'live_url' => 'https://example.com',
            'start_date' => '2024-01-01',
        ], true);

        $this->assertSame([], $errors);
    }

    /**
     * Test empty optional URLs are allowed.
     *
     * @return void
     */
    public function testEmptyOptionalUrls(): void
    {
        $errors = $this->validator()->validate([
            'title' => 'My Project',
            'slug' => 'my-project',
            'status' => 'archived',
            'github_url' => '',
            'live_url' => '',
        ], true);

        $this->assertSame([], $errors);
    }

    /**
     * Test invalid slug characters are rejected.
     *
     * @return void
     */
    public function testInvalidSlug(): void
    {
        $errors = $this->validator()->validate([
            'title' => 'My Project',
            'slug' => 'My Project!',
            'status' => 'in_progress',
        ], true);

        $this->assertSame(['regex'], array_keys($errors['slug']));
    }

    /**
     * Test invalid status values are rejected.
     *
     * @return void
     */
    public function testInvalidStatus(): void
    {
        $errors = $this->validator()->validate([
            'title' => 'My Project',
            'slug' => 'my-project',
            'status' => 'published',
        ], true);

        $this->assertSame(['inList'], array_keys($errors['status']));
    }

    /**
     * Test unsafe and non-HTTP URLs are rejected.
     *
     * @return void
     */
    public function testUnsafeUrls(): void
    {
        foreach (['javascript:alert(1)', 'ftp://example.com', 'not a url'] as $url) {
            $errors = $this->validator()->validate([
                'title' => 'My Project',
                'slug' => 'my-project',
                'status' => 'in_progress',
                'github_url' => $url,
                'live_url' => $url,
            ], true);

            $this->assertSame(['httpUrl'], array_keys($errors['github_url']), $url);
            $this->assertSame(['httpUrl'], array_keys($errors['live_url']), $url);
        }
    }

    /**
     * Test http and https URLs are accepted.
     *
     * @return void
     */
    public function testHttpUrlsAccepted(): void
    {
        foreach (['http://example.com', 'https://example.com/path?q=1'] as $url) {
            $errors = $this->validator()->validate([
                'title' => 'My Project',
                'slug' => 'my-project',
                'status' => 'in_progress',
                'github_url' => $url,
                'live_url' => $url,
            ], true);

            $this->assertSame([], $errors, $url);
        }
    }
}
