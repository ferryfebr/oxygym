<?php

namespace Tests\Feature;

use Tests\TestCase;

class AssetUrlTest extends TestCase
{
    public function test_login_assets_use_https_when_request_comes_from_https_proxy(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'demo.trycloudflare.com',
            ])
            ->get('http://demo.trycloudflare.com/login');

        $response->assertOk();

        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '#https://demo\.trycloudflare\.com/build/assets/app-[^"]+\.css#',
            $html,
        );
        $this->assertStringNotContainsString('http://demo.trycloudflare.com/build/', $html);
        $this->assertStringNotContainsString('localhost:5173', $html);
        $this->assertStringNotContainsString('127.0.0.1:8000', $html);
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $cookies = collect($response->headers->getCookies());
        $this->assertTrue($cookies->contains(fn ($cookie) => $cookie->isSecure()));
    }

    public function test_login_assets_stay_http_on_local_request(): void
    {
        $response = $this->get('http://127.0.0.1:8000/login');

        $response->assertOk();

        $this->assertMatchesRegularExpression(
            '#http://127\.0\.0\.1:8000/build/assets/app-[^"]+\.css#',
            $response->getContent(),
        );
        $response->assertHeaderMissing('Strict-Transport-Security');

        $cookies = collect($response->headers->getCookies());
        $this->assertFalse($cookies->contains(fn ($cookie) => $cookie->isSecure()));
    }
}
