<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Login redirect safety tests for UsersController::login().
 */
class LoginRedirectTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Set up an authenticated session so GET /login triggers the post-login redirect.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->session([
            'Auth' => [
                'id' => 1,
                'email' => 'admin@example.com',
                'role' => 'admin',
            ],
        ]);
    }

    /**
     * Data provider for unsafe redirect targets that must fall back to /admin.
     *
     * @return array<string, array{0: string}>
     */
    public static function unsafeRedirectProvider(): array
    {
        return [
            'https external url' => ['https://evil.example'],
            'http external url with path' => ['http://evil.example/admin'],
            'protocol-relative url' => ['//evil.example'],
            'leading slash then backslash bypass' => ['/\\evil.example'],
            'leading backslash then slash bypass' => ['\\/evil.example'],
            'embedded scheme' => ['/https://evil.example'],
            'crlf injection' => ["/admin\r\nLocation: https://evil.example"],
        ];
    }

    /**
     * Ensure unsafe redirect query parameters fall back to the dashboard (/admin).
     *
     * @param string $target Unsafe redirect query value.
     * @return void
     */
    #[DataProvider('unsafeRedirectProvider')]
    public function testUnsafeRedirectFallsBackToDashboard(string $target): void
    {
        $this->get('/login?redirect=' . rawurlencode($target));

        $this->assertResponseCode(302);
        $this->assertRedirect(['controller' => 'Users', 'action' => 'dashboard']);
    }

    /**
     * Data provider for valid local relative paths that should be honored.
     *
     * @return array<string, array{0: string}>
     */
    public static function safeRedirectProvider(): array
    {
        return [
            'admin posts path' => ['/admin/posts'],
            'admin project edit with query' => ['/admin/projects/edit/1?page=2'],
        ];
    }

    /**
     * Ensure valid local relative paths are honored on login redirect.
     *
     * @param string $target Safe local redirect path.
     * @return void
     */
    #[DataProvider('safeRedirectProvider')]
    public function testSafeLocalRedirectIsHonored(string $target): void
    {
        $this->get('/login?redirect=' . rawurlencode($target));

        $this->assertResponseCode(302);
        $this->assertRedirect($target);
    }

    /**
     * Ensure missing redirect query parameter falls back to /admin.
     *
     * @return void
     */
    public function testMissingRedirectFallsBackToDashboard(): void
    {
        $this->get('/login');

        $this->assertResponseCode(302);
        $this->assertRedirect(['controller' => 'Users', 'action' => 'dashboard']);
    }
}
