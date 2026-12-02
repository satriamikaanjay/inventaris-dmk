<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // [KUIZ-MIDDLEWARE] Registrasi terpusat semua Middleware di Laravel 11/12 (pengganti Kernel.php)
    ->withMiddleware(function (Middleware $middleware): void {
        // [KUIZ-MIDDLEWARE] Percayai IP asli dari proxy lokal agar Rate Limiter & WAF membaca IP client yang benar
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        // [KUIZ-MIDDLEWARE] Pengecualian verifikasi CSRF khusus endpoint generate QR
        $middleware->validateCsrfTokens(except: [
            'masteradmin/generate-qr*',
            'admin/generate-qr*',
        ]);
        // [KUIZ-MIDDLEWARE] Global Prepend: dijalankan PALING AWAL sebelum route & session (tahap 'edge': cek IP ban, anti-DoS, scanner, path traversal)
        $middleware->prepend([
            \Illuminate\Http\Middleware\TrustProxies::class,
            \App\Http\Middleware\SecurityShieldMiddleware::class . ':edge',
        ]);

        // [KUIZ-MIDDLEWARE] Group Middleware 'web': berjalan di setiap route web (tahap 'payload': cek XSS/SQLi/Upload PHP + Telemetry + Emergency Lock)
        $middleware->web(append: [
            \App\Http\Middleware\SecurityShieldMiddleware::class . ':payload',
            \App\Http\Middleware\SystemTelemetryMiddleware::class,
        ]);

        // [KUIZ-MIDDLEWARE] Group Middleware 'api': proteksi WAF & pencatatan aktivitas untuk endpoint API/Mobile
        $middleware->api(append: [
            \App\Http\Middleware\SecurityShieldMiddleware::class . ':payload',
            \App\Http\Middleware\SystemTelemetryMiddleware::class,
        ]);

        // [KUIZ-MIDDLEWARE] Alias Route Middleware: dipanggil di routes/web.php sebagai ->middleware(['auth', 'role:master_admin']) atau 'login.attempt'
        $middleware->alias([
            'role'          => \App\Http\Middleware\RoleMiddleware::class,
            'login.attempt' => \App\Http\Middleware\LoginAttemptMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();