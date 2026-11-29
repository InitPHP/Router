<?php

declare(strict_types=1);

namespace Tests\Router\Regression;

/**
 * A route registered for the exact request method is matched before ANY routes,
 * whatever their specificity. A LINK route yields only to an exact-method route
 * on the same path, so a catch-all route never shadows a link.
 */
final class MethodPrecedenceRegressionTest extends RegressionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    public function testExactMethodRouteWinsOverALinkOnTheSamePath(): void
    {
        $router = $this->makeRouter('http://localhost/files/report', 'POST');
        $router->link('/files/report', __FILE__);
        $router->post('/files/report', static fn(): string => 'post');

        $this->assertSame('post', (string) $router->dispatch()->getBody());
    }

    public function testLinkStillServesTheOtherMethodsOnThatPath(): void
    {
        $router = $this->makeRouter('http://localhost/files/report', 'GET');
        $router->link('/files/report', __FILE__);
        $router->post('/files/report', static fn(): string => 'post');

        $this->assertStringStartsWith('<?php', (string) $router->dispatch()->getBody());
    }

    public function testAYieldingLinkHandsOverToTheExactMethodNotToAnAnyRoute(): void
    {
        $router = $this->makeRouter('http://localhost/files/report', 'POST');
        $router->link('/files/report', __FILE__);
        $router->post('/files/report', static fn(): string => 'post');
        $router->any('/{a}/{b}', static fn(): string => 'any');

        $this->assertSame('post', (string) $router->dispatch()->getBody());
    }

    public function testACatchAllExactMethodRouteDoesNotShadowALink(): void
    {
        $router = $this->makeRouter('http://localhost/files/report', 'GET');
        $router->link('/files/report', __FILE__);
        $router->get('/{a}/{b}', static fn(): string => 'catch-all');

        $this->assertStringStartsWith('<?php', (string) $router->dispatch()->getBody());
    }

    public function testExactMethodRouteWinsOverAnyOnTheSamePath(): void
    {
        $router = $this->makeRouter('http://localhost/status', 'GET');
        $router->any('/status', static fn(): string => 'any');
        $router->get('/status', static fn(): string => 'get');

        $this->assertSame('get', (string) $router->dispatch()->getBody());
    }

    public function testExactMethodRouteWinsOverAMoreSpecificAnyRoute(): void
    {
        $router = $this->makeRouter('http://localhost/about', 'GET');
        $router->get('/about', static fn(): string => 'get');
        $router->any('/{page}', static fn(): string => 'any');

        $this->assertSame('get', (string) $router->dispatch()->getBody());
    }

    public function testAnyRouteAnswersWhenNoExactMethodRouteMatches(): void
    {
        $router = $this->makeRouter('http://localhost/about', 'DELETE');
        $router->get('/about', static fn(): string => 'get');
        $router->any('/{page}', static fn(): string => 'any');

        $this->assertSame('any', (string) $router->dispatch()->getBody());
    }
}
