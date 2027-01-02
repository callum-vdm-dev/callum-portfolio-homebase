<?php
declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adds defensive HTTP security headers to every outgoing response.
 */
class SecurityHeadersMiddleware implements MiddlewareInterface
{
    /**
     * Apply security headers to the response produced by inner middleware.
     *
     * @param \Psr\Http\Message\ServerRequestInterface $request The request.
     * @param \Psr\Http\Server\RequestHandlerInterface $handler The request handler.
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $nonce = base64_encode(random_bytes(16));
        $request = $request->withAttribute('cspScriptNonce', $nonce);

        $response = $handler->handle($request);
        $scriptSrc = "script-src 'self' 'nonce-{$nonce}' "
            . 'https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://use.fontawesome.com';
        $styleSrc = "style-src 'self' 'unsafe-inline' "
            . 'https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://fonts.googleapis.com';
        $frameSrc = "frame-src 'self' "
            . 'https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com';

        $csp = implode('; ', [
            "default-src 'self'",
            $scriptSrc,
            $styleSrc,
            "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net",
            "img-src 'self' data:",
            "connect-src 'self'",
            $frameSrc,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);

        return $response
            ->withHeader('X-Frame-Options', 'SAMEORIGIN')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload')
            ->withHeader('Content-Security-Policy', $csp);
    }
}
