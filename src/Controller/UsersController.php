<?php
declare(strict_types=1);

namespace App\Controller;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Event\EventInterface;
use Cake\Http\Response;

/**
 * Users Controller
 *
 * @property \App\Model\Table\UsersTable $Users
 */
class UsersController extends AppController
{
    /**
     * Before filter callback.
     *
     * @param \Cake\Event\EventInterface<\Cake\Controller\Controller> $event The beforeFilter event.
     * @return \Cake\Http\Response|null|void
     */
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        // Configure the login action to not require authentication, preventing
        // the infinite redirect loop issue
        $this->Authentication->addUnauthenticatedActions(['login']);
    }

    /**
     * Login method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful login, renders view otherwise.
     */
    public function login()
    {
        $this->viewBuilder()->setLayout('public');
        $this->request->allowMethod(['get', 'post']);
        $result = $this->Authentication->getResult();
        // regardless of POST or GET, redirect if user is logged in
        if ($result && $result->isValid()) {
            $identity = $this->Authentication->getIdentity();
            if ($identity !== null && ($identity['role'] ?? null) !== 'admin') {
                return $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
            }

            // redirect after logged in
            $target = $this->Authentication->getLoginRedirect();
            $redirect = is_string($target) && $this->isSafeLocalRedirect($target)
                ? $target
                : ['controller' => 'Users', 'action' => 'dashboard'];

            return $this->redirect($redirect);
        }
        // display error if user submitted and authentication failed
        if ($this->request->is('post') && (!$result || !$result->isValid())) {
            $this->Flash->error(__('Invalid username or password'));
        }
    }

    /**
     * Validate that a redirect target is a safe local relative path.
     *
     * @param string|null $target Candidate redirect target.
     * @return bool
     */
    protected function isSafeLocalRedirect(?string $target): bool
    {
        if ($target === null || $target === '') {
            return false;
        }

        if (!str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return false;
        }

        if (str_contains($target, '\\') || str_contains($target, '://')) {
            return false;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $target) === 1) {
            return false;
        }

        return true;
    }

    /**
     * Logout method
     *
     * @return \Cake\Http\Response|null Redirects to homepage.
     */
    public function logout(): ?Response
    {
        $this->request->allowMethod(['post']);
        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            $this->Authentication->logout();
        }

        return $this->redirect('/');
    }

    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Users->find();
        $users = $this->paginate($query);

        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('users'));
    }

    /**
     * View method
     *
     * @param string|null $id User id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $user = $this->Users->get($id, contain: ['Posts' => ['Projects'], 'Projects']);
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('user'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $user = $this->Users->newEmptyEntity();
        if ($this->request->is('post')) {
            $patchOptions = $this->getRolePatchOptions();
            $patchOptions['accessibleFields']['password'] = true;
            $user = $this->Users->patchEntity(
                $user,
                $this->request->getData(),
                $patchOptions,
            );
            if ($this->Users->save($user)) {
                $this->Flash->success(__('The user has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user could not be saved. Please, try again.'));
        }
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('user'));
    }

    /**
     * Edit method
     *
     * @param string|null $id User id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $user = $this->Users->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $user = $this->Users->patchEntity(
                $user,
                $this->request->getData(),
                $this->getRolePatchOptions(),
            );
            if ($this->Users->save($user)) {
                $this->Flash->success(__('The user has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user could not be saved. Please, try again.'));
        }
        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('user'));
    }

    /**
     * Delete method
     *
     * @param string|null $id User id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $user = $this->Users->get($id);

        $identity = $this->Authentication->getIdentity();
        if ($identity !== null && (int)$user->id === (int)$identity->getIdentifier()) {
            $this->Flash->error(__('You cannot delete your own account.'));

            return $this->redirect(['action' => 'index']);
        }

        if ($user->role === 'admin' && $this->Users->find()->where(['role' => 'admin'])->count() <= 1) {
            $this->Flash->error(__('You cannot delete the last remaining admin account.'));

            return $this->redirect(['action' => 'index']);
        }

        if (
            $this->Users->Posts->exists(['user_id' => $user->id]) ||
            $this->Users->Projects->exists(['user_id' => $user->id])
        ) {
            $this->Flash->error(
                __('Cannot delete a user who owns existing posts or projects. Reassign or delete their content first.'),
            );

            return $this->redirect(['action' => 'index']);
        }

        if ($this->Users->delete($user)) {
            $this->Flash->success(__('The user has been deleted.'));
        } else {
            $this->Flash->error(__('The user could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Change Password method for the currently authenticated admin user.
     *
     * @return \Cake\Http\Response|null|void Redirects on successful update, renders view otherwise.
     */
    public function changePassword()
    {
        $identity = $this->Authentication->getIdentity();
        if ($identity === null) {
            return $this->redirect('/login');
        }

        $user = $this->Users->get($identity->getIdentifier(), contain: []);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $currentPassword = (string)$this->request->getData('current_password', '');
            $newPassword = (string)$this->request->getData('new_password', '');
            $confirmPassword = (string)$this->request->getData('confirm_password', '');

            $hasher = new DefaultPasswordHasher();
            if ($currentPassword === '' || !$hasher->check($currentPassword, $user->password)) {
                $this->Flash->error(__('Current password is incorrect.'));
            } elseif ($newPassword !== $confirmPassword) {
                $this->Flash->error(__('New password and confirmation do not match.'));
            } elseif ($newPassword === $currentPassword) {
                $this->Flash->error(__('New password must be different from your current password.'));
            } else {
                $user = $this->Users->patchEntity(
                    $user,
                    ['password' => $newPassword],
                    ['accessibleFields' => ['password' => true]],
                );
                if ($this->Users->save($user)) {
                    $this->request->getSession()->renew();
                    $this->Authentication->setIdentity($user);
                    $this->Flash->success(__('Your password has been updated.'));

                    return $this->redirect(['action' => 'dashboard']);
                }
                $this->Flash->error(
                    __('Your password could not be updated. Password must be at least 12 characters long.'),
                );
            }
        }

        $this->viewBuilder()->setLayout('admin');
        $this->set(compact('user'));
    }

    /**
     * Dashboard method
     *
     * @return void
     */
    public function dashboard(): void
    {
        $this->set('authUser', $this->request->getAttribute('identity'));
        $this->viewBuilder()->setLayout('admin');
    }

    /**
     * Returns patchEntity options permitting role assignment only for admin users.
     *
     * @return array<string, mixed>
     */
    protected function getRolePatchOptions(): array
    {
        $identity = $this->Authentication->getIdentity();
        if ($identity !== null && ($identity['role'] ?? null) === 'admin') {
            return ['accessibleFields' => ['role' => true]];
        }

        return [];
    }
}
