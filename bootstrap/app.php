<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Daftarkan semua middleware untuk grup 'web' di sini.
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            
            // ✅ Middleware untuk mencegah kembali setelah logout sudah di posisi yang benar.
            \App\Http\Middleware\PreventBackHistory::class, 
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();