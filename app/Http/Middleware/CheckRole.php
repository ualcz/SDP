<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            return redirect()->route('home');
        }

        $user = Auth::user();

        $userRole = trim(strtolower($user->role));

        $roles = array_map(fn($role) => strtolower(trim($role)), $roles);

        if (in_array($userRole, $roles, true)) {
            return $next($request);
        }

        if ($user->isAdmin() && !in_array('aluno', $roles, true)) {
            return $next($request);
        }

        abort(403, 'Acesso não autorizado.');
    }
}