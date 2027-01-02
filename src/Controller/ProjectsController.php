<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Database\Expression\QueryExpression;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;

/**
 * Projects Controller
 *
 * @property \App\Model\Table\ProjectsTable $Projects
 * @property \App\Controller\Component\ContentComponent $Content
 */
class ProjectsController extends AppController
{
    /**
     * Initialization hook method.
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Content');
        $this->viewBuilder()->setHelpers(['Project']);
    }

    /**
     * Before filter callback.
     *
     * @param \Cake\Event\EventInterface<\Cake\Controller\Controller> $event The beforeFilter event.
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
        $query = $this->Projects->find()
            ->contain(['Users']);
        $projects = $this->paginate($query);

        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('projects'));
    }

    /**
     * View method
     *
     * @param string|null $id Project id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $project = $this->Projects->get($id, contain: ['Users', 'Posts' => ['Users']]);
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('project'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $project = $this->Projects->newEmptyEntity();
        if ($this->request->is('post')) {
            $project = $this->Projects->patchEntity($project, $this->request->getData());
            if ($this->Projects->save($project)) {
                $this->Flash->success(__('The project has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The project could not be saved. Please, try again.'));
        }
        $users = $this->Projects->Users->find('list', limit: 200)->all();
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('project', 'users'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Project id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $project = $this->Projects->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $project = $this->Projects->patchEntity($project, $this->request->getData());
            if ($this->Projects->save($project)) {
                $this->Flash->success(__('The project has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The project could not be saved. Please, try again.'));
        }
        $users = $this->Projects->Users->find('list', limit: 200)->all();
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('project', 'users'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Project id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $project = $this->Projects->get($id);
        if ($this->Projects->delete($project)) {
            $this->Flash->success(__('The project has been deleted.'));
        } else {
            $this->Flash->error(__('The project could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * publicList method
     *
     * Shows a grid of all published projects on the public site.
     */
    public function publicList(): void
    {
        $contents = $this->fetchTable('Contents');
        $contentRaw = $contents->find()
            ->where(['slug' => 'projects'])->all();
        $projectsContent = $this->Content->prepareContents($contentRaw);
        $this->set(compact('projectsContent'));

        $query = $this->Projects->find()
            ->contain(['Users'])
            ->where(['Projects.status !=' => 'archived'])
            ->orderBy([
                new QueryExpression('CASE WHEN Projects.start_date IS NULL THEN 1 ELSE 0 END ASC'),
                new QueryExpression('COALESCE(Projects.start_date, Projects.created) DESC'),
            ]);
        $projects = $this->paginate($query, [
            'limit' => 12,
            'maxLimit' => 24,
        ]);

        $this->viewBuilder()->setLayout('public');
        $this->set(compact('projects'));
        $this->set('pageTitle', 'Projects');
    }

    /**
     * publicView method
     *
     * Shows one project’s detail page on the public site.
     *
     * @param string|null $slug Project slug.
     * @throws \Cake\Http\Exception\NotFoundException When record not found or not published.
     */
    public function publicView(?string $slug = null): void
    {
        $this->viewBuilder()->setLayout('public');

        /** @var \App\Model\Entity\Project|null $project */
        $project = $this->Projects->find()
            ->contain([
                'Users',
                'Posts' => fn($query) => $query
                    ->where(['Posts.status' => 'published'])
                    ->orderBy(['Posts.created' => 'DESC']),
            ])
            ->where(['Projects.slug' => $slug, 'Projects.status !=' => 'archived'])
            ->first();

        if (!$project) {
            throw new NotFoundException(__('Project not found or unavailable.'));
        }

        $this->set(compact('project'));
        $this->set('pageTitle', $project->title);
    }
}
