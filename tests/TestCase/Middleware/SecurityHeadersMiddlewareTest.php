<?php
declare(strict_types=1);

namespace App\Test\TestCase\Middleware;

use App\Middleware\SecurityHeadersMiddleware;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Tests for strict nonce-based CSP, security headers, CDN SRI, and FormProtection.
 */
class SecurityHeadersMiddlewareTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Middleware generates a unique per-request CSP nonce, attaches it to the request,
     * omits 'unsafe-inline' from script-src, and includes hardened directives.
     *
     * @return void
     */
    public function testPerRequestNonceAndHardenedCspDirectives(): void
    {
        $middleware = new SecurityHeadersMiddleware();
        $capturedNonces = [];

        $handler = new class ($capturedNonces) implements RequestHandlerInterface {
            /**
             * @var array<int, string>
             */
            public array $nonces;

            /**
             * @param array<int, string> $nonces Reference list of captured nonces.
             */
            public function __construct(array &$nonces)
            {
                $this->nonces = &$nonces;
            }

            /**
             * @param \Psr\Http\Message\ServerRequestInterface $request Request instance.
             * @return \Psr\Http\Message\ResponseInterface
             */
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->nonces[] = (string)$request->getAttribute('cspScriptNonce');

                return new Response();
            }
        };

        $response1 = $middleware->process(new ServerRequest(), $handler);
        $response2 = $middleware->process(new ServerRequest(), $handler);

        $this->assertCount(2, $capturedNonces);
        $this->assertNotEmpty($capturedNonces[0]);
        $this->assertNotSame($capturedNonces[0], $capturedNonces[1]);

        $csp = $response1->getHeaderLine('Content-Security-Policy');
        $csp2 = $response2->getHeaderLine('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'nonce-{$capturedNonces[0]}'", $csp);
        $this->assertStringContainsString("script-src 'self' 'nonce-{$capturedNonces[1]}'", $csp2);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString('frame-src ', $csp);
    }

    /**
     * Rendered public homepage carries nonce-based CSP and zero inline script blocks or handlers.
     *
     * @return void
     */
    public function testPublicHomeResponseHasStrictCspAndNoInlineHandlers(): void
    {
        $this->get('/');

        $this->assertResponseOk();
        $csp = $this->_response->getHeaderLine('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\/=]+'/", $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $csp);

        $body = (string)$this->_response->getBody();
        $this->assertStringNotContainsString('onclick=', $body);
        $this->assertStringNotContainsString('javascript:', $body);
    }

    /**
     * All external CDN tags in public and admin layouts include SRI integrity hashes,
     * Quill is pinned to an exact version, and unused Chart.js/simple-datatables are removed.
     *
     * @return void
     */
    public function testCdnAssetsArePinnedWithSriAndDeadLibrariesRemoved(): void
    {
        $publicLayout = (string)file_get_contents(ROOT . '/templates/layout/public.php');
        $adminLayout = (string)file_get_contents(ROOT . '/templates/layout/admin.php');

        foreach (['public.php' => $publicLayout, 'admin.php' => $adminLayout] as $name => $html) {
            preg_match_all(
                '/<(?:script|link)\b[^>]+(?:src|href)="https:\/\/[^"]+"[^>]*>/i',
                $html,
                $matches,
            );
            $this->assertNotEmpty($matches[0], "Expected CDN tags in {$name}");
            foreach ($matches[0] as $tag) {
                $this->assertStringContainsString(
                    'integrity="sha384-',
                    $tag,
                    "Missing SRI integrity hash on CDN tag in {$name}: {$tag}",
                );
                $this->assertStringContainsString(
                    'crossorigin="anonymous"',
                    $tag,
                    "Missing crossorigin=\"anonymous\" on CDN tag in {$name}: {$tag}",
                );
            }
        }

        $this->assertStringNotContainsString('quill@2/', $adminLayout);
        $this->assertStringContainsString('quill@2.0.3/', $adminLayout);
        $this->assertStringNotContainsString('Chart.min.js', $adminLayout);
        $this->assertStringNotContainsString('simple-datatables', $adminLayout);
        $this->assertStringContainsString("\$this->fetch('script')", $adminLayout);
    }

    /**
     * FormProtection rejects POST requests missing _Token with 400 Bad Request.
     *
     * @return void
     */
    public function testFormProtectionRejectsMissingSecurityToken(): void
    {
        $this->enableCsrfToken();
        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'some-password',
        ]);

        $this->assertResponseCode(400);
    }
}
