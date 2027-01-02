<?php
declare(strict_types=1);

namespace App\Test\TestCase\Security;

use App\Application;
use Cake\Core\Configure;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Http\MiddlewareQueue;
use Cake\TestSuite\TestCase;
use ReflectionProperty;

/**
 * CookieSecurityConfigTest
 *
 * Verifies hardened session and CSRF cookie configuration.
 */
class CookieSecurityConfigTest extends TestCase
{
    /**
     * Original debug setting before each test.
     *
     * @var mixed
     */
    private mixed $originalDebug;

    /**
     * Original environment values to restore after each test.
     *
     * @var array<string, string|false>
     */
    private array $originalEnv = [];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDebug = Configure::read('debug');
        foreach (['DEBUG', 'SESSION_COOKIE_SECURE'] as $key) {
            $this->originalEnv[$key] = getenv($key);
        }
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        Configure::write('debug', $this->originalDebug);

        foreach ($this->originalEnv as $key => $value) {
            if ($value === false) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }

        parent::tearDown();
    }

    /**
     * Helper to set or unset an environment variable for env() lookups.
     *
     * @param string $key Environment variable name.
     * @param string|null $value Value to set, or null to unset.
     * @return void
     */
    private function setEnvVar(string $key, ?string $value): void
    {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    /**
     * Helper to extract the CsrfProtectionMiddleware from the application queue.
     *
     * @return \Cake\Http\Middleware\CsrfProtectionMiddleware
     */
    private function getCsrfMiddleware(): CsrfProtectionMiddleware
    {
        $app = new Application(dirname(__DIR__, 3) . '/config');
        $queue = $app->middleware(new MiddlewareQueue());

        foreach ($queue as $middleware) {
            if ($middleware instanceof CsrfProtectionMiddleware) {
                return $middleware;
            }
        }

        $this->fail('CsrfProtectionMiddleware not found in middleware queue.');
    }

    /**
     * Helper to read CsrfProtectionMiddleware config array.
     *
     * @param \Cake\Http\Middleware\CsrfProtectionMiddleware $middleware Middleware instance.
     * @return array<string, mixed>
     */
    private function getCsrfConfig(CsrfProtectionMiddleware $middleware): array
    {
        $property = new ReflectionProperty($middleware, '_config');

        return $property->getValue($middleware);
    }

    /**
     * Verify config/app.php hardens session cookies when DEBUG is false.
     *
     * @return void
     */
    public function testSessionConfigDefaultsWhenDebugFalse(): void
    {
        $this->setEnvVar('DEBUG', 'false');
        $this->setEnvVar('SESSION_COOKIE_SECURE', null);

        $config = require dirname(__DIR__, 3) . '/config/app.php';

        $this->assertSame('php', $config['Session']['defaults']);
        $this->assertSame(60, $config['Session']['timeout']);
        $this->assertTrue($config['Session']['ini']['session.cookie_httponly']);
        $this->assertSame('Lax', $config['Session']['ini']['session.cookie_samesite']);
        $this->assertTrue($config['Session']['ini']['session.cookie_secure']);
        $this->assertTrue($config['Session']['ini']['session.use_strict_mode']);
        $this->assertSame(7200, $config['Session']['ini']['session.gc_maxlifetime']);
    }

    /**
     * Verify session.cookie_secure defaults to false when DEBUG is true.
     *
     * @return void
     */
    public function testSessionCookieSecureDisabledWhenDebugTrue(): void
    {
        $this->setEnvVar('DEBUG', 'true');
        $this->setEnvVar('SESSION_COOKIE_SECURE', null);

        $config = require dirname(__DIR__, 3) . '/config/app.php';

        $this->assertFalse($config['Session']['ini']['session.cookie_secure']);
    }

    /**
     * Verify SESSION_COOKIE_SECURE explicitly overrides the DEBUG fallback.
     *
     * @return void
     */
    public function testSessionCookieSecureExplicitOverride(): void
    {
        $this->setEnvVar('DEBUG', 'true');
        $this->setEnvVar('SESSION_COOKIE_SECURE', 'true');

        $config = require dirname(__DIR__, 3) . '/config/app.php';

        $this->assertTrue($config['Session']['ini']['session.cookie_secure']);
    }

    /**
     * Verify CsrfProtectionMiddleware enforces httponly, SameSite=Lax, and secure in production.
     *
     * @return void
     */
    public function testCsrfMiddlewareConfigInProductionMode(): void
    {
        Configure::write('debug', false);

        $csrfConfig = $this->getCsrfConfig($this->getCsrfMiddleware());

        $this->assertTrue($csrfConfig['httponly']);
        $this->assertSame('Lax', $csrfConfig['samesite']);
        $this->assertTrue($csrfConfig['secure']);
    }

    /**
     * Verify CsrfProtectionMiddleware sets secure=false in debug mode for local HTTP dev.
     *
     * @return void
     */
    public function testCsrfMiddlewareConfigInDebugMode(): void
    {
        Configure::write('debug', true);

        $csrfConfig = $this->getCsrfConfig($this->getCsrfMiddleware());

        $this->assertTrue($csrfConfig['httponly']);
        $this->assertSame('Lax', $csrfConfig['samesite']);
        $this->assertFalse($csrfConfig['secure']);
    }
}
