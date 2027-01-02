<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @since         3.3.0
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Test\TestCase;

use App\Application;
use App\Middleware\RateLimitMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use Authentication\Middleware\AuthenticationMiddleware;
use Cake\Cache\Cache;
use Cake\Core\Configure;
use Cake\Error\Middleware\ErrorHandlerMiddleware;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Http\MiddlewareQueue;
use Cake\Routing\Middleware\AssetMiddleware;
use Cake\Routing\Middleware\RoutingMiddleware;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * ApplicationTest class
 */
class ApplicationTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Clear the rate_limit cache before each test.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        Cache::clear('rate_limit');
    }

    /**
     * Clear the rate_limit cache after each test.
     *
     * @return void
     */
    public function tearDown(): void
    {
        Cache::clear('rate_limit');
        parent::tearDown();
    }

    /**
     * Test bootstrap in production.
     *
     * @return void
     */
    public function testBootstrap()
    {
        Configure::write('debug', false);
        $app = new Application(dirname(__DIR__, 2) . '/config');
        $app->bootstrap();
        $plugins = $app->getPlugins();

        $this->assertTrue($plugins->has('Bake'), 'plugins has Bake?');
        $this->assertFalse($plugins->has('DebugKit'), 'plugins has DebugKit?');
        $this->assertTrue($plugins->has('Migrations'), 'plugins has Migrations?');
    }

    /**
     * Test bootstrap add DebugKit plugin in debug mode.
     *
     * @return void
     */
    public function testBootstrapInDebug()
    {
        Configure::write('debug', true);
        $app = new Application(dirname(__DIR__, 2) . '/config');
        $app->bootstrap();
        $plugins = $app->getPlugins();

        $this->assertTrue($plugins->has('DebugKit'), 'plugins has DebugKit?');
    }

    /**
     * testMiddleware
     *
     * @return void
     */
    public function testMiddleware(): void
    {
        $app = new Application(dirname(__DIR__, 2) . '/config');
        $middleware = new MiddlewareQueue();

        $middleware = $app->middleware($middleware);

        $expected = [
            SecurityHeadersMiddleware::class,
            ErrorHandlerMiddleware::class,
            AssetMiddleware::class,
            RateLimitMiddleware::class,
            RateLimitMiddleware::class,
            RoutingMiddleware::class,
            BodyParserMiddleware::class,
            CsrfProtectionMiddleware::class,
            AuthenticationMiddleware::class,
        ];

        foreach ($expected as $index => $class) {
            $middleware->seek($index);
            $this->assertInstanceOf($class, $middleware->current());
        }
    }

    /**
     * Error responses (404) pass back through SecurityHeadersMiddleware.
     *
     * @return void
     */
    public function testErrorResponseIncludesSecurityHeaders(): void
    {
        $this->configRequest([
            'environment' => ['REMOTE_ADDR' => '198.51.100.50'],
        ]);

        $this->get('/this-route-does-not-exist');

        $this->assertResponseCode(404);
        $this->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertNotEmpty($this->_response->getHeaderLine('Content-Security-Policy'));
    }

    /**
     * POST /login is tightly rate-limited before CSRF/Authentication and 429
     * responses still include security headers.
     *
     * @return void
     */
    public function testLoginRateLimitedResponseIncludesSecurityHeaders(): void
    {
        $this->configRequest([
            'environment' => ['REMOTE_ADDR' => '198.51.100.51'],
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => 'attacker@example.com', 'password' => 'wrong']);
            $this->assertResponseCode(403);
            $this->assertHeader('X-Frame-Options', 'SAMEORIGIN');
            $this->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertNotEmpty($this->_response->getHeaderLine('Content-Security-Policy'));
        }

        // The 11th POST /login is rejected with 429 before CSRF/Auth run.
        $this->post('/login', ['email' => 'attacker@example.com', 'password' => 'wrong']);

        $this->assertResponseCode(429);
        $this->assertNotEmpty($this->_response->getHeaderLine('Retry-After'));
        $this->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertNotEmpty($this->_response->getHeaderLine('Content-Security-Policy'));
    }

    /**
     * Dedicated rate_limit cache config is registered with a short duration.
     *
     * @return void
     */
    public function testRateLimitCacheConfigExists(): void
    {
        $config = Cache::getConfig('rate_limit');

        $this->assertIsArray($config);
        $this->assertSame('myapp_rate_limit_', $config['prefix']);
        $this->assertSame('+10 minutes', $config['duration']);
    }
}
