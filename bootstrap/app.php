<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\SecurityHeaders;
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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // A broken business rule is the user's input, not a server fault:
        // don't log it and answer 422 with its (user-facing) message.
        // Livewire/Filament requests never get here — AppServiceProvider
        // turns them into a notification first.
        $exceptions->dontReport(BusinessRuleException::class);

        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => ['general' => [$e->getMessage()]],
                ], 422);
            }

            return back()->withInput()->withErrors(['general' => $e->getMessage()]);
        });
    })->create();
