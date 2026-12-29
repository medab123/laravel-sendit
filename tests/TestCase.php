<?php

declare(strict_types=1);

namespace Medox\Sendit\Tests;

use Illuminate\Support\Facades\Http;
use Medox\Sendit\SenditServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected const API = 'https://app.sendit.ma/api/v1/';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [SenditServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('cache.default', 'array');
        $app['config']->set('sendit.public_key', 'public-test');
        $app['config']->set('sendit.secret_key', 'secret-test');
    }

    /** @return array<string, mixed> */
    protected function loginBody(string $token = 'token-1'): array
    {
        return ['success' => true, 'message' => 'ok', 'data' => ['token' => $token, 'name' => 'shop@example.test']];
    }
}
