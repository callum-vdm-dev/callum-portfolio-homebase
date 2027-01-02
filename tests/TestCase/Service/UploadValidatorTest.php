<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\UploadValidator;
use Cake\TestSuite\TestCase;
use InvalidArgumentException;
use Laminas\Diactoros\Stream;
use Laminas\Diactoros\UploadedFile;

/**
 * Unit tests for UploadValidator. No database is required.
 */
class UploadValidatorTest extends TestCase
{
    /**
     * Minimal valid 1x1 PNG binary payload.
     */
    private const VALID_PNG_BASE64 =
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /**
     * Minimal valid 1x1 GIF89a binary payload.
     */
    private const VALID_GIF_BASE64 =
        'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    /**
     * Temporary files created during a test run for cleanup.
     *
     * @var list<string>
     */
    private array $tempFiles = [];

    private UploadValidator $validator;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->validator = new UploadValidator();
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
        $this->tempFiles = [];
        parent::tearDown();
    }

    /**
     * Valid PNG, JPEG, GIF, and ICO images pass validation.
     *
     * @return void
     */
    public function testValidImagesPassValidation(): void
    {
        $png = $this->createUploadedFileFromBytes(
            (string)base64_decode(self::VALID_PNG_BASE64, true),
            'photo.png',
            'image/png',
        );
        $this->assertSame('png', $this->validator->validatePostImage($png));

        $gif = $this->createUploadedFileFromBytes(
            (string)base64_decode(self::VALID_GIF_BASE64, true),
            'anim.gif',
            'image/gif',
        );
        $this->assertSame('gif', $this->validator->validatePostImage($gif));

        $jpegPath = WWW_ROOT . 'images' . DS . 'about_me_picture.jpg';
        $jpeg = $this->createUploadedFileFromBytes(
            (string)file_get_contents($jpegPath),
            'avatar.jpg',
            'image/jpeg',
        );
        $this->assertSame('jpg', $this->validator->validatePostImage($jpeg));
        $this->assertSame('jpg', $this->validator->validateContentImage($jpeg));

        $icoPath = WWW_ROOT . 'images' . DS . 'favicon.ico';
        $ico = $this->createUploadedFileFromBytes(
            (string)file_get_contents($icoPath),
            'favicon.ico',
            'image/x-icon',
        );
        $this->assertSame('ico', $this->validator->validateContentImage($ico));
    }

    /**
     * ICO files are accepted for CMS content blocks (favicon) but not post editor uploads.
     *
     * @return void
     */
    public function testIcoRejectedForPostImageUpload(): void
    {
        $icoPath = WWW_ROOT . 'images' . DS . 'favicon.ico';
        $ico = $this->createUploadedFileFromBytes(
            (string)file_get_contents($icoPath),
            'favicon.ico',
            'image/x-icon',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validatePostImage($ico);
    }

    /**
     * Valid PDF passes document validation.
     *
     * @return void
     */
    public function testValidPdfPassesContentFileValidation(): void
    {
        $pdfPath = WWW_ROOT . 'documents' . DS . 'resume.pdf';
        $pdf = $this->createUploadedFileFromBytes(
            (string)file_get_contents($pdfPath),
            'resume.pdf',
            'application/pdf',
        );

        $this->assertSame('pdf', $this->validator->validateContentFile($pdf));
    }

    /**
     * Non-UploadedFileInterface values are rejected without fatal errors.
     *
     * @return void
     */
    public function testNonUploadedFileIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->validatePostImage('not-an-uploaded-file');
    }

    /**
     * PHP payloads disguised with a .jpg extension are rejected by finfo inspection.
     *
     * @return void
     */
    public function testPhpPayloadDisguisedAsJpgIsRejected(): void
    {
        $fakeJpg = $this->createUploadedFileFromBytes(
            '<?php system($_GET["cmd"]); ?>',
            'shell.jpg',
            'image/jpeg',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validatePostImage($fakeJpg);
    }

    /**
     * PHP payloads with .php filename are rejected.
     *
     * @return void
     */
    public function testPhpPayloadIsRejectedForContentImage(): void
    {
        $phpFile = $this->createUploadedFileFromBytes(
            '<?php phpinfo(); ?>',
            'shell.php',
            'application/x-httpd-php',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validateContentImage($phpFile);
    }

    /**
     * SVG payloads are rejected to prevent stored XSS in image uploads.
     *
     * @return void
     */
    public function testSvgPayloadIsRejected(): void
    {
        $svg = $this->createUploadedFileFromBytes(
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            'vector.svg',
            'image/svg+xml',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validatePostImage($svg);
    }

    /**
     * PDF content with a non-.pdf client extension is rejected.
     *
     * @return void
     */
    public function testPdfWithWrongClientExtensionIsRejected(): void
    {
        $pdfPath = WWW_ROOT . 'documents' . DS . 'resume.pdf';
        $disguised = $this->createUploadedFileFromBytes(
            (string)file_get_contents($pdfPath),
            'shell.php',
            'application/pdf',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validateContentFile($disguised);
    }

    /**
     * PHP payload disguised as a .pdf is rejected by real MIME type check.
     *
     * @return void
     */
    public function testPhpPayloadDisguisedAsPdfIsRejected(): void
    {
        $fakePdf = $this->createUploadedFileFromBytes(
            '<?php echo "pwned"; ?>',
            'resume.pdf',
            'application/pdf',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validateContentFile($fakePdf);
    }

    /**
     * Files exceeding the 5 MB image size limit are rejected.
     *
     * @return void
     */
    public function testOversizedImageIsRejected(): void
    {
        $pngBytes = (string)base64_decode(self::VALID_PNG_BASE64, true);
        $stream = new Stream('php://memory', 'rw');
        $stream->write($pngBytes);
        $stream->rewind();

        $oversized = new UploadedFile(
            $stream,
            UploadValidator::MAX_IMAGE_SIZE + 1,
            UPLOAD_ERR_OK,
            'huge.png',
            'image/png',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validatePostImage($oversized);
    }

    /**
     * Files exceeding the 10 MB document size limit are rejected.
     *
     * @return void
     */
    public function testOversizedDocumentIsRejected(): void
    {
        $stream = new Stream('php://memory', 'rw');
        $stream->write('%PDF-1.4 dummy');
        $stream->rewind();

        $oversized = new UploadedFile(
            $stream,
            UploadValidator::MAX_DOCUMENT_SIZE + 1,
            UPLOAD_ERR_OK,
            'huge.pdf',
            'application/pdf',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validateContentFile($oversized);
    }

    /**
     * Upload transport errors are rejected.
     *
     * @return void
     */
    public function testUploadTransportErrorIsRejected(): void
    {
        $stream = new Stream('php://memory', 'rw');
        $failed = new UploadedFile($stream, 0, UPLOAD_ERR_PARTIAL, 'broken.png', 'image/png');

        $this->expectException(InvalidArgumentException::class);
        $this->validator->validatePostImage($failed);
    }

    /**
     * Generated safe filenames are random 32-char hex strings with the canonical extension.
     *
     * @return void
     */
    public function testGenerateSafeFilenameProducesRandomHexName(): void
    {
        $first = $this->validator->generateSafeFilename('png');
        $second = $this->validator->generateSafeFilename('png');

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $first);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $second);
        $this->assertNotSame($first, $second);
    }

    /**
     * Stored target filename validation accepts valid asset names and rejects traversal or bad extensions.
     *
     * @return void
     */
    public function testValidateTargetFilename(): void
    {
        $this->assertSame(
            'about_me_picture.jpg',
            $this->validator->validateTargetFilename('about_me_picture.jpg', UploadValidator::CONTENT_IMAGE_EXTENSIONS),
        );
        $this->assertSame(
            'favicon.ico',
            $this->validator->validateTargetFilename('favicon.ico', UploadValidator::CONTENT_IMAGE_EXTENSIONS),
        );
        $this->assertSame(
            'resume.pdf',
            $this->validator->validateTargetFilename('resume.pdf', UploadValidator::CONTENT_FILE_EXTENSIONS),
        );

        $invalidCases = [
            null,
            '',
            '   ',
            '../../shell.php',
            '../about_me_picture.jpg',
            'subdir/about_me_picture.jpg',
            'subdir\\about_me_picture.jpg',
            'shell.php',
            '.htaccess',
            'file..jpg',
            "null\0.jpg",
        ];

        foreach ($invalidCases as $invalid) {
            try {
                $this->validator->validateTargetFilename($invalid, UploadValidator::CONTENT_IMAGE_EXTENSIONS);
                $this->fail('Expected InvalidArgumentException for target filename: ' . var_export($invalid, true));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * Create a temp-file-backed UploadedFile instance from raw bytes.
     *
     * @param string $bytes File contents.
     * @param string $clientFilename Client filename.
     * @param string $clientMediaType Client-supplied media type.
     * @return \Laminas\Diactoros\UploadedFile
     */
    private function createUploadedFileFromBytes(
        string $bytes,
        string $clientFilename,
        string $clientMediaType,
    ): UploadedFile {
        $tmpPath = tempnam(sys_get_temp_dir(), 'upload_test_');
        $this->assertIsString($tmpPath);
        file_put_contents($tmpPath, $bytes);
        $this->tempFiles[] = $tmpPath;

        return new UploadedFile(
            $tmpPath,
            strlen($bytes),
            UPLOAD_ERR_OK,
            $clientFilename,
            $clientMediaType,
        );
    }
}
