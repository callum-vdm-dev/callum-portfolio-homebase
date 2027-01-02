<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\UploadValidator;
use Cake\Event\EventInterface;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;
use InvalidArgumentException;

/**
 * Posts Controller
 *
 * @property \App\Model\Table\PostsTable $Posts
 * @property \App\Controller\Component\ContentComponent $Content
 */
class PostsController extends AppController
{
    /**
     * Initialize hook method.
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Content');
        $this->FormProtection->setConfig('unlockedActions', ['uploadImage']);
    }

    /**
     * BeforeFilter callback.
     *
     * @param \Cake\Event\EventInterface<\Cake\Controller\Controller> $event Event instance.
     * @return \Cake\Http\Response|null|void
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        // Allow unauthenticated access to the public pages
        $this->Authentication
            ->addUnauthenticatedActions(['publicList', 'publicView']);
    }

    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Posts->find()
            ->contain(['Projects', 'Users']);
        $posts = $this->paginate($query);

        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('posts'));
    }

    /**
     * View method
     *
     * @param string|null $id Post id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $post = $this->Posts->get($id, contain: ['Projects', 'Users']);
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('post'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $post = $this->Posts->newEmptyEntity();
        if ($this->request->is('post')) {
            $post = $this->Posts->patchEntity($post, $this->request->getData());
            if ($this->Posts->save($post)) {
                $this->Flash->success(__('The post has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The post could not be saved. Please, try again.'));
        }
        $projects = $this->Posts->Projects->find('list', limit: 200)->all();
        $users = $this->Posts->Users->find('list', limit: 200)->all();
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('post', 'projects', 'users'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Post id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $post = $this->Posts->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $post = $this->Posts->patchEntity($post, $this->request->getData());
            if ($this->Posts->save($post)) {
                $this->Flash->success(__('The post has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The post could not be saved. Please, try again.'));
        }
        $projects = $this->Posts->Projects->find('list', limit: 200)->all();
        $users = $this->Posts->Users->find('list', limit: 200)->all();
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('post', 'projects', 'users'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Post id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $post = $this->Posts->get($id);
        if ($this->Posts->delete($post)) {
            $this->Flash->success(__('The post has been deleted.'));
        } else {
            $this->Flash->error(__('The post could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Public blog listing action.
     *
     * @return void
     */
    public function publicList(): void
    {
        $contents = $this->fetchTable('Contents');
        $contentRaw = $contents->find()
            ->where(['slug' => 'posts'])->all();
        $postsContent = $this->Content->prepareContents($contentRaw);
        $this->set(compact('postsContent'));

        $query = $this->Posts->find()
            ->contain(['Users'])
            ->where(['Posts.status' => 'published'])
            ->orderBy(['Posts.created' => 'DESC']);

        $posts = $this->paginate($query, [
            'limit' => 6,
            'maxLimit' => 12,
        ]);

        $this->viewBuilder()->setLayout('public');
        $this->set(compact('posts'));
        $this->set('pageTitle', 'Blog');
    }

    /**
     * Public blog post view action.
     *
     * @param string $slug Post slug.
     * @return void
     * @throws \Cake\Http\Exception\NotFoundException When post is not found or unpublished.
     */
    public function publicView(string $slug): void
    {
        $this->viewBuilder()->setLayout('public');

        /** @var \App\Model\Entity\Post|null $post */
        $post = $this->Posts->find()
            ->contain([
                'Users',
                'Projects' => static fn(SelectQuery $query): SelectQuery => $query->where([
                    'Projects.status !=' => 'archived',
                ]),
            ])
            ->where(['Posts.slug' => $slug, 'Posts.status' => 'published'])
            ->first();

        if (!$post) {
            throw new NotFoundException(__('Post not found or unavailable.'));
        }

        $this->set(compact('post'));
        $this->set('pageTitle', $post->title);
    }

    /**
     * Handle image uploads from the post rich-text editor.
     *
     * @return \Cake\Http\Response JSON response containing the uploaded image URL.
     * @throws \Cake\Http\Exception\BadRequestException When the uploaded image is missing or invalid.
     */
    public function uploadImage(): Response
    {
        $this->request->allowMethod(['post']);
        $image = $this->request->getData('image');

        $validator = new UploadValidator();
        try {
            $extension = $validator->validatePostImage($image);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestException($e->getMessage());
        }

        $uploadPath = WWW_ROOT . 'uploads' . DS;
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $filename = $validator->generateSafeFilename($extension);
        $fullPath = $uploadPath . $filename;

        /** @var \Psr\Http\Message\UploadedFileInterface $image */
        $image->moveTo($fullPath);

        $imageUrl = $this->getRequest()->getAttribute('webroot') . 'uploads/' . $filename;
        $responseData = ['url' => $imageUrl];

        $this->response = $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($responseData, JSON_THROW_ON_ERROR));

        return $this->response;
    }
}
