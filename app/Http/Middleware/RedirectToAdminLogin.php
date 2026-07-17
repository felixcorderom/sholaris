<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToAdminLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('filament.admin.auth.login');
        }

        if (! auth()->user()->hasRole('teacher')) {
            abort(403, 'Acceso restringido al portal del docente.');
        }

        return $next($request);
    }
}
