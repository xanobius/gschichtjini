<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProxyTest extends TestCase
{
    use RefreshDatabase;

    private function visitorIp(): string
    {
        Route::get('/ip', fn (): string => (string) request()->ip());

        return $this->get('http://advent.test/ip', ['X-Forwarded-For' => '203.0.113.7'])->getContent();
    }

    public function test_forwarded_address_is_ignored_by_default(): void
    {
        $this->assertSame('127.0.0.1', $this->visitorIp());
    }

    public function test_forwarded_address_is_used_behind_a_trusted_proxy(): void
    {
        config(['trustedproxy.proxies' => '*']);
        $this->assertSame('203.0.113.7', $this->visitorIp());
    }

    public function test_links_use_https_even_if_the_proxy_forwards_http(): void
    {
        $this->get('http://advent.test/login')->assertOk()->assertSee('action="https://advent.test/login"', false);
    }
}
