<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\PostsTable;
use Cake\TestSuite\TestCase;
use Cake\Validation\Validator;

/**
 * PostsTable validationDefault() Test Case.
 *
 * These tests are DB-free: the validator is exercised directly and the
 * unique-slug rule (which requires a database) is removed before validating.
 */
class PostsValidationTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\PostsTable
     */
    protected $Posts;

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->Posts = $this->getTableLocator()->get('Posts', [
            'className' => PostsTable::class,
        ]);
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
     * Returns the default validator without the database-backed unique rule.
     *
     * @return \Cake\Validation\Validator
     */
    protected function validator(): Validator
    {
        $validator = $this->Posts->validationDefault(new Validator());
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
            'title' => 'My Post',
            'slug' => 'my-post',
            'text' => 'Hello world',
            'status' => 'published',
            'project_id' => 1,
            'user_id' => 1,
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
            'title' => 'My Post',
            'slug' => 'My Post!',
            'status' => 'published',
            'project_id' => 1,
            'user_id' => 1,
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
            'title' => 'My Post',
            'slug' => 'my-post',
            'status' => 'completed',
            'project_id' => 1,
            'user_id' => 1,
        ], true);

        $this->assertSame(['inList'], array_keys($errors['status']));
    }
}
