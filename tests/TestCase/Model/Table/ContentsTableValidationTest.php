<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Controller\Component\ContentComponent;
use App\Model\Entity\Content;
use App\Model\Entity\Post;
use App\Model\Entity\Project;
use App\Model\Table\ContentsTable;
use App\Model\Table\PostsTable;
use App\Model\Table\ProjectsTable;
use App\View\AppView;
use ArrayObject;
use Cake\Controller\ComponentRegistry;
use Cake\Database\Schema\TableSchema;
use Cake\Event\Event;
use Cake\TestSuite\TestCase;
use Cake\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * DB-free tests for ContentsTable validation/rules, patchEntity() edit behavior,
 * and rich-text beforeSave()/render sanitization across Contents, Posts, and Projects.
 */
class ContentsTableValidationTest extends TestCase
{
    /**
     * Build a DB-free ContentsTable with an explicit in-memory schema.
     *
     * @return \App\Model\Table\ContentsTable
     */
    private function createContentsTable(): ContentsTable
    {
        $schema = new TableSchema('contents', [
            'id' => ['type' => 'integer'],
            'slug' => ['type' => 'string', 'length' => 255],
            'title' => ['type' => 'string', 'length' => 255],
            'content' => ['type' => 'text'],
            'modified' => ['type' => 'datetime'],
            'type' => ['type' => 'string', 'length' => 50, 'default' => 'text'],
        ]);
        $schema->addConstraint('primary', ['type' => 'primary', 'columns' => ['id']]);

        return new ContentsTable(['schema' => $schema]);
    }

    /**
     * Run ContentsTable::validationDefault() directly against input data.
     *
     * @param array<string, mixed> $data Input data.
     * @param bool $newRecord Whether validating as a new record.
     * @return array<string, array<string, string>> Validation errors.
     */
    private function validate(array $data, bool $newRecord = true): array
    {
        $table = $this->createContentsTable();
        $validator = new Validator();
        $table->validationDefault($validator);

        return $validator->validate($data, $newRecord);
    }

    public function testAllowedTypesPassValidation(): void
    {
        foreach (['text', 'image', 'link', 'email', 'file', 'slug'] as $type) {
            $errors = $this->validate([
                'slug' => 'homepage',
                'title' => 'sample_block',
                'type' => $type,
                'content' => '',
            ]);
            $this->assertArrayNotHasKey('type', $errors, "Type {$type} should be valid.");
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidTypeProvider(): array
    {
        return [
            'unknown html' => ['html'],
            'script' => ['script'],
            'uppercase LINK' => ['LINK'],
            'empty string' => [''],
        ];
    }

    #[DataProvider('invalidTypeProvider')]
    public function testInvalidTypeIsRejected(string $type): void
    {
        $errors = $this->validate([
            'slug' => 'homepage',
            'title' => 'sample_block',
            'type' => $type,
            'content' => 'hello',
        ]);

        $this->assertArrayHasKey('type', $errors);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidLinkProvider(): array
    {
        return [
            'javascript uri' => ['javascript:alert(1)'],
            'uppercase javascript uri' => ['JAVASCRIPT:alert(1)'],
            'data html uri' => ['data:text/html,<script>alert(1)</script>'],
            'vbscript uri' => ['vbscript:msgbox(1)'],
            'ftp scheme' => ['ftp://example.com/file'],
            'protocol relative' => ['//evil.example'],
            'attribute breakout' => ['https://example.com" onclick="alert(1)'],
            'not a url' => ['not-a-url'],
        ];
    }

    #[DataProvider('invalidLinkProvider')]
    public function testLinkTypeRejectsUnsafeUrls(string $url): void
    {
        $errors = $this->validate([
            'slug' => 'homepage',
            'title' => 'custom_button_link',
            'type' => 'link',
            'content' => $url,
        ]);

        $this->assertArrayHasKey('content', $errors);
        $this->assertArrayHasKey('validLink', $errors['content']);
    }

    public function testLinkTypeAcceptsValidHttpAndHttpsAndEmpty(): void
    {
        foreach (['https://github.com/cal-codes', 'http://example.com/path', ''] as $url) {
            $errors = $this->validate([
                'slug' => 'homepage',
                'title' => 'custom_button_link',
                'type' => 'link',
                'content' => $url,
            ]);

            $this->assertSame([], $errors, "Link '{$url}' should be accepted.");
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidEmailProvider(): array
    {
        return [
            'plain text' => ['not-an-email'],
            'missing domain' => ['user@'],
            'javascript uri' => ['javascript:alert(1)'],
            'spaces' => ['user name@example.com'],
        ];
    }

    #[DataProvider('invalidEmailProvider')]
    public function testEmailTypeRejectsInvalidEmails(string $email): void
    {
        $errors = $this->validate([
            'slug' => 'footer',
            'title' => 'Email',
            'type' => 'email',
            'content' => $email,
        ]);

        $this->assertArrayHasKey('content', $errors);
        $this->assertArrayHasKey('validEmail', $errors['content']);
    }

    public function testEmailTypeAcceptsValidEmailAndEmpty(): void
    {
        foreach (['example@example.com', ''] as $email) {
            $errors = $this->validate([
                'slug' => 'footer',
                'title' => 'Email',
                'type' => 'email',
                'content' => $email,
            ]);

            $this->assertSame([], $errors);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSlugProvider(): array
    {
        return [
            'uppercase' => ['My-Project'],
            'spaces' => ['my project'],
            'underscores' => ['my_project'],
            'path traversal' => ['../admin'],
            'html tag' => ['slug<script>'],
        ];
    }

    #[DataProvider('invalidSlugProvider')]
    public function testSlugTypeRejectsInvalidSlugs(string $slug): void
    {
        $errors = $this->validate([
            'slug' => 'homepage',
            'title' => 'project_1_slug',
            'type' => 'slug',
            'content' => $slug,
        ]);

        $this->assertArrayHasKey('content', $errors);
        $this->assertArrayHasKey('validSlug', $errors['content']);
    }

    public function testSlugTypeAcceptsValidSlugAndEmpty(): void
    {
        foreach (['cakephp-1001', 'abc', ''] as $slug) {
            $errors = $this->validate([
                'slug' => 'homepage',
                'title' => 'project_1_slug',
                'type' => 'slug',
                'content' => $slug,
            ]);

            $this->assertSame([], $errors);
        }
    }

    public function testPatchEntityWithoutTypeInSubmittedDataValidatesAgainstExistingEntityType(): void
    {
        $table = $this->createContentsTable();

        // Simulate ContentsController::edit() where POST data does NOT include `type`
        $linkEntity = new Content([
            'id' => 42,
            'slug' => 'homepage',
            'title' => 'custom_button_link',
            'type' => 'link',
            'content' => 'https://linkedin.com',
        ], ['markNew' => false, 'markClean' => true]);

        $patchedBad = $table->patchEntity($linkEntity, [
            'content' => 'javascript:alert(1)',
        ], [
            'accessibleFields' => ['slug' => false, 'title' => false],
        ]);

        $this->assertTrue($patchedBad->hasErrors());
        $this->assertArrayHasKey('content', $patchedBad->getErrors());
        $this->assertArrayHasKey('validLink', $patchedBad->getErrors()['content']);
        $this->assertSame('https://linkedin.com', $patchedBad->get('content'));

        // Valid URL edit succeeds and does not dirty `type`
        $validLinkEntity = new Content([
            'id' => 42,
            'slug' => 'homepage',
            'title' => 'custom_button_link',
            'type' => 'link',
            'content' => 'https://linkedin.com',
        ], ['markNew' => false, 'markClean' => true]);

        $patchedGood = $table->patchEntity($validLinkEntity, [
            'content' => 'https://github.com/cal-codes',
        ], [
            'accessibleFields' => ['slug' => false, 'title' => false],
        ]);

        $this->assertFalse($patchedGood->hasErrors());
        $this->assertSame('https://github.com/cal-codes', $patchedGood->get('content'));
        $this->assertFalse($patchedGood->isDirty('type'));

        // Email edit without `type` in POST data
        $emailEntity = new Content([
            'id' => 31,
            'slug' => 'footer',
            'title' => 'Email',
            'type' => 'email',
            'content' => 'example@example.com',
        ], ['markNew' => false, 'markClean' => true]);

        $patchedBadEmail = $table->patchEntity($emailEntity, ['content' => 'not-an-email']);
        $this->assertArrayHasKey('validEmail', $patchedBadEmail->getErrors()['content'] ?? []);

        // Slug edit without `type` in POST data
        $slugEntity = new Content([
            'id' => 45,
            'slug' => 'homepage',
            'title' => 'project_1_slug',
            'type' => 'slug',
            'content' => 'abc',
        ], ['markNew' => false, 'markClean' => true]);

        $patchedBadSlug = $table->patchEntity($slugEntity, ['content' => 'Bad Slug!']);
        $this->assertArrayHasKey('validSlug', $patchedBadSlug->getErrors()['content'] ?? []);
    }

    public function testBuildRulesRejectInvalidContentAndSpoofedTypeAttempts(): void
    {
        $table = $this->createContentsTable();

        // Direct entity mutation bypassing validation
        $linkEntity = new Content([
            'id' => 42,
            'slug' => 'homepage',
            'title' => 'custom_button_link',
            'type' => 'link',
            'content' => 'javascript:alert(1)',
        ], ['markNew' => false]);

        $this->assertFalse($table->checkRules($linkEntity));
        $this->assertArrayHasKey('validLink', $linkEntity->getErrors()['content'] ?? []);

        // Spoofed `type=text` submitted while editing a `link` entity:
        // `type` is not mass-assignable so entity stays `link` and checkRules rejects it.
        $existingLink = new Content([
            'id' => 42,
            'slug' => 'homepage',
            'title' => 'custom_button_link',
            'type' => 'link',
            'content' => 'https://linkedin.com',
        ], ['markNew' => false, 'markClean' => true]);

        $spoofed = $table->patchEntity($existingLink, [
            'type' => 'text',
            'content' => 'javascript:alert(1)',
        ]);
        $this->assertSame('link', $spoofed->get('type'));
        $this->assertFalse($table->checkRules($spoofed));
        $this->assertArrayHasKey('validLink', $spoofed->getErrors()['content'] ?? []);

        // Invalid email via checkRules
        $emailEntity = new Content([
            'slug' => 'footer',
            'title' => 'Email',
            'type' => 'email',
            'content' => 'invalid',
        ]);
        $this->assertFalse($table->checkRules($emailEntity));
        $this->assertArrayHasKey('validEmail', $emailEntity->getErrors()['content'] ?? []);

        // Invalid slug via checkRules
        $slugEntity = new Content([
            'slug' => 'homepage',
            'title' => 'project_1_slug',
            'type' => 'slug',
            'content' => 'Invalid_Slug',
        ]);
        $this->assertFalse($table->checkRules($slugEntity));
        $this->assertArrayHasKey('validSlug', $slugEntity->getErrors()['content'] ?? []);

        // Invalid type via checkRules
        $badTypeEntity = new Content([
            'slug' => 'homepage',
            'title' => 'x',
            'type' => 'evil',
            'content' => 'abc',
        ]);
        $this->assertFalse($table->checkRules($badTypeEntity));
        $this->assertArrayHasKey('validType', $badTypeEntity->getErrors()['type'] ?? []);
    }

    public function testBeforeSaveSanitizesRichTextInContentsPostsAndProjects(): void
    {
        $contentsTable = $this->createContentsTable();
        $textContent = new Content([
            'slug' => 'homepage',
            'title' => 'hero_title',
            'type' => 'text',
            'content' => '<p>Hello <strong>World</strong></p><script>alert(1)</script>',
        ]);
        $contentsTable->beforeSave(new Event('Model.beforeSave', $contentsTable), $textContent, new ArrayObject());
        $this->assertSame('<p>Hello <strong>World</strong></p>', $textContent->get('content'));

        // Non-text content (e.g. link) is not altered by HTML sanitizer
        $linkContent = new Content([
            'slug' => 'homepage',
            'title' => 'custom_button_link',
            'type' => 'link',
            'content' => 'https://example.com?a=1&b=2',
        ]);
        $contentsTable->beforeSave(new Event('Model.beforeSave', $contentsTable), $linkContent, new ArrayObject());
        $this->assertSame('https://example.com?a=1&b=2', $linkContent->get('content'));

        // PostsTable::beforeSave sanitizes `text`
        $postsTable = new PostsTable([]);
        $post = new Post([
            'title' => 'My Post',
            'slug' => 'my-post',
            'text' => '<p>Body</p><img src=x onerror=alert(1)><a href="javascript:alert(2)">link</a>',
        ]);
        $postsTable->beforeSave(new Event('Model.beforeSave', $postsTable), $post, new ArrayObject());
        $this->assertStringContainsString('<p>Body</p>', (string)$post->get('text'));
        $this->assertStringNotContainsString('onerror', (string)$post->get('text'));
        $this->assertStringNotContainsString('javascript:', (string)$post->get('text'));

        // ProjectsTable::beforeSave sanitizes `overview`
        $projectsTable = new ProjectsTable([]);
        $project = new Project([
            'title' => 'My Project',
            'slug' => 'my-project',
            'overview' => '<h2>Overview</h2><iframe src="https://evil.example"></iframe><script>alert(1)</script>',
        ]);
        $projectsTable->beforeSave(new Event('Model.beforeSave', $projectsTable), $project, new ArrayObject());
        $this->assertSame('<h2>Overview</h2>', $project->get('overview'));
    }

    public function testContentComponentPrepareContentsSanitizesTextBlocksOnRender(): void
    {
        $component = new ContentComponent(new ComponentRegistry());
        $prepared = $component->prepareContents([
            new Content([
                'title' => 'hero_title',
                'type' => 'text',
                'content' => '<p>Welcome</p><script>alert(1)</script>',
            ]),
            new Content([
                'title' => 'custom_button_link',
                'type' => 'link',
                'content' => 'https://example.com?a=1&b=2',
            ]),
        ]);

        $this->assertSame('<p>Welcome</p>', $prepared['hero_title']);
        $this->assertSame('https://example.com?a=1&b=2', $prepared['custom_button_link']);
    }

    public function testHomeTemplateSanitizesAndEscapesCustomButtonLink(): void
    {
        $view = new AppView();
        $view->set('homepageContents', [
            'custom_button_link' => '" onclick="alert(1)',
        ]);
        $renderedEvil = $view->render('Pages/home', false);

        $this->assertStringNotContainsString('onclick', $renderedEvil);
        $this->assertStringNotContainsString('alert(1)', $renderedEvil);

        $viewJs = new AppView();
        $viewJs->set('homepageContents', [
            'custom_button_link' => 'javascript:alert(1)',
        ]);
        $renderedJs = $viewJs->render('Pages/home', false);

        $this->assertStringNotContainsString('javascript:', $renderedJs);

        $viewSafe = new AppView();
        $viewSafe->set('homepageContents', [
            'custom_button_link' => 'https://linkedin.com/in/example?a=1&b=2',
        ]);
        $renderedSafe = $viewSafe->render('Pages/home', false);

        $this->assertStringContainsString('href="https://linkedin.com/in/example?a=1&amp;b=2"', $renderedSafe);
    }

    public function testFooterLinksTemplateBlocksJavascriptUrlsAndRendersSafeUrls(): void
    {
        $view = new AppView();
        $view->set('footerContents', [
            'GitHub' => 'javascript:alert(1)',
            'LinkedIn' => 'https://linkedin.com/in/example',
            'Email' => 'user@example.com',
            'copyright' => '2026 Callum',
        ]);

        $rendered = $view->render('/cell/FooterLinks/display', false);

        $this->assertStringNotContainsString('javascript:', $rendered);
        $this->assertStringNotContainsString('fa-github', $rendered);
        $this->assertStringContainsString('href="https://linkedin.com/in/example"', $rendered);
        $this->assertStringContainsString('href="mailto:user@example.com"', $rendered);
    }
}
