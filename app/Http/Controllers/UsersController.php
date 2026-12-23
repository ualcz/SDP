<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cargo;
use App\Models\Setor;
use App\Models\Usuario;

class UsersController extends Controller
{
    public function index(){
        $usuarios = Usuario::with(['cargo', 'setoresSobResponsabilidade'])->where('role', '!=', 'aluno')->get();
        $cargos = Cargo::orderByDesc('is_admin')->orderBy('nome')->get();
        $setores = Setor::orderBy('setor_sigla')->get();
        return view('admin.users.index', compact('usuarios', 'cargos', 'setores'));
    }

    public function create(){
        return view('admin.users.register');
    }

    public function store(Request $request){
        $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        Usuario::create([
            'nome' => $request->nome,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => 'servidor',
        ]);
        
        return redirect()->route('admin.users.index')->with('success', 'Usuário cadastrado com sucesso!');
    }

    public function atribuirCargo(Request $request, Usuario $usuario)
    {
        abort_if(
            (int) $usuario->id === (int) $request->user()->id,
            403,
            'Você não pode alterar o próprio cargo.'
        );

        $this->assertServidor($usuario);

        $validated = $request->validate([
            'cargo_id' => 'nullable|exists:cargos,id',
        ]);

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
            ->route('admin.users.index')
            ->with('success', "Cargo atualizado para {$usuario->nome} com sucesso!");
    }

    public function toggleAtivo(Usuario $usuario)
    {
        $this->assertServidor($usuario);

        if ((int) $usuario->id === (int) auth()->id()) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Você não pode desativar o seu próprio usuário.');
        }

        if ($usuario->isAdmin() && $usuario->ativo && !auth()->user()->isAdmin()) {
            abort(403, 'Contas administradoras ativas não podem ser desativadas.');
        }

        $usuario->update([
            'ativo' => !$usuario->ativo,
        ]);

        $estado = $usuario->ativo ? 'ativado' : 'desativado';

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Usuário {$usuario->nome} {$estado} com sucesso!");
    }

    public function atribuirSetores(Request $request, Usuario $usuario)
    {
        $this->assertServidor($usuario);

        $validated = $request->validate([
            'setores' => 'nullable|array',
            'setores.*' => 'exists:setores,id',
        ]);

        $usuario->setoresSobResponsabilidade()->sync($validated['setores'] ?? []);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Setores atualizados para {$usuario->nome} com sucesso!");
    }

    private function assertServidor(Usuario $usuario): void
    {
        abort_if($usuario->isAluno(), 403, 'Esta ação é exclusiva para usuários servidores.');
    }

}
