<?php

use App\Http\Middleware\AdmsDeviceGuard;
use App\Http\Middleware\AdmsRawLogger;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'adms.rawlog'    => AdmsRawLogger::class,
            'adms.device'    => AdmsDeviceGuard::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'iclock/*',
            'adms/commands',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
