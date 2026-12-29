<?php

declare(strict_types=1);

namespace Medox\Sendit;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Medox\Sendit\Console\CheckCommand;
use Medox\Sendit\Http\WebhookController;

class SenditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sendit.php', 'sendit');

        $this->app->singleton(SenditClient::class, fn (Application $app) => new SenditClient(
            $app->make(HttpFactory::class),
            $app->make(CacheFactory::class)->store($app['config']['sendit.cache_store']),
            $app->make(Encrypter::class),
            (string) $app['config']['sendit.base_url'],
            (string) $app['config']['sendit.public_key'],
            (string) $app['config']['sendit.secret_key'],
            (int) $app['config']['sendit.timeout'],
        ));
        $this->app->singleton(Sendit::class);
    }

    public function boot(): void
    {
        if (config('sendit.webhook.enabled')) {
            Route::post((string) config('sendit.webhook.path'), WebhookController::class)
                ->middleware((array) config('sendit.webhook.middleware', []))
                ->name('sendit.webhook');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([CheckCommand::class]);
            $this->publishes([__DIR__.'/../config/sendit.php' => config_path('sendit.php')], 'sendit-config');
        }
    }
}
