<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CompanyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->is_super_admin && !$user->company_id) {
            auth()->logout();
            return redirect()->route('login')->with('error', 'Usuario sin empresa asignada.');
        }

        if ($user && $user->company && !$user->company->is_active) {
            auth()->logout();
            return redirect()->route('login')->with('error', 'La empresa está desactivada.');
        }

        if ($user && $user->company_id && !$user->is_active) {
            auth()->logout();
            return redirect()->route('login')->with('error', 'Tu cuenta está desactivada.');
        }

        return $next($request);
    }
}
