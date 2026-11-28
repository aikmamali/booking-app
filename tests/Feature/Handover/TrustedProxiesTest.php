<?php

declare(strict_types=1);

$forwarded = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'demo-8000.app.github.dev', 'X-Forwarded-Port' => '443'];

it('ignores forwarded headers by default', function () use ($forwarded): void {
    config(['app.trusted_proxies' => null]);

    $this->get('/app/login', $forwarded)->assertOk()->assertDontSee('https://demo-8000.app.github.dev', false);
});

it('builds https URLs behind a configured proxy (Codespaces)', function () use ($forwarded): void {
    config(['app.trusted_proxies' => '*']);

    $this->get('/app/login', $forwarded)->assertOk()->assertSee('https://demo-8000.app.github.dev/', false);
});
