<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\User;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Integration tests verifying Flash messages render in the admin layout.
 */
class AdminFlashRenderTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Build a mock authenticated admin user entity for session auth.
     *
     * @return \App\Model\Entity\User
     */
    private function createAuthUser(): User
    {
        $user = new User([
            'id' => 1,
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
        ]);
        $user->role = 'admin';

        return $user;
    }

    /**
     * Ensure queued success flash messages render in /admin and are cleared from session.
     *
     * @return void
     */
    public function testSuccessFlashMessageIsRenderedAndClearedOnAdminDashboard(): void
    {
        $this->session([
            'Auth' => $this->createAuthUser(),
            'Flash' => [
                'flash' => [
                    [
                        'message' => 'The post has been saved.',
                        'key' => 'flash',
                        'element' => 'flash/success',
                        'params' => [],
                    ],
                ],
            ],
        ]);

        $this->get('/admin');

        $this->assertResponseOk();
        $this->assertResponseContains('container-fluid px-4 mt-3');
        $this->assertResponseContains('alert-success');
        $this->assertResponseContains('role="alert"');
        $this->assertResponseContains('The post has been saved.');
        $this->assertSession(null, 'Flash.flash');
    }

    /**
     * Ensure queued error flash messages render in /admin and are cleared from session.
     *
     * @return void
     */
    public function testErrorFlashMessageIsRenderedAndClearedOnAdminDashboard(): void
    {
        $this->session([
            'Auth' => $this->createAuthUser(),
            'Flash' => [
                'flash' => [
                    [
                        'message' => 'The post could not be saved. Please, try again.',
                        'key' => 'flash',
                        'element' => 'flash/error',
                        'params' => [],
                    ],
                ],
            ],
        ]);

        $this->get('/admin');

        $this->assertResponseOk();
        $this->assertResponseContains('container-fluid px-4 mt-3');
        $this->assertResponseContains('alert-danger');
        $this->assertResponseContains('role="alert"');
        $this->assertResponseContains('The post could not be saved. Please, try again.');
        $this->assertSession(null, 'Flash.flash');
    }

    /**
     * Ensure no empty flash wrapper is rendered when no flash messages are queued.
     *
     * @return void
     */
    public function testNoEmptyFlashContainerWhenNoFlashMessagesQueued(): void
    {
        $this->session([
            'Auth' => $this->createAuthUser(),
        ]);

        $this->get('/admin');

        $this->assertResponseOk();
        $this->assertResponseNotContains('container-fluid px-4 mt-3');
        $this->assertResponseNotContains('role="alert"');
    }
}
