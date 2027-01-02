<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Laminas\Diactoros\UploadedFile;

/**
 * Integration tests for ContentsController::edit() upload hardening.
 */
class ContentsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Minimal valid 1x1 PNG binary payload.
     */
    private const VALID_PNG_BASE64 =
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /**
     * Temporary upload source files to clean up after each test.
     *
     * @var list<string>
     */
    private array $tempFiles = [];

    /**
     * Target files written under webroot to clean up after each test.
     *
     * @var list<string>
     */
    private array $createdWebrootFiles = [];

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();

        $connection = ConnectionManager::get('test');
        $connection->execute(
            'CREATE TABLE IF NOT EXISTS contents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug VARCHAR(255) NOT NULL,
                title VARCHAR(255) NOT NULL,
                content TEXT DEFAULT NULL,
                modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                type VARCHAR(50) NOT NULL DEFAULT \'text\'
            )',
        );
        $connection->execute('DELETE FROM contents');

        $this->enableCsrfToken();
        $this->session([
            'Auth' => [
                'id' => 1,
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'role' => 'admin',
            ],
        ]);
    }

    /**
     * @inheritDoc
     */
    public function tearDown(): void
    {
        $connection = ConnectionManager::get('test');
        $connection->execute('DELETE FROM contents');

        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        foreach ($this->createdWebrootFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->tempFiles = [];
        $this->createdWebrootFiles = [];
        parent::tearDown();
    }

    /**
     * Mass-assigning content=../../shell.php on an image block cannot change target filename or escape webroot/images.
     *
     * @return void
     */
    public function testPathTraversalContentFieldCannotEscapeImagesDir(): void
    {
        $id = $this->insertContentRow('homepage', 'about_image', 'test_cms_upload.png', 'image');
        $pngBytes = (string)base64_decode(self::VALID_PNG_BASE64, true);
        $validPng = $this->createUploadedFile($pngBytes, 'avatar.png', 'image/png');

        $targetPath = WWW_ROOT . 'images' . DS . 'test_cms_upload.png';
        $escapedPath = ROOT . DS . 'shell.php';
        $webrootShellPath = WWW_ROOT . 'shell.php';
        $this->createdWebrootFiles[] = $targetPath;

        $this->post('/admin/contents/edit/' . $id, [
            'content' => '../../shell.php',
            'new_image' => $validPng,
        ]);

        $this->assertRedirect(['controller' => 'Contents', 'action' => 'index']);
        $this->assertFileDoesNotExist($escapedPath);
        $this->assertFileDoesNotExist($webrootShellPath);
        $this->assertFileExists($targetPath);
        $this->assertSame($pngBytes, file_get_contents($targetPath));

        $saved = TableRegistry::getTableLocator()->get('Contents')->get($id);
        $this->assertSame('test_cms_upload.png', $saved->content);
    }

    /**
     * Uploading a PHP payload disguised as .jpg to an image block is rejected with a Flash error.
     *
     * @return void
     */
    public function testPhpPayloadRejectedForImageContentBlock(): void
    {
        $id = $this->insertContentRow('homepage', 'about_image', 'test_cms_upload.png', 'image');
        $fakeImage = $this->createUploadedFile('<?php echo "pwned"; ?>', 'shell.jpg', 'image/jpeg');

        $targetPath = WWW_ROOT . 'images' . DS . 'test_cms_upload.png';
        $this->createdWebrootFiles[] = $targetPath;

        $this->post('/admin/contents/edit/' . $id, [
            'content' => '../../shell.php',
            'new_image' => $fakeImage,
        ]);

        $this->assertResponseOk();
        $this->assertNoRedirect();
        $this->assertFileDoesNotExist($targetPath);
        $this->assertResponseContains('Unsupported file type.');

        $saved = TableRegistry::getTableLocator()->get('Contents')->get($id);
        $this->assertSame('test_cms_upload.png', $saved->content);
    }

    /**
     * Empty target filename in DB does not throw a 500 RuntimeException on image upload.
     *
     * @return void
     */
    public function testEmptyTargetFilenameRejectedGracefully(): void
    {
        $id = $this->insertContentRow('homepage', 'broken_image', '', 'image');
        $pngBytes = (string)base64_decode(self::VALID_PNG_BASE64, true);
        $validPng = $this->createUploadedFile($pngBytes, 'photo.png', 'image/png');

        $this->post('/admin/contents/edit/' . $id, [
            'new_image' => $validPng,
        ]);

        $this->assertResponseOk();
        $this->assertNoRedirect();
        $this->assertResponseContains('Target filename is missing or invalid.');
    }

    /**
     * Disallowed stored target extension (e.g. .php) is rejected before writing.
     *
     * @return void
     */
    public function testDisallowedTargetExtensionRejected(): void
    {
        $id = $this->insertContentRow('homepage', 'bad_image', 'shell.php', 'image');
        $pngBytes = (string)base64_decode(self::VALID_PNG_BASE64, true);
        $validPng = $this->createUploadedFile($pngBytes, 'photo.png', 'image/png');
        $dangerousPath = WWW_ROOT . 'images' . DS . 'shell.php';

        $this->post('/admin/contents/edit/' . $id, [
            'new_image' => $validPng,
        ]);

        $this->assertResponseOk();
        $this->assertNoRedirect();
        $this->assertFileDoesNotExist($dangerousPath);
        $this->assertResponseContains('Target filename has a disallowed extension.');
    }

    /**
     * Non-UploadedFileInterface string input for new_image is rejected gracefully.
     *
     * @return void
     */
    public function testNonUploadedFileRejectedForImageContentBlock(): void
    {
        $id = $this->insertContentRow('homepage', 'about_image', 'test_cms_upload.png', 'image');

        $this->post('/admin/contents/edit/' . $id, [
            'new_image' => 'not-a-file',
        ]);

        $this->assertResponseOk();
        $this->assertNoRedirect();
        $this->assertResponseContains('Invalid file upload.');
    }

    /**
     * Valid PDF replacement succeeds on a file content block and preserves the stored filename.
     *
     * @return void
     */
    public function testValidPdfUploadSucceedsForFileContentBlock(): void
    {
        $id = $this->insertContentRow('homepage', 'resume_file', 'test_cms_doc.pdf', 'file');
        $pdfBytes = (string)file_get_contents(WWW_ROOT . 'documents' . DS . 'resume.pdf');
        $validPdf = $this->createUploadedFile($pdfBytes, 'updated-resume.pdf', 'application/pdf');

        $targetPath = WWW_ROOT . 'documents' . DS . 'test_cms_doc.pdf';
        $this->createdWebrootFiles[] = $targetPath;

        $this->post('/admin/contents/edit/' . $id, [
            'content' => '../../evil.php',
            'new_file' => $validPdf,
        ]);

        $this->assertRedirect(['controller' => 'Contents', 'action' => 'index']);
        $this->assertFileExists($targetPath);
        $this->assertSame($pdfBytes, file_get_contents($targetPath));

        $saved = TableRegistry::getTableLocator()->get('Contents')->get($id);
        $this->assertSame('test_cms_doc.pdf', $saved->content);
    }

    /**
     * PHP payload disguised as a PDF is rejected on a file content block.
     *
     * @return void
     */
    public function testPhpPayloadRejectedForFileContentBlock(): void
    {
        $id = $this->insertContentRow('homepage', 'resume_file', 'test_cms_doc.pdf', 'file');
        $fakePdf = $this->createUploadedFile('<?php phpinfo(); ?>', 'resume.pdf', 'application/pdf');

        $targetPath = WWW_ROOT . 'documents' . DS . 'test_cms_doc.pdf';
        $this->createdWebrootFiles[] = $targetPath;

        $this->post('/admin/contents/edit/' . $id, [
            'new_file' => $fakePdf,
        ]);

        $this->assertResponseOk();
        $this->assertNoRedirect();
        $this->assertFileDoesNotExist($targetPath);
        $this->assertResponseContains('Unsupported file type.');
    }

    /**
     * Submitting an image block with UPLOAD_ERR_NO_FILE succeeds without modifying stored filename.
     *
     * @return void
     */
    public function testNoFileSelectedPreservesFilenameAndBlocksMassAssignment(): void
    {
        $id = $this->insertContentRow('homepage', 'about_image', 'test_cms_upload.png', 'image');
        $noFile = new UploadedFile('', 0, UPLOAD_ERR_NO_FILE, '', '');

        $this->post('/admin/contents/edit/' . $id, [
            'content' => '../../shell.php',
            'new_image' => $noFile,
        ]);

        $this->assertRedirect(['controller' => 'Contents', 'action' => 'index']);

        $saved = TableRegistry::getTableLocator()->get('Contents')->get($id);
        $this->assertSame('test_cms_upload.png', $saved->content);
    }

    /**
     * Normal text content blocks remain editable as expected.
     *
     * @return void
     */
    public function testTextContentBlockRemainsEditable(): void
    {
        $id = $this->insertContentRow('homepage', 'hero_text', 'Original text', 'text');

        $this->post('/admin/contents/edit/' . $id, [
            'content' => 'Updated hero text',
        ]);

        $this->assertRedirect(['controller' => 'Contents', 'action' => 'index']);

        $saved = TableRegistry::getTableLocator()->get('Contents')->get($id);
        $this->assertSame('Updated hero text', $saved->content);
    }

    /**
     * Insert a content row directly into the test SQLite database and return its ID.
     *
     * @param string $slug Page slug.
     * @param string $title Section title.
     * @param string|null $content Content value.
     * @param string $type Content type.
     * @return int Inserted row ID.
     */
    private function insertContentRow(string $slug, string $title, ?string $content, string $type): int
    {
        $connection = ConnectionManager::get('test');
        $connection->insert('contents', [
            'slug' => $slug,
            'title' => $title,
            'content' => $content,
            'modified' => '2025-07-17 12:00:00',
            'type' => $type,
        ]);

        $row = $connection->execute('SELECT last_insert_rowid() AS id')->fetch('assoc');

        return (int)$row['id'];
    }

    /**
     * Create a temp-file-backed UploadedFile instance.
     *
     * @param string $bytes Raw file bytes.
     * @param string $clientFilename Client-supplied filename.
     * @param string $mediaType Client-supplied media type.
     * @return \Laminas\Diactoros\UploadedFile
     */
    private function createUploadedFile(string $bytes, string $clientFilename, string $mediaType): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'content_upload_test_');
        $this->assertIsString($tmpPath);
        file_put_contents($tmpPath, $bytes);
        $this->tempFiles[] = $tmpPath;

        return new UploadedFile(
            $tmpPath,
            strlen($bytes),
            UPLOAD_ERR_OK,
            $clientFilename,
            $mediaType,
        );
    }
}
