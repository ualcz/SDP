<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminCargoController extends Controller
{
    public function index()
    {
        $cargos = Cargo::withCount('usuarios')->orderByDesc('is_admin')->orderBy('nome')->get();
        $servidores = Usuario::whereIn('role', ['admin', 'professor', 'servidor'])
            ->with('cargo')
            ->orderBy('nome')
            ->get();
        $permissoesDisponiveis = Cargo::PERMISSOES_DISPONIVEIS;

        return view('admin.cargos.index', compact('cargos', 'servidores', 'permissoesDisponiveis'));
    }

    public function store(Request $request)
    {
        $permissoesValidas = array_keys(Cargo::PERMISSOES_DISPONIVEIS);

        $validated = $request->validate([
            'nome' => 'required|string|max:100|unique:cargos,nome',
            'descricao' => 'nullable|string|max:255',
            'is_admin' => 'nullable|boolean',
            'permissoes' => 'nullable|array',
            'permissoes.*' => [Rule::in($permissoesValidas)],
        ]);

        $isAdmin = $request->boolean('is_admin');
        abort_if(
            $isAdmin && !$request->user()->isAdmin(),
            403,
            'Somente administradores podem criar cargos de administrador.'
        );

        Cargo::create([
            'nome' => $validated['nome'],
            'descricao' => $validated['descricao'] ?? null,
            'is_admin' => $isAdmin,
            'permissoes' => $isAdmin ? $permissoesValidas : ($validated['permissoes'] ?? []),
        ]);

        return redirect()
            ->route('admin.cargos.index')
            ->with('success', 'Cargo criado com sucesso!');
    }

    public function update(Request $request, Cargo $cargo)
    {
        abort_if(
            $cargo->isDefaultAdmin(),
            403,
            'O cargo padrão Admin não pode ser alterado.'
        );

        abort_if(
            (int) $request->user()->cargo_id === (int) $cargo->id,
            403,
            'Você não pode alterar as configurações do próprio cargo.'
        );

        $permissoesValidas = array_keys(Cargo::PERMISSOES_DISPONIVEIS);

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:100', Rule::unique('cargos', 'nome')->ignore($cargo->id)],
            'descricao' => 'nullable|string|max:255',
            'is_admin' => 'nullable|boolean',
            'permissoes' => 'nullable|array',
            'permissoes.*' => [Rule::in($permissoesValidas)],
        ]);

        $isAdmin = $request->boolean('is_admin');
        abort_if(
            ($isAdmin || $cargo->is_admin) && !$request->user()->isAdmin(),
            403,
            'Somente administradores podem alterar cargos de administrador.'
        );

        $cargo->update([
            'nome' => $validated['nome'],
            'descricao' => $validated['descricao'] ?? null,
            'is_admin' => $isAdmin,
            'permissoes' => $isAdmin ? $permissoesValidas : ($validated['permissoes'] ?? []),
        ]);

        return redirect()
            ->route('admin.cargos.index')
            ->with('success', 'Cargo atualizado com sucesso!');
    }

    public function destroy(Request $request, Cargo $cargo)
    {
        abort_if(
            $cargo->isDefaultAdmin(),
            403,
            'O cargo padrão Admin não pode ser excluído.'
        );

        abort_if(
            (int) $request->user()->cargo_id === (int) $cargo->id,
            403,
            'Você não pode excluir o próprio cargo.'
        );

        abort_if(
            $cargo->is_admin && !$request->user()->isAdmin(),
            403,
            'Somente administradores podem remover cargos de administrador.'
        );

        $cargo->delete();

        return redirect()
            ->route('admin.cargos.index')
            ->with('success', 'Cargo removido com sucesso!');
    }

    public function atribuirUsuario(Request $request)
    {
        $validated = $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
            'cargo_id' => 'nullable|exists:cargos,id',
        ]);

        $usuario = Usuario::findOrFail($validated['usuario_id']);
        abort_if(
            (int) $usuario->id === (int) $request->user()->id,
            403,
            'Você não pode alterar o próprio cargo.'
        );
        abort_if($usuario->isAluno(), 403, 'Cargos administrativos não podem ser atribuídos a alunos.');

        $cargo = !empty($validated['cargo_id']) ? Cargo::findOrFail($validated['cargo_id']) : null;
        abort_if(
            $cargo?->isDefaultAdmin(),
            403,
            'O cargo padrão Admin não pode ser atribuído a outros usuários.'
        );

        abort_if(
            ($cargo?->is_admin || $usuario->cargo?->is_admin) && !$request->user()->isAdmin(),
            403,
            'Somente administradores podem atribuir cargos de administrador.'
        );

        $usuario->update([
            'cargo_id' => $cargo?->id,
        ]);

        return redirect()
            ->route('admin.cargos.index')
            ->with('success', "Cargo atribuído a {$usuario->nome} com sucesso!");
    }

}
