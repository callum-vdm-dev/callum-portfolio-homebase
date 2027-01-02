<?php
declare(strict_types=1);

namespace App\Service;

use finfo;
use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Validates uploaded files and target filenames for posts and CMS content blocks.
 */
class UploadValidator
{
    /**
     * Maximum allowed size for uploaded images (5 MB).
     */
    public const MAX_IMAGE_SIZE = 5 * 1024 * 1024;

    /**
     * Maximum allowed size for uploaded documents (10 MB).
     */
    public const MAX_DOCUMENT_SIZE = 10 * 1024 * 1024;

    /**
     * Allowed MIME types mapped to canonical extensions for post editor images.
     *
     * @var array<string, string>
     */
    public const POST_IMAGE_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    /**
     * Allowed MIME types mapped to canonical extensions for CMS image blocks.
     *
     * Includes ICO MIME types so favicon.ico blocks can be replaced safely.
     *
     * @var array<string, string>
     */
    public const CONTENT_IMAGE_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];

    /**
     * Allowed target filename extensions for CMS image blocks.
     *
     * @var list<string>
     */
    public const CONTENT_IMAGE_EXTENSIONS = [
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp',
        'ico',
    ];

    /**
     * Allowed MIME types mapped to canonical extensions for CMS document blocks.
     *
     * @var array<string, string>
     */
    public const CONTENT_FILE_MIME_TYPES = [
        'application/pdf' => 'pdf',
    ];

    /**
     * Allowed target filename extensions for CMS document blocks.
     *
     * @var list<string>
     */
    public const CONTENT_FILE_EXTENSIONS = [
        'pdf',
    ];

    /**
     * Validate an image upload for the blog post editor.
     *
     * @param mixed $file Uploaded file candidate from request data.
     * @return string Canonical safe extension derived from the detected MIME type.
     * @throws \InvalidArgumentException When the upload is invalid, too large, or unsupported.
     */
    public function validatePostImage(mixed $file): string
    {
        return $this->validateUpload($file, self::POST_IMAGE_MIME_TYPES, self::MAX_IMAGE_SIZE);
    }

    /**
     * Validate an image upload for a CMS image content block.
     *
     * @param mixed $file Uploaded file candidate from request data.
     * @return string Canonical safe extension derived from the detected MIME type.
     * @throws \InvalidArgumentException When the upload is invalid, too large, or unsupported.
     */
    public function validateContentImage(mixed $file): string
    {
        return $this->validateUpload($file, self::CONTENT_IMAGE_MIME_TYPES, self::MAX_IMAGE_SIZE);
    }

    /**
     * Validate a document upload for a CMS file content block.
     *
     * @param mixed $file Uploaded file candidate from request data.
     * @return string Canonical safe extension ('pdf').
     * @throws \InvalidArgumentException When the upload is invalid, too large, or not a PDF.
     */
    public function validateContentFile(mixed $file): string
    {
        $extension = $this->validateUpload($file, self::CONTENT_FILE_MIME_TYPES, self::MAX_DOCUMENT_SIZE);

        /** @var \Psr\Http\Message\UploadedFileInterface $file */
        $clientFilename = (string)$file->getClientFilename();
        $clientExtension = strtolower(pathinfo($clientFilename, PATHINFO_EXTENSION));
        if ($clientExtension !== 'pdf') {
            throw new InvalidArgumentException('Uploaded document must have a .pdf extension.');
        }

        return $extension;
    }

    /**
     * Generate a cryptographically random server-side filename with a safe extension.
     *
     * @param string $extension Canonical extension without leading dot.
     * @return string Safe random filename (e.g. "a1b2...f0.png").
     * @throws \InvalidArgumentException When the extension is invalid.
     */
    public function generateSafeFilename(string $extension): string
    {
        $cleanExtension = strtolower(trim($extension));
        if (preg_match('/^[a-z0-9]+$/', $cleanExtension) !== 1) {
            throw new InvalidArgumentException('Invalid file extension.');
        }

        return bin2hex(random_bytes(16)) . '.' . $cleanExtension;
    }

    /**
     * Validate a stored target filename before writing into a webroot asset directory.
     *
     * Rejects empty names, directory traversal, hidden files, unexpected characters,
     * and extensions outside the provided allowlist.
     *
     * @param string|null $rawFilename Stored filename from the content record.
     * @param list<string> $allowedExtensions Lowercase allowed file extensions.
     * @return string Validated basename safe to join with a target upload directory.
     * @throws \InvalidArgumentException When the target filename is empty or unsafe.
     */
    public function validateTargetFilename(?string $rawFilename, array $allowedExtensions): string
    {
        $trimmed = trim((string)$rawFilename);
        if (
            $trimmed === '' ||
            str_contains($trimmed, "\0") ||
            str_contains($trimmed, '/') ||
            str_contains($trimmed, '\\') ||
            str_contains($trimmed, '..')
        ) {
            throw new InvalidArgumentException('Target filename is missing or invalid.');
        }

        $filename = basename($trimmed);
        if ($filename !== $trimmed || preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $filename) !== 1) {
            throw new InvalidArgumentException('Target filename is missing or invalid.');
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException('Target filename has a disallowed extension.');
        }

        return $filename;
    }

    /**
     * Validate an uploaded file's transport status, size, and real MIME type via finfo.
     *
     * @param mixed $file Uploaded file candidate.
     * @param array<string, string> $allowedMimeTypes Map of allowed MIME types to canonical extensions.
     * @param int $maxSize Maximum allowed file size in bytes.
     * @return string Canonical extension matching the detected MIME type.
     * @throws \InvalidArgumentException When any validation check fails.
     */
    private function validateUpload(mixed $file, array $allowedMimeTypes, int $maxSize): string
    {
        if (!$file instanceof UploadedFileInterface) {
            throw new InvalidArgumentException('Invalid file upload.');
        }

        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('File upload failed.');
        }

        $reportedSize = $file->getSize();
        if ($reportedSize !== null) {
            if ($reportedSize <= 0) {
                throw new InvalidArgumentException('Uploaded file is empty.');
            }
            if ($reportedSize > $maxSize) {
                throw new InvalidArgumentException($this->sizeExceededMessage($maxSize));
            }
        }

        $mimeType = $this->detectMimeType($file, $maxSize);
        if (!isset($allowedMimeTypes[$mimeType])) {
            throw new InvalidArgumentException('Unsupported file type.');
        }

        return $allowedMimeTypes[$mimeType];
    }

    /**
     * Detect the real MIME type of an uploaded file using finfo while enforcing size limits.
     *
     * @param \Psr\Http\Message\UploadedFileInterface $file Uploaded file instance.
     * @param int $maxSize Maximum allowed file size in bytes.
     * @return string Detected MIME type.
     * @throws \InvalidArgumentException When the file is empty, oversized, or unreadable.
     */
    private function detectMimeType(UploadedFileInterface $file, int $maxSize): string
    {
        $stream = $file->getStream();
        $uri = $stream->getMetadata('uri');
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        if (is_string($uri) && $uri !== '' && is_file($uri)) {
            $actualSize = filesize($uri);
            if ($actualSize === false || $actualSize <= 0) {
                throw new InvalidArgumentException('Uploaded file is empty.');
            }
            if ($actualSize > $maxSize) {
                throw new InvalidArgumentException($this->sizeExceededMessage($maxSize));
            }

            $mimeType = $finfo->file($uri);
        } else {
            $streamSize = $stream->getSize();
            if ($streamSize !== null && $streamSize > $maxSize) {
                throw new InvalidArgumentException($this->sizeExceededMessage($maxSize));
            }

            if ($stream->isSeekable()) {
                $stream->rewind();
            }
            $contents = $stream->read($maxSize + 1);
            if ($stream->isSeekable()) {
                $stream->rewind();
            }

            $actualSize = strlen($contents);
            if ($actualSize === 0) {
                throw new InvalidArgumentException('Uploaded file is empty.');
            }
            if ($actualSize > $maxSize) {
                throw new InvalidArgumentException($this->sizeExceededMessage($maxSize));
            }

            $mimeType = $finfo->buffer($contents);
        }

        if (!is_string($mimeType) || $mimeType === '') {
            throw new InvalidArgumentException('Unable to determine file type.');
        }

        return $mimeType;
    }

    /**
     * Format a human-readable file size limit error message.
     *
     * @param int $maxSize Maximum size in bytes.
     * @return string Formatted error message.
     */
    private function sizeExceededMessage(int $maxSize): string
    {
        $megabytes = (int)round($maxSize / (1024 * 1024));

        return sprintf('File exceeds the maximum allowed size of %d MB.', $megabytes);
    }
}
