<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            URL::forceScheme('https');
        }

        $appUrl = rtrim((string) config('app.url', ''), '/');
        if ($appUrl !== '') {
            $appPath = rtrim((string) (parse_url($appUrl, PHP_URL_PATH) ?? ''), '/');
            if ($this->app->runningInConsole()) {
                URL::forceRootUrl($appUrl);
            } elseif ($appPath !== '') {
                URL::forceRootUrl(request()->getSchemeAndHttpHost() . $appPath);
            }
        }

        Paginator::useTailwind();
    }
}