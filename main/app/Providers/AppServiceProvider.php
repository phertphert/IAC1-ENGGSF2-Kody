<?php

namespace App\Providers;

use App\Mail\MailgunApiTransport;
use App\Services\Engagement\ApplicationChrome;
use App\Services\Publishing\AccessSettings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('http.force_https') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Mail::extend('mailgun-api', function (array $config): MailgunApiTransport {
            return new MailgunApiTransport(
                domain: (string) ($config['domain'] ?? ''),
                secret: (string) ($config['secret'] ?? ''),
                endpoint: (string) ($config['endpoint'] ?? 'api.mailgun.net'),
                timeout: (int) ($config['timeout'] ?? 10),
            );
        });

        View::composer('layouts.base', function ($view): void {
            $view->with('chrome', app(ApplicationChrome::class)->snapshot(request(), $view->getData()));
        });
        View::composer(['content.editor', 'content.course-editor', 'challenges.editor'], function ($view): void {
            $view->with('accessModules', app(AccessSettings::class)->options(auth()->user()));
        });
    }
}
