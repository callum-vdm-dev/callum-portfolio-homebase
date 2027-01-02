<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model;

use App\Model\Entity\Content;
use App\Model\Entity\Post;
use App\Model\Entity\Project;
use App\Model\Entity\User;
use App\Model\Table\PostsTable;
use App\Model\Table\UsersTable;
use Cake\ORM\Table;
use Cake\TestSuite\TestCase;
use Cake\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * DB-free tests for Entity $_accessible mass-assignment guards and
 * remaining validation rules on PostsTable and UsersTable.
 */
class EntityAccessibleAndValidationTest extends TestCase
{
    /**
     * Stub table provider so unique rules can run without a database.
     *
     * @return object
     */
    private function tableProviderStub(): object
    {
        return new class {
            /**
             * @param mixed $value Value being validated.
             * @param array<string, mixed> $options Rule options.
             * @param array<string, mixed>|null $context Validation context.
             * @return bool
             */
            public function validateUnique(mixed $value, array $options = [], ?array $context = null): bool
            {
                return true;
            }
        };
    }

    /**
     * Validate data against a table's validationDefault() rules.
     *
     * @param \Cake\ORM\Table $table Table instance.
     * @param array<string, mixed> $data Data to validate.
     * @param bool $newRecord Whether validating a create (true) or update (false).
     * @return array<string, array<string, string>> Validation errors keyed by field and rule.
     */
    private function validate(Table $table, array $data, bool $newRecord = true): array
    {
        $validator = new Validator();
        $validator->setProvider('table', $this->tableProviderStub());
        $table->validationDefault($validator);

        return $validator->validate($data, $newRecord);
    }

    public function testPostEntityIgnoresGuardedFieldsOnMassAssignment(): void
    {
        $post = new Post();
        $post->patch([
            'id' => 99,
            'title' => 'Hello',
            'slug' => 'hello',
            'text' => 'Body text',
            'status' => 'draft',
            'project_id' => 2,
            'user_id' => 1,
            'created' => '2020-01-01 00:00:00',
            'modified' => '2020-01-02 00:00:00',
            'project' => ['title' => 'Injected'],
            'user' => ['role' => 'admin'],
            'post_photos' => [['filename' => 'evil.jpg']],
        ], ['guard' => true]);

        $this->assertSame('Hello', $post->title);
        $this->assertSame('hello', $post->slug);
        $this->assertSame('Body text', $post->text);
        $this->assertSame('draft', $post->status);
        $this->assertSame(2, $post->project_id);
        $this->assertSame(1, $post->user_id);

        $this->assertFalse($post->has('id'));
        $this->assertFalse($post->has('created'));
        $this->assertFalse($post->has('modified'));
        $this->assertFalse($post->has('project'));
        $this->assertFalse($post->has('user'));
        $this->assertFalse($post->has('post_photos'));
    }

    public function testProjectEntityIgnoresGuardedFieldsOnMassAssignment(): void
    {
        $project = new Project();
        $project->patch([
            'id' => 99,
            'title' => 'Portfolio',
            'slug' => 'portfolio',
            'overview' => 'Site overview',
            'github_url' => 'https://github.com/example/portfolio',
            'live_url' => 'https://example.com',
            'status' => 'in_progress',
            'start_date' => '2026-01-01',
            'user_id' => 1,
            'created' => '2020-01-01 00:00:00',
            'modified' => '2020-01-02 00:00:00',
            'user' => ['role' => 'admin'],
            'posts' => [['title' => 'Injected']],
            'project_photos' => [['filename' => 'evil.jpg']],
        ], ['guard' => true]);

        $this->assertSame('Portfolio', $project->title);
        $this->assertSame('portfolio', $project->slug);
        $this->assertSame('Site overview', $project->overview);
        $this->assertSame('https://github.com/example/portfolio', $project->github_url);
        $this->assertSame('https://example.com', $project->live_url);
        $this->assertSame('in_progress', $project->status);
        $this->assertSame('2026-01-01', $project->start_date);
        $this->assertSame(1, $project->user_id);

        $this->assertFalse($project->has('id'));
        $this->assertFalse($project->has('created'));
        $this->assertFalse($project->has('modified'));
        $this->assertFalse($project->has('user'));
        $this->assertFalse($project->has('posts'));
        $this->assertFalse($project->has('project_photos'));
    }

    public function testContentEntityIgnoresGuardedFieldsOnMassAssignment(): void
    {
        $content = new Content();
        $content->patch([
            'id' => 42,
            'slug' => 'about',
            'title' => 'About Me',
            'content' => 'Some text',
            'type' => 'html',
            'modified' => '2020-01-02 00:00:00',
        ], ['guard' => true]);

        $this->assertSame('about', $content->slug);
        $this->assertSame('About Me', $content->title);
        $this->assertSame('Some text', $content->content);

        $this->assertFalse($content->isAccessible('type'));
        $this->assertFalse($content->has('id'));
        $this->assertFalse($content->has('type'));
        $this->assertFalse($content->has('modified'));
    }

    public function testUserEntityIgnoresGuardedFieldsOnMassAssignment(): void
    {
        $user = new User();
        $user->patch([
            'id' => 7,
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'a-very-strong-password',
            'role' => 'viewer',
            'created' => '2020-01-01 00:00:00',
            'modified' => '2020-01-02 00:00:00',
            'posts' => [['title' => 'Injected']],
            'projects' => [['title' => 'Injected']],
        ], ['guard' => true]);

        $this->assertSame('Jane Doe', $user->name);
        $this->assertSame('jane@example.com', $user->email);

        $this->assertFalse($user->isAccessible('password'));
        $this->assertFalse($user->isAccessible('role'));
        $this->assertFalse($user->has('id'));
        $this->assertFalse($user->has('password'));
        $this->assertFalse($user->has('role'));
        $this->assertFalse($user->has('created'));
        $this->assertFalse($user->has('modified'));
        $this->assertFalse($user->has('posts'));
        $this->assertFalse($user->has('projects'));
    }

    public function testPostsCreateRequiresUserIdPresence(): void
    {
        $table = new PostsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Sample Post',
            'slug' => 'sample-post',
            'status' => 'draft',
        ], true);

        $this->assertArrayHasKey('user_id', $errors);
        $this->assertArrayHasKey('_required', $errors['user_id']);
    }

    public function testPostsUpdateAllowsOmittingUserId(): void
    {
        $table = new PostsTable([]);
        $errors = $this->validate($table, [
            'title' => 'Updated Title',
        ], false);

        $this->assertSame([], $errors);
    }

    public function testUsersValidDataWithAllowedRolesHasNoErrors(): void
    {
        $table = new UsersTable([]);

        foreach (['admin', 'viewer'] as $role) {
            $errors = $this->validate($table, [
                'name' => 'Valid User',
                'email' => 'user@example.com',
                'password' => 'twelve-chars',
                'role' => $role,
            ]);

            $this->assertSame([], $errors, "Role {$role} with 12-char password should be valid");
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidRoleProvider(): array
    {
        return [
            'unknown role' => ['superadmin'],
            'uppercase admin' => ['Admin'],
            'editor role' => ['editor'],
        ];
    }

    /**
     * @param string $role Invalid role value.
     */
    #[DataProvider('invalidRoleProvider')]
    public function testUsersRejectsInvalidRole(string $role): void
    {
        $table = new UsersTable([]);
        $errors = $this->validate($table, [
            'name' => 'Valid User',
            'email' => 'user@example.com',
            'password' => 'twelve-chars',
            'role' => $role,
        ]);

        $this->assertArrayHasKey('role', $errors);
        $this->assertArrayHasKey('inList', $errors['role']);
    }

    public function testUsersRejectsEmailOver255Chars(): void
    {
        $table = new UsersTable([]);
        $tooLongEmail = str_repeat('a', 245) . '@example.com';
        $this->assertGreaterThan(255, strlen($tooLongEmail));

        $errors = $this->validate($table, [
            'name' => 'Valid User',
            'email' => $tooLongEmail,
            'password' => 'twelve-chars',
            'role' => 'viewer',
        ]);

        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('maxLength', $errors['email']);
    }

    public function testUsersRejectsPasswordShorterThan12Chars(): void
    {
        $table = new UsersTable([]);
        $errors = $this->validate($table, [
            'name' => 'Valid User',
            'email' => 'user@example.com',
            'password' => '11-char-pwd',
            'role' => 'viewer',
        ]);

        $this->assertArrayHasKey('password', $errors);
        $this->assertSame(
            'Password must be at least 12 characters long.',
            $errors['password']['minLength'] ?? null,
        );
    }
}
