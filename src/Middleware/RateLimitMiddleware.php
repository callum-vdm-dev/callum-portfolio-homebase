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
namespace App\Middleware;

use Cake\Cache\Cache;
use Cake\Http\Response;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Fixed window rate limiter keyed on the client IP.
 *
 * Each client gets a counter in the cache, reset once the window expires.
 * Requests over the limit are rejected with HTTP 429 and a `Retry-After`
 * header telling the client how long to wait.
 *
 * @since 3.3.0
 */
class RateLimitMiddleware implements MiddlewareInterface
{
    /**
     * Default maximum number of requests allowed per window.
     */
    public const DEFAULT_LIMIT = 100;

    /**
     * Default rate limit window in seconds (10 minutes).
     */
    public const DEFAULT_WINDOW = 600;

    /**
     * Default cache configuration used to store counters.
     */
    public const DEFAULT_CACHE = 'rate_limit';

    /**
     * Default prefix for rate limit cache keys.
     */
    public const DEFAULT_PREFIX = 'rate_limit_';

    private int $limit;

    private int $window;

    private string $cacheConfig;

    private string $prefix;

    private ?string $path;

    /**
     * @var list<string>
     */
    private array $methods;

    /**
     * @param int $limit Maximum number of requests allowed per window.
     * @param int $window Rate limit window length in seconds.
     * @param string $cacheConfig Cache configuration name holding the counters.
     * @param string $prefix Prefix used for the cache keys.
     * @param string|null $path Optional request path to restrict rate limiting to (e.g. '/login').
     * @param list<string> $methods Optional HTTP methods to restrict rate limiting to (e.g. ['POST']).
     * @throws \InvalidArgumentException When the limit or the window is not positive.
     */
    public function __construct(
        int $limit = self::DEFAULT_LIMIT,
        int $window = self::DEFAULT_WINDOW,
        string $cacheConfig = self::DEFAULT_CACHE,
        string $prefix = self::DEFAULT_PREFIX,
        ?string $path = null,
        array $methods = [],
    ) {
        if ($limit < 1) {
            throw new InvalidArgumentException('Rate limit must be at least 1 request.');
        }
        if ($window < 1) {
            throw new InvalidArgumentException('Rate limit window must be at least 1 second.');
        }

        $this->limit = $limit;
        $this->window = $window;
        $this->cacheConfig = $cacheConfig;
        $this->prefix = $prefix;
        $this->path = $path !== null ? '/' . ltrim($path, '/') : null;
        $this->methods = array_values(array_map(
            static fn(string $method): string => strtoupper(trim($method)),
            $methods,
        ));
    }

    /**
     * Count the request against the client's window and reject it with 429
     * once the configured limit has been exceeded.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->matches($request)) {
            return $handler->handle($request);
        }

        $now = time();
        $key = $this->cacheKey($request);
        $state = $this->readState($key, $now);
        $state['count']++;

        if ($state['count'] > $this->limit) {
            $retryAfter = max(1, $state['expires'] - $now);

            $response = new Response();

            return $response
                ->withStatus(429)
                ->withHeader('Retry-After', (string)$retryAfter)
                ->withHeader('Content-Type', 'text/plain')
                ->withStringBody('Rate limit exceeded. Try again in ' . $retryAfter . ' seconds.');
        }

        Cache::write($key, $state, $this->cacheConfig);

        return $handler->handle($request);
    }

    /**
     * Determine whether the incoming request falls within this limiter's scope.
     */
    protected function matches(ServerRequestInterface $request): bool
    {
        if ($this->methods !== []) {
            $method = strtoupper($request->getMethod());
            if (!in_array($method, $this->methods, true)) {
                return false;
            }
        }

        if ($this->path !== null) {
            $requestPath = '/' . ltrim($request->getUri()->getPath(), '/');
            $normalizedTarget = rtrim($this->path, '/') ?: '/';
            $normalizedRequest = rtrim($requestPath, '/') ?: '/';
            if (strtolower($normalizedRequest) !== strtolower($normalizedTarget)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Build the cache key for the request.
     *
     * The client IP is hashed so that addresses containing characters unsafe
     * for cache backends (IPv6 addresses such as `::1`) map to a valid key.
     */
    protected function cacheKey(ServerRequestInterface $request): string
    {
        $ip = (string)($request->getServerParams()['REMOTE_ADDR'] ?? '');
        $ip = trim($ip) !== '' ? trim($ip) : 'unknown';

        return $this->prefix . hash('sha256', mb_strtolower($ip));
    }

    /**
     * Read the current window state, starting a fresh one when the cache is
     * empty or the previous window has expired.
     *
     * @return array{count: int, expires: int}
     */
    protected function readState(string $key, int $now): array
    {
        $state = Cache::read($key, $this->cacheConfig);

        if (
            !is_array($state)
            || !isset($state['count'], $state['expires'])
            || (int)$state['expires'] <= $now
        ) {
            return ['count' => 0, 'expires' => $now + $this->window];
        }

        return ['count' => (int)$state['count'], 'expires' => (int)$state['expires']];
    }
}
