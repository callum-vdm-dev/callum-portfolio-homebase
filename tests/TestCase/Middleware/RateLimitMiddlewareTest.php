<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     3.3.0
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Test\TestCase\Middleware;

use App\Middleware\RateLimitMiddleware;
use Cake\Cache\Cache;
use Cake\Http\MiddlewareQueue;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Unit tests for RateLimitMiddleware. No database is required.
 */
class RateLimitMiddlewareTest extends TestCase
{
    /**
     * Cache configuration used by the rate limiter under test.
     */
    protected const CACHE = 'rate_limit_test';

    /**
     * Separate cache used by the window expiry test.
     */
    protected const CACHE_WINDOW = 'rate_limit_window_test';

    /**
     * Key prefix used by the window expiry test.
     */
    protected const PREFIX_WINDOW = 'rate_limit_window_';

    /**
     * Set up an in-memory cache so no files are written.
     */
    public function setUp(): void
    {
        parent::setUp();
        Cache::setConfig(self::CACHE, ['className' => 'Array']);
    }

    /**
     * Drop the test cache so repeated runs stay clean.
     */
    public function tearDown(): void
    {
        parent::tearDown();
        Cache::drop(self::CACHE);
        Cache::drop(self::CACHE_WINDOW);
    }

    /**
     * Requests below the limit reach the handler untouched.
     */
    public function testRequestUnderLimitPasses(): void
    {
        $middleware = new RateLimitMiddleware(3, 600, self::CACHE);

        for ($i = 0; $i < 3; $i++) {
            $response = $middleware->process($this->request('203.0.113.10'), $this->handler());
            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('handler', (string)$response->getBody());
        }
    }

    /**
     * The request over the limit is rejected with 429 and Retry-After.
     */
    public function testLimitExceededReturns429WithRetryAfter(): void
    {
        $middleware = new RateLimitMiddleware(2, 600, self::CACHE);

        $this->assertSame(200, $middleware->process($this->request('203.0.113.11'), $this->handler())->getStatusCode());
        $this->assertSame(200, $middleware->process($this->request('203.0.113.11'), $this->handler())->getStatusCode());

        $response = $middleware->process($this->request('203.0.113.11'), $this->handler());

        $this->assertSame(429, $response->getStatusCode());
        $retryAfter = $response->getHeaderLine('Retry-After');
        $this->assertMatchesRegularExpression('/^\d+$/', $retryAfter);
        $this->assertGreaterThan(0, (int)$retryAfter);
        $this->assertLessThanOrEqual(600, (int)$retryAfter);
        $this->assertStringContainsString('Rate limit exceeded', (string)$response->getBody());
    }

    /**
     * Each client IP, including IPv6, gets its own counter.
     */
    public function testCountersAreTrackedPerClientIp(): void
    {
        $middleware = new RateLimitMiddleware(1, 600, self::CACHE);

        $this->assertSame(200, $middleware->process($this->request('203.0.113.20'), $this->handler())->getStatusCode());
        $this->assertSame(429, $middleware->process($this->request('203.0.113.20'), $this->handler())->getStatusCode());

        // IPv6 and a second IPv4 address are unaffected by the first client.
        $this->assertSame(200, $middleware->process($this->request('::1'), $this->handler())->getStatusCode());
        $this->assertSame(429, $middleware->process($this->request('::1'), $this->handler())->getStatusCode());
        $this->assertSame(200, $middleware->process($this->request('198.51.100.7'), $this->handler())->getStatusCode());
    }

    /**
     * The counter resets once the window has expired.
     */
    public function testCounterResetsAfterWindowExpires(): void
    {
        Cache::setConfig(self::CACHE_WINDOW, ['className' => 'Array']);

        $middleware = new RateLimitMiddleware(1, 1, self::CACHE_WINDOW, self::PREFIX_WINDOW);
        $ip = '203.0.113.30';
        $this->assertSame(200, $middleware->process($this->request($ip), $this->handler())->getStatusCode());
        $this->assertSame(429, $middleware->process($this->request($ip), $this->handler())->getStatusCode());

        // Simulate the window expiring rather than sleeping for a second.
        $counter = self::PREFIX_WINDOW . hash('sha256', $ip);
        $state = Cache::read($counter, self::CACHE_WINDOW);
        $state['expires'] = time() - 1;
        Cache::write($counter, $state, self::CACHE_WINDOW);

        $this->assertSame(200, $middleware->process($this->request($ip), $this->handler())->getStatusCode());

        Cache::drop(self::CACHE_WINDOW);
    }

    /**
     * Requests without a client IP are still counted and keyed safely.
     */
    public function testRequestWithoutRemoteAddrIsCounted(): void
    {
        $middleware = new RateLimitMiddleware(1, 600, self::CACHE);

        $this->assertSame(200, $middleware->process($this->request(''), $this->handler())->getStatusCode());
        $this->assertSame(429, $middleware->process($this->request(''), $this->handler())->getStatusCode());
    }

    /**
     * The middleware can be registered without arguments and keeps its defaults.
     */
    public function testDefaultsAreBackwardsCompatible(): void
    {
        $middleware = new RateLimitMiddleware();
        $queue = new MiddlewareQueue();
        $queue->add($middleware);

        $this->assertInstanceOf(RateLimitMiddleware::class, $queue->current());
    }

    /**
     * A path- and method-scoped limiter only counts matching requests and
     * normalizes trailing slashes and case so /login/ or /LOGIN cannot bypass it.
     */
    public function testPathAndMethodScopedLimiterOnlyCountsMatchingRequests(): void
    {
        $loginLimiter = new RateLimitMiddleware(
            limit: 2,
            window: 600,
            cacheConfig: self::CACHE,
            prefix: 'rate_limit_login_',
            path: '/login',
            methods: ['POST'],
        );
        $ip = '203.0.113.40';

        // Non-matching paths and HTTP methods do not consume the login bucket.
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(
                200,
                $loginLimiter->process($this->request($ip, '/', 'GET'), $this->handler())->getStatusCode(),
            );
            $this->assertSame(
                200,
                $loginLimiter->process($this->request($ip, '/login', 'GET'), $this->handler())->getStatusCode(),
            );
            $this->assertSame(
                200,
                $loginLimiter->process($this->request($ip, '/contact', 'POST'), $this->handler())->getStatusCode(),
            );
        }

        // First two POST /login requests succeed; the third is throttled.
        $this->assertSame(
            200,
            $loginLimiter->process($this->request($ip, '/login', 'POST'), $this->handler())->getStatusCode(),
        );
        $this->assertSame(
            200,
            $loginLimiter->process($this->request($ip, '/login/', 'POST'), $this->handler())->getStatusCode(),
        );
        $this->assertSame(
            429,
            $loginLimiter->process($this->request($ip, '/login', 'POST'), $this->handler())->getStatusCode(),
        );
        $this->assertSame(
            429,
            $loginLimiter->process($this->request($ip, '/LOGIN', 'POST'), $this->handler())->getStatusCode(),
        );

        // GET / is still unaffected by the throttled login bucket.
        $this->assertSame(
            200,
            $loginLimiter->process($this->request($ip, '/', 'GET'), $this->handler())->getStatusCode(),
        );
    }

    /**
     * Login and global rate-limit buckets track counters independently.
     */
    public function testLoginAndGlobalBucketsAreIndependent(): void
    {
        $loginLimiter = new RateLimitMiddleware(
            limit: 2,
            window: 600,
            cacheConfig: self::CACHE,
            prefix: 'rate_limit_login_',
            path: '/login',
            methods: ['POST'],
        );
        $globalLimiter = new RateLimitMiddleware(
            limit: 4,
            window: 600,
            cacheConfig: self::CACHE,
            prefix: 'rate_limit_',
        );
        $stackHandler = new class ($globalLimiter, $this->handler()) implements RequestHandlerInterface {
            public function __construct(
                private RateLimitMiddleware $globalLimiter,
                private RequestHandlerInterface $inner,
            ) {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->globalLimiter->process($request, $this->inner);
            }
        };
        $ip = '203.0.113.41';

        // Two POST /login requests pass both buckets (login: 2/2, global: 2/4).
        $this->assertSame(
            200,
            $loginLimiter->process($this->request($ip, '/login', 'POST'), $stackHandler)->getStatusCode(),
        );
        $this->assertSame(
            200,
            $loginLimiter->process($this->request($ip, '/login', 'POST'), $stackHandler)->getStatusCode(),
        );

        // Third POST /login is rejected by the login bucket without consuming the global bucket.
        $this->assertSame(
            429,
            $loginLimiter->process($this->request($ip, '/login', 'POST'), $stackHandler)->getStatusCode(),
        );

        // Two GET / requests still pass the global bucket (global: 3/4, 4/4).
        $this->assertSame(
            200,
            $loginLimiter->process($this->request($ip, '/', 'GET'), $stackHandler)->getStatusCode(),
        );
        $this->assertSame(
            200,
            $loginLimiter->process($this->request($ip, '/', 'GET'), $stackHandler)->getStatusCode(),
        );

        // Fifth total request hitting the global bucket is rejected with 429.
        $this->assertSame(
            429,
            $loginLimiter->process($this->request($ip, '/', 'GET'), $stackHandler)->getStatusCode(),
        );
    }

    /**
     * Build a handler that always responds 200.
     */
    private function handler(): RequestHandlerInterface
    {
        return new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Response();
                $response->getBody()->write('handler');

                return $response;
            }
        };
    }

    /**
     * Build a request for the given client IP, URL path, and HTTP method.
     */
    private function request(string $ip, string $url = '/', string $method = 'GET'): ServerRequest
    {
        return new ServerRequest([
            'environment' => [
                'REMOTE_ADDR' => $ip,
                'REQUEST_METHOD' => $method,
            ],
            'url' => $url,
        ]);
    }
}
