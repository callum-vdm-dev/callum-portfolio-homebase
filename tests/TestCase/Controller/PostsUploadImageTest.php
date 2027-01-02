<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\UploadValidator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Laminas\Diactoros\Stream;
use Laminas\Diactoros\UploadedFile;

/**
 * Integration tests for PostsController::uploadImage() hardening.
 */
class PostsUploadImageTest extends TestCase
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
     * Uploaded files created under webroot/uploads to clean up after each test.
     *
     * @var list<string>
     */
    private array $createdUploads = [];

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();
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
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        foreach ($this->createdUploads as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->tempFiles = [];
        $this->createdUploads = [];
        parent::tearDown();
    }

    /**
     * Non-UploadedFileInterface input returns 400 Bad Request rather than a 500 fatal error.
     *
     * @return void
     */
    public function testNonUploadedFileReturnsBadRequest(): void
    {
        $this->post('/admin/posts/uploadImage', [
            'image' => 'not-a-file',
        ]);

        $this->assertResponseCode(400);
    }

    /**
     * PHP payload disguised as a .jpg is rejected with 400 Bad Request.
     *
     * @return void
     */
    public function testPhpPayloadDisguisedAsJpgReturnsBadRequest(): void
    {
        $fakeImage = $this->createUploadedFile(
            '<?php system($_GET["cmd"]); ?>',
            'shell.jpg',
            'image/jpeg',
        );

        $this->post('/admin/posts/uploadImage', [
            'image' => $fakeImage,
        ]);

        $this->assertResponseCode(400);
    }

    /**
     * PHP payload with a .php extension is rejected with 400 Bad Request.
     *
     * @return void
     */
    public function testPhpFilenameReturnsBadRequest(): void
    {
        $phpFile = $this->createUploadedFile(
            '<?php phpinfo(); ?>',
            'shell.php',
            'application/x-httpd-php',
        );

        $this->post('/admin/posts/uploadImage', [
            'image' => $phpFile,
        ]);

        $this->assertResponseCode(400);
    }

    /**
     * Oversized image upload returns 400 Bad Request.
     *
     * @return void
     */
    public function testOversizedImageReturnsBadRequest(): void
    {
        $pngBytes = (string)base64_decode(self::VALID_PNG_BASE64, true);
        $stream = new Stream('php://memory', 'rw');
        $stream->write($pngBytes);
        $stream->rewind();

        $oversized = new UploadedFile(
            $stream,
            UploadValidator::MAX_IMAGE_SIZE + 1,
            UPLOAD_ERR_OK,
            'large.png',
            'image/png',
        );

        $this->post('/admin/posts/uploadImage', [
            'image' => $oversized,
        ]);

        $this->assertResponseCode(400);
    }

    /**
     * Valid PNG upload succeeds and receives a server-generated random filename.
     *
     * @return void
     */
    public function testValidPngUploadGetsSafeRandomFilename(): void
    {
        $pngBytes = (string)base64_decode(self::VALID_PNG_BASE64, true);
        $validPng = $this->createUploadedFile(
            $pngBytes,
            '../../evil.php.png',
            'image/png',
        );

        $this->post('/admin/posts/uploadImage', [
            'image' => $validPng,
        ]);

        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $payload = json_decode((string)$this->_response?->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);
        $this->assertArrayHasKey('url', $payload);
        $this->assertMatchesRegularExpression('#/uploads/[a-f0-9]{32}\.png$#', $payload['url']);
        $this->assertStringNotContainsString('evil', $payload['url']);
        $this->assertStringNotContainsString('.php', $payload['url']);

        $filename = basename($payload['url']);
        $storedPath = WWW_ROOT . 'uploads' . DS . $filename;
        $this->createdUploads[] = $storedPath;

        $this->assertFileExists($storedPath);
        $this->assertSame($pngBytes, file_get_contents($storedPath));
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
        $tmpPath = tempnam(sys_get_temp_dir(), 'post_upload_test_');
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
