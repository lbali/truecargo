<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use TrueCargo\Http\Middleware\IpAllowlistMiddleware;
use TrueCargo\Tests\TestCase;

final class IpAllowlistMiddlewareTest extends TestCase
{
    #[Test]
    public function liste_boşsa_her_ip_kabul_edilir(): void
    {
        config()->set('truecargo.webhook.allowed_ips', []);

        $middleware = new IpAllowlistMiddleware;
        $request = Request::create('/truecargo/webhook/yurtici', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.113.45');

        $response = $middleware->handle($request, fn () => new Response('OK'));

        $this->assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function listede_olan_tam_ip_kabul_edilir(): void
    {
        config()->set('truecargo.webhook.allowed_ips', ['10.0.0.1', '203.0.113.45']);

        $middleware = new IpAllowlistMiddleware;
        $request = Request::create('/truecargo/webhook/yurtici', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.113.45');

        $response = $middleware->handle($request, fn () => new Response('OK'));

        $this->assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function listede_olmayan_ip_403_alır(): void
    {
        config()->set('truecargo.webhook.allowed_ips', ['10.0.0.1']);

        $middleware = new IpAllowlistMiddleware;
        $request = Request::create('/truecargo/webhook/yurtici', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.113.45');

        $this->expectException(HttpException::class);

        $middleware->handle($request, fn () => new Response('OK'));
    }

    #[Test]
    public function cidr_bloğu_doğru_eşleşir(): void
    {
        config()->set('truecargo.webhook.allowed_ips', ['203.0.113.0/24']);

        $middleware = new IpAllowlistMiddleware;
        $request = Request::create('/truecargo/webhook/yurtici', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.113.99');

        $response = $middleware->handle($request, fn () => new Response('OK'));

        $this->assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function cidr_bloğu_dışı_403_alır(): void
    {
        config()->set('truecargo.webhook.allowed_ips', ['203.0.113.0/24']);

        $middleware = new IpAllowlistMiddleware;
        $request = Request::create('/truecargo/webhook/yurtici', 'POST');
        $request->server->set('REMOTE_ADDR', '203.0.114.1');

        $this->expectException(HttpException::class);

        $middleware->handle($request, fn () => new Response('OK'));
    }
}
