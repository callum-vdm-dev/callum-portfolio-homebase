<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\PostsTable;
use App\Model\Table\ProjectsTable;
use Cake\ORM\Table;
use Cake\TestSuite\TestCase;
use Cake\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * DB-free validation tests for ProjectsTable::validationDefault() and
 * PostsTable::validationDefault().
 *
 * These tests exercise the validation rules without touching the database:
 * a stub "table" provider satisfies the slug `validateUnique` rule (which is
 * registered with `provider => 'table'`) and always reports the slug as
 * available.
 */
class ValidationRulesTest extends TestCase
{
    /**
     * Stub table provider so the slug unique rule can run without a database.
     *
     * @return object
     */
    private function tableProviderStub(): object
    {
        return new class {
            public function validateUnique(mixed $value, array $options = [], ?array $context = null): bool
            {
                return true;
            }
        };
    }

    /**
     * Validate data against a table's validationDefault() rules.
     *
     * @param \App\Model\Table\PostsTable|\App\Model\Table\ProjectsTable $table Table instance.
     * @param array<string, mixed> $data Data to validate.
     * @return array<string, array<string, string>> Validation errors keyed by field and rule.
     */
    private function validate(Table $table, array $data): array
    {
        $validator = new Validator();
        $validator->setProvider('table', $this->tableProviderStub());
        $table->validationDefault($validator);

        return $validator->validate($data, true);
    }

    public function testProjectsValidDataHasNoErrors(): void
    {
        $table = new ProjectsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Project',
            'slug' => 'sample-project',
            'github_url' => 'https://github.com/example/sample-project',
            'live_url' => 'https://example.com',
            'start_date' => '2026-01-15',
        ]);

        $this->assertSame([], $errors);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSlugProvider(): array
    {
        return [
            'uppercase letters' => ['Sample-Project'],
            'spaces' => ['sample project'],
            'underscores' => ['sample_project'],
            'special characters' => ['sample/project'],
            'dots' => ['sample.project'],
        ];
    }

    /**
     * @param mixed $slug
     */
    #[DataProvider('invalidSlugProvider')]
    public function testProjectsInvalidSlugsAreRejected($slug): void
    {
        $table = new ProjectsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Project',
            'slug' => $slug,
        ]);

        $this->assertArrayHasKey('slug', $errors);
        $this->assertArrayHasKey('slug-format', $errors['slug']);
    }

    public function testProjectsSlugWithNumbersAndHyphensIsValid(): void
    {
        $table = new ProjectsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Project 2',
            'slug' => 'project-2-beta',
        ]);

        $this->assertArrayNotHasKey('slug', $errors);
    }

    public function testPostsValidDataHasNoErrors(): void
    {
        $table = new PostsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Post',
            'slug' => 'sample-post',
            'text' => 'Hello world',
            'status' => 'draft',
            'user_id' => 1,
        ]);

        $this->assertSame([], $errors);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSlugProviderPosts(): array
    {
        return [
            'uppercase letters' => ['Sample-Post'],
            'spaces' => ['sample post'],
            'underscores' => ['sample_post'],
            'special characters' => ['sample/post'],
            'dots' => ['sample.post'],
        ];
    }

    /**
     * @param mixed $slug
     */
    #[DataProvider('invalidSlugProviderPosts')]
    public function testPostsInvalidSlugsAreRejected($slug): void
    {
        $table = new PostsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Post',
            'slug' => $slug,
        ]);

        $this->assertArrayHasKey('slug', $errors);
        $this->assertArrayHasKey('slug-format', $errors['slug']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidStatusProviderPosts(): array
    {
        return [
            'empty-ish typo' => ['publised'],
            'uppercase' => ['Draft'],
            'unknown status' => ['archivedd'],
        ];
    }

    /**
     * @param string $status
     */
    #[DataProvider('invalidStatusProviderPosts')]
    public function testPostsInvalidStatusIsRejected(string $status): void
    {
        $table = new PostsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Post',
            'slug' => 'sample-post',
            'status' => $status,
        ]);

        $this->assertArrayHasKey('status', $errors);
    }

    public function testPostsAllowedStatuses(): void
    {
        $table = new PostsTable([]);
        foreach (['draft', 'published', 'archived'] as $status) {
            $errors = $this->validate($table, [
                'title' => 'Sample Post',
                'slug' => 'sample-post',
                'status' => $status,
            ]);
            $this->assertArrayNotHasKey('status', $errors, "Status {$status} should be allowed");
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidStatusProviderProjects(): array
    {
        return [
            'typo' => ['in_progres'],
            'uppercase' => ['Completed'],
            'post status on project' => ['published'],
        ];
    }

    /**
     * @param string $status
     */
    #[DataProvider('invalidStatusProviderProjects')]
    public function testProjectsInvalidStatusIsRejected(string $status): void
    {
        $table = new ProjectsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Project',
            'slug' => 'sample-project',
            'status' => $status,
        ]);

        $this->assertArrayHasKey('status', $errors);
    }

    public function testProjectsAllowedStatuses(): void
    {
        $table = new ProjectsTable([]);
        foreach (['in_progress', 'completed', 'archived'] as $status) {
            $errors = $this->validate($table, [
                'title' => 'Sample Project',
                'slug' => 'sample-project',
                'status' => $status,
            ]);
            $this->assertArrayNotHasKey('status', $errors, "Status {$status} should be allowed");
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidUrlProvider(): array
    {
        return [
            'javascript scheme' => ['javascript:alert(1)'],
            'ftp scheme' => ['ftp://example.com/file'],
            'data scheme' => ['data:text/html,<script>alert(1)</script>'],
            'no scheme' => ['example.com'],
            'protocol relative' => ['//example.com'],
            'garbage' => ['not a url'],
        ];
    }

    /**
     * @param string $url
     */
    #[DataProvider('invalidUrlProvider')]
    public function testProjectsInvalidUrlsAreRejected(string $url): void
    {
        $table = new ProjectsTable([]);
        foreach (['github_url', 'live_url'] as $field) {
            $errors = $this->validate($table, [
                'title' => 'Sample Project',
                'slug' => 'sample-project',
                $field => $url,
            ]);
            $this->assertArrayHasKey($field, $errors, "{$field} should reject {$url}");
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validUrlProvider(): array
    {
        return [
            'https with path' => ['https://example.com/path'],
            'http' => ['http://example.com'],
            'https with query' => ['https://example.com?a=1&b=2'],
        ];
    }

    /**
     * @param string $url
     */
    #[DataProvider('validUrlProvider')]
    public function testProjectsValidUrlsAreAccepted(string $url): void
    {
        $table = new ProjectsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Project',
            'slug' => 'sample-project',
            'github_url' => $url,
            'live_url' => $url,
        ]);

        $this->assertArrayNotHasKey('github_url', $errors);
        $this->assertArrayNotHasKey('live_url', $errors);
    }

    public function testProjectsBlankUrlsAreAllowed(): void
    {
        $table = new ProjectsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Project',
            'slug' => 'sample-project',
            'github_url' => '',
            'live_url' => '',
        ]);

        $this->assertArrayNotHasKey('github_url', $errors);
        $this->assertArrayNotHasKey('live_url', $errors);
    }
}
