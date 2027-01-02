<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\UploadValidator;
use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Contents Controller
 *
 * @property \App\Model\Table\ContentsTable $Contents
 */
class ContentsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Contents->find();
        $contents = $this->paginate($query);

        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('contents'));
    }

    /**
     * View method
     *
     * @param string|null $id Content id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $content = $this->Contents->get($id, contain: []);

        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('content'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Content id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $content = $this->Contents->get($id, contain: []);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $isUploadType = in_array($content->type, ['image', 'file'], true);

            // Prevent file objects being injected into content accidentally
            unset($data['new_image'], $data['new_file']);

            $accessibleFields = [
                'slug' => false,
                'title' => false,
                'type' => false,
            ];
            if ($isUploadType) {
                $accessibleFields['content'] = false;
            }

            // Patch entity with submitted data (excluding file uploads)
            $content = $this->Contents->patchEntity($content, $data, [
                'accessibleFields' => $accessibleFields,
            ]);

            $uploadError = null;
            if ($content->type === 'image') {
                $uploadError = $this->handleContentUpload(
                    $this->request->getData('new_image'),
                    $content->content,
                    WWW_ROOT . 'images' . DS,
                    true,
                );
            } elseif ($content->type === 'file') {
                $uploadError = $this->handleContentUpload(
                    $this->request->getData('new_file'),
                    $content->content,
                    WWW_ROOT . 'documents' . DS,
                    false,
                );
            }

            if ($uploadError !== null) {
                $this->Flash->error($uploadError);
            } elseif ($this->Contents->save($content)) {
                $this->Flash->success(__('The content has been saved.'));

                return $this->redirect(['action' => 'index']);
            } else {
                $this->Flash->error(__('The content could not be saved. Please, try again.'));
            }
        }

        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('content'));
    }

    /**
     * Validate and move a replacement upload for an image or file content block.
     *
     * @param mixed $uploaded Uploaded file candidate from request data.
     * @param string|null $rawTargetFilename Stored target filename from the content record.
     * @param string $uploadPath Target directory path with trailing directory separator.
     * @param bool $isImage True for image content blocks, false for document file blocks.
     * @return string|null Error message if validation fails, or null on success / no upload provided.
     */
    private function handleContentUpload(
        mixed $uploaded,
        ?string $rawTargetFilename,
        string $uploadPath,
        bool $isImage,
    ): ?string {
        if ($uploaded === null || $uploaded === '') {
            return null;
        }

        if ($uploaded instanceof UploadedFileInterface && $uploaded->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $validator = new UploadValidator();
        try {
            $allowedExtensions = $isImage
                ? UploadValidator::CONTENT_IMAGE_EXTENSIONS
                : UploadValidator::CONTENT_FILE_EXTENSIONS;
            $targetFilename = $validator->validateTargetFilename($rawTargetFilename, $allowedExtensions);

            if ($isImage) {
                $validator->validateContentImage($uploaded);
            } else {
                $validator->validateContentFile($uploaded);
            }
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }

        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        /** @var \Psr\Http\Message\UploadedFileInterface $uploaded */
        $uploaded->moveTo($uploadPath . $targetFilename);

        return null;
    }
}
