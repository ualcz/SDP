<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissoes): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->guest(route('login'));
        }

        if ($user->isAluno()) {
            abort(403, 'Alunos não podem acessar funções administrativas.');
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        foreach ($permissoes as $permissao) {
            if ($user->temPermissao($permissao)) {
                return $next($request);
            }
        }

        abort(403, 'Você não tem permissão para acessar esta funcionalidade.');
    }
}
