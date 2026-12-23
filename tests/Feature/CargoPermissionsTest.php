<?php

use App\Models\Cargo;
use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Usuario;
use App\Http\Controllers\ResponsavelSetorController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Services\SuapService;
use App\Services\Suap\SuapSyncService;

beforeEach(function () {
    Schema::create('cargos', function (Blueprint $table) {
        $table->id();
        $table->string('nome')->unique();
        $table->string('descricao')->nullable();
        $table->boolean('is_admin')->default(false);
        $table->json('permissoes')->nullable();
        $table->timestamps();
    });

    Schema::create('usuarios', function (Blueprint $table) {
        $table->id();
        $table->string('matricula')->nullable();
        $table->string('nome');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('role')->default('aluno');
        $table->foreignId('cargo_id')->nullable();
        $table->boolean('ativo')->default(true);
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('setores', function (Blueprint $table) {
        $table->id();
        $table->string('setor_sigla');
        $table->string('setor_nome');
        $table->string('titulo');
        $table->boolean('ativo')->default(true);
        $table->timestamps();
    });

    Schema::create('setor_responsavel', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('setor_id');
        $table->unsignedBigInteger('usuario_id');
    });

    Schema::create('requerimentos', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('usuario_id');
        $table->unsignedBigInteger('setor_id')->nullable();
        $table->string('objetoDoRequerimento');
        $table->timestamps();
    });

    Route::middleware(['web', 'auth', 'permission:gerenciar_usuarios'])
        ->get('/_tests/administracao', fn () => response('ok'))
        ->name('tests.admin');
    Route::middleware(['web', 'auth', 'role:aluno'])
        ->get('/_tests/aluno', fn () => response('ok'))
        ->name('tests.aluno');
    Route::middleware(['web', 'auth', 'role:admin,professor,servidor'])
        ->get('/_tests/equipe', fn () => response('ok'))
        ->name('tests.staff');
    Route::middleware(['web', 'auth'])
        ->get('/_tests/ativo', fn () => response('ok'))
        ->name('tests.active');
    Route::middleware(['web', 'auth', 'responsavel'])
        ->get('/_tests/responsavel', fn () => response('ok'))
        ->name('tests.responsavel');
});

function criarUsuarioPermissoes(string $role, ?Cargo $cargo = null, bool $ativo = true): Usuario
{
    return Usuario::create([
        'nome' => ucfirst($role),
        'email' => $role . '-' . uniqid() . '@example.com',
        'password' => Hash::make('password'),
        'role' => $role,
        'cargo_id' => $cargo?->id,
        'ativo' => $ativo,
    ]);
}

it('does not let students use administrative permissions or the staff bypass', function () {
    $cargo = Cargo::create([
        'nome' => 'Cargo com permissão administrativa',
        'is_admin' => true,
        'permissoes' => ['gerenciar_usuarios'],
    ]);
    $aluno = criarUsuarioPermissoes('aluno', $cargo);

    expect($aluno->isAdmin())->toBeFalse()
        ->and($aluno->temPermissao('gerenciar_usuarios'))->toBeFalse();

    $this->actingAs($aluno)->get('/_tests/aluno')->assertOk();
    $this->get('/_tests/administracao')->assertForbidden();
    $this->get('/_tests/equipe')->assertForbidden();

    $administrador = criarUsuarioPermissoes('admin');
    $this->actingAs($administrador)->get('/_tests/equipe')->assertOk();
    $this->get('/_tests/aluno')->assertForbidden();
});

it('blocks assigning cargos to students and limits admin cargo changes to admins', function () {
    $adminCargo = Cargo::create([
        'nome' => 'Administrador',
        'is_admin' => true,
        'permissoes' => [],
    ]);
    $admin = criarUsuarioPermissoes('admin');
    $aluno = criarUsuarioPermissoes('aluno');
    $servidor = criarUsuarioPermissoes('servidor');

    $this->actingAs($admin)
        ->patch(route('admin.users.atribuir-cargo', $aluno), ['cargo_id' => $adminCargo->id])
        ->assertForbidden();

    $cargoGerente = Cargo::create([
        'nome' => 'Gerente de usuários',
        'is_admin' => false,
        'permissoes' => ['gerenciar_usuarios', 'gerenciar_cargos'],
    ]);
    $gerente = criarUsuarioPermissoes('servidor', $cargoGerente);

    $this->actingAs($gerente)
        ->patch(route('admin.users.atribuir-cargo', $servidor), ['cargo_id' => $adminCargo->id])
        ->assertForbidden();

    $this->actingAs($gerente)
        ->post(route('admin.cargos.store'), [
            'nome' => 'Novo administrador',
            'is_admin' => 1,
        ])
        ->assertForbidden();

    expect($servidor->fresh()->cargo_id)->toBeNull();
});

it('assigns the default Admin cargo to existing admin accounts', function () {
    $adminCargo = Cargo::create([
        'nome' => 'Admin',
        'is_admin' => true,
        'permissoes' => [],
    ]);
    $admin = criarUsuarioPermissoes('admin');

    $migration = require base_path('database/migrations/2026_12_23_000002_assign_default_admin_cargo_to_admin_users.php');
    $migration->up();

    expect($admin->fresh()->cargo_id)->toBe($adminCargo->id);
});

it('prevents managers from deactivating active administrators', function () {
    $cargoGerente = Cargo::create([
        'nome' => 'Gerente de usuários',
        'is_admin' => false,
        'permissoes' => ['gerenciar_usuarios'],
    ]);
    $gerente = criarUsuarioPermissoes('servidor', $cargoGerente);
    $adminAtivo = criarUsuarioPermissoes('admin');

    $this->actingAs($gerente)
        ->patch(route('admin.users.toggle-ativo', $adminAtivo))
        ->assertForbidden();

    expect($adminAtivo->fresh()->ativo)->toBeTrue();

    $adminInativo = criarUsuarioPermissoes('admin', null, false);
    $this->patch(route('admin.users.toggle-ativo', $adminInativo))
        ->assertRedirect(route('admin.users.index'));

    expect($adminInativo->fresh()->ativo)->toBeTrue();
});

it('allows administrators to deactivate other administrators but not themselves', function () {
    $admin = criarUsuarioPermissoes('admin');
    $outroAdmin = criarUsuarioPermissoes('admin');

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-ativo', $outroAdmin))
        ->assertRedirect(route('admin.users.index'));

    expect($outroAdmin->fresh()->ativo)->toBeFalse();

    $this->patch(route('admin.users.toggle-ativo', $admin))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error');

    expect($admin->fresh()->ativo)->toBeTrue();
});

it('shows the deactivation button for another administrator to an admin viewer', function () {
    $adminCargo = Cargo::create([
        'nome' => 'Admin',
        'is_admin' => true,
        'permissoes' => [],
    ]);
    $admin = criarUsuarioPermissoes('admin', $adminCargo);
    $outroAdmin = criarUsuarioPermissoes('admin', $adminCargo);
    $this->actingAs($admin);

    $html = view('admin.users.index', [
        'usuarios' => Usuario::with(['cargo', 'setoresSobResponsabilidade'])->get(),
        'cargos' => Cargo::withCount('usuarios')->get(),
        'setores' => Setor::all(),
        'errors' => new \Illuminate\Support\MessageBag(),
    ])->render();

    expect($html)->toContain(route('admin.users.toggle-ativo', $outroAdmin))
        ->and($html)->not->toContain('title="Contas administradoras ativas são protegidas contra desativação"');
});

it('lets users with only sector-assignment permission manage sector links without user administration actions', function () {
    $cargo = Cargo::create([
        'nome' => 'Atribuidor de setores',
        'is_admin' => false,
        'permissoes' => ['atribuir_servidores_setor'],
    ]);
    $atribuidor = criarUsuarioPermissoes('servidor', $cargo);
    $servidor = criarUsuarioPermissoes('servidor');
    $setor = Setor::create([
        'setor_sigla' => 'TESTE',
        'setor_nome' => 'Setor de teste',
        'titulo' => 'Setor de teste',
    ]);

    $this->actingAs($atribuidor)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Atribuir Setor')
        ->assertDontSee('Novo usuário')
        ->assertDontSee('Atribuir Cargo')
        ->assertDontSee('Desativar');

    $this->patch(route('admin.users.toggle-ativo', $servidor))->assertForbidden();
    $this->patch(route('admin.users.atribuir-cargo', $servidor))->assertForbidden();

    $this->patch(route('admin.users.atribuir-setores', $servidor), [
        'setores' => [$setor->id],
    ])->assertRedirect(route('admin.users.index'));

    expect($servidor->fresh()->setoresSobResponsabilidade->modelKeys())->toBe([$setor->id]);
});

it('prevents other administrators from changing or deleting the default Admin cargo', function () {
    $adminCargoPadrao = Cargo::create([
        'nome' => 'Admin',
        'is_admin' => true,
        'permissoes' => [],
    ]);
    $admin = criarUsuarioPermissoes('admin');

    $this->actingAs($admin)
        ->put(route('admin.cargos.update', $adminCargoPadrao), [
            'nome' => 'Cargo alterado',
            'is_admin' => false,
            'permissoes' => [],
        ])
        ->assertForbidden();

    $this->delete(route('admin.cargos.destroy', $adminCargoPadrao))
        ->assertForbidden();

    expect($adminCargoPadrao->fresh()->nome)->toBe('Admin')
        ->and($adminCargoPadrao->fresh()->is_admin)->toBeTrue();
});

it('reassigns existing admin-role users to the default Admin cargo', function () {
    $adminCargo = Cargo::create([
        'nome' => 'Admin',
        'is_admin' => false,
        'permissoes' => [],
    ]);
    $responsavelCargo = Cargo::create([
        'nome' => 'Responsável de setor',
        'is_admin' => false,
        'permissoes' => [],
    ]);
    $admin = criarUsuarioPermissoes('admin', $responsavelCargo);

    $migration = require base_path('database/migrations/2026_12_23_000003_reassign_existing_admins_to_default_admin_cargo.php');
    $migration->up();

    expect($admin->fresh()->cargo_id)->toBe($adminCargo->id)
        ->and($adminCargo->fresh()->is_admin)->toBeTrue();
});

it('does not allow assigning the default Admin cargo through either assignment endpoint', function () {
    $adminCargo = Cargo::create([
        'nome' => 'Admin',
        'is_admin' => true,
        'permissoes' => [],
    ]);
    $admin = criarUsuarioPermissoes('admin');
    $outroUsuario = criarUsuarioPermissoes('servidor');

    $this->actingAs($admin)
        ->patch(route('admin.users.atribuir-cargo', $outroUsuario), [
            'cargo_id' => $adminCargo->id,
        ])
        ->assertForbidden();

    $this->post(route('admin.cargos.atribuir'), [
        'usuario_id' => $outroUsuario->id,
        'cargo_id' => $adminCargo->id,
    ])->assertForbidden();

    expect($outroUsuario->fresh()->cargo_id)->toBeNull();
});

it('renders sector general details read-only for cargos that only create request objects', function () {
    $cargo = Cargo::create([
        'nome' => 'Criador de objetos',
        'is_admin' => false,
        'permissoes' => ['criar_objeto_requerimento'],
    ]);
    $usuario = criarUsuarioPermissoes('servidor', $cargo);
    $setor = Setor::create([
        'setor_sigla' => 'CORES',
        'setor_nome' => 'Coordenação de Registros Escolares',
        'titulo' => 'Requerimento CORES',
    ]);
    $responsavel = criarUsuarioPermissoes('servidor');
    $setor->responsaveis()->attach($responsavel->id);

    $this->actingAs($usuario);
    $html = view('admin.setor.partials.dados-gerais', [
        'modelo' => $setor,
        'usuarios' => collect(),
    ])->render();

    expect($html)->toContain('Dados gerais em modo de leitura')
        ->and($html)->toContain('Responsáveis pelo setor')
        ->and($html)->toContain('Servidor')
        ->and($html)->not->toContain('name="responsaveis[]"')
        ->and($html)->not->toContain('Salvar Dados Gerais')
        ->and($html)->not->toContain('<form');
});

it('prevents users from changing their own cargo through either assignment endpoint', function () {
    $adminCargo = Cargo::create([
        'nome' => 'Admin',
        'is_admin' => true,
        'permissoes' => [],
    ]);
    $admin = criarUsuarioPermissoes('admin', $adminCargo);
    $otherCargo = Cargo::create([
        'nome' => 'Outro cargo',
        'is_admin' => false,
        'permissoes' => [],
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.users.atribuir-cargo', $admin), ['cargo_id' => $otherCargo->id])
        ->assertForbidden();

    $this->post(route('admin.cargos.atribuir'), [
        'usuario_id' => $admin->id,
        'cargo_id' => $otherCargo->id,
    ])->assertForbidden();

    expect($admin->fresh()->cargo_id)->toBe($adminCargo->id);
});

it('prevents users from editing or deleting their own cargo definition', function () {
    $cargo = Cargo::create([
        'nome' => 'Cargo próprio',
        'is_admin' => false,
        'permissoes' => ['gerenciar_cargos'],
    ]);
    $usuario = criarUsuarioPermissoes('servidor', $cargo);

    $this->actingAs($usuario)
        ->put(route('admin.cargos.update', $cargo), [
            'nome' => 'Cargo alterado',
            'permissoes' => [],
        ])
        ->assertForbidden();

    $this->delete(route('admin.cargos.destroy', $cargo))
        ->assertForbidden();

    expect($cargo->fresh()->nome)->toBe('Cargo próprio');
});

it('rejects users marked inactive from existing authenticated sessions', function () {
    $usuario = criarUsuarioPermissoes('servidor', ativo: false);

    $this->actingAs($usuario)
        ->get('/_tests/ativo')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('rejects inactive users at login', function () {
    $usuario = criarUsuarioPermissoes('servidor', ativo: false);
    $this->mock(SuapService::class);
    $this->mock(SuapSyncService::class);

    $this->post('/login', [
        'login' => $usuario->email,
        'password' => 'password',
    ])->assertRedirect()->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('redirects administrators who are sector responsibles to the admin dashboard', function () {
    $admin = criarUsuarioPermissoes('admin');
    $setor = Setor::create([
        'setor_sigla' => 'TESTE',
        'setor_nome' => 'Setor de teste',
        'titulo' => 'Setor de teste',
    ]);
    $admin->setoresSobResponsabilidade()->attach($setor->id);

    $this->post('/login', [
        'login' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));
});

it('does not let students generate another students request receipt', function () {
    $owner = criarUsuarioPermissoes('aluno');
    $otherStudent = criarUsuarioPermissoes('aluno');
    $setor = Setor::create([
        'setor_sigla' => 'TESTE',
        'setor_nome' => 'Setor de teste',
        'titulo' => 'Setor de teste',
    ]);

    $requerimentoId = DB::table('requerimentos')->insertGetId([
        'usuario_id' => $owner->id,
        'setor_id' => $setor->id,
        'objetoDoRequerimento' => 'Declaração',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($otherStudent)
        ->get("/requerimentos/{$requerimentoId}/gerar-comprovante")
        ->assertForbidden();
});

it('allows assigned responsible users to handle and forward requests without separate permissions', function () {
    $cargo = Cargo::create([
        'nome' => 'Cargo legado sem permissões de ação',
        'is_admin' => false,
        'permissoes' => ['visualizar_requerimento_outro_setor', 'encaminhar_requerimentos'],
    ]);
    $usuario = criarUsuarioPermissoes('servidor', $cargo);
    $setor = Setor::create([
        'setor_sigla' => 'TESTE',
        'setor_nome' => 'Setor de teste',
        'titulo' => 'Setor de teste',
    ]);

    expect($usuario->temPermissao('visualizar_requerimento_outro_setor'))->toBeFalse();
    expect($usuario->temPermissao('encaminhar_requerimentos'))->toBeFalse();
    $this->actingAs($usuario)->get('/_tests/responsavel')->assertForbidden();

    $usuario->setoresSobResponsabilidade()->attach($setor->id);
    $this->get('/_tests/responsavel')->assertOk();

    $requerimento = new Requerimento();
    $requerimento->id = 1;
    $requerimento->setor_id = $setor->id;

    expect(fn () => app(ResponsavelSetorController::class)->atualizarStatus(
        Request::create('/setor/requerimentos', 'PATCH'),
        $setor,
        $requerimento
    ))->toThrow(\Illuminate\Validation\ValidationException::class);

    expect(fn () => app(ResponsavelSetorController::class)->encaminhar(
        Request::create('/setor/requerimentos', 'POST'),
        $setor,
        $requerimento
    ))->toThrow(\Illuminate\Validation\ValidationException::class);
});

it('preserves sector actions for existing responsible users without cargos', function () {
    $responsavel = criarUsuarioPermissoes('servidor');
    $aluno = criarUsuarioPermissoes('aluno');
    $setor = Setor::create([
        'setor_sigla' => 'TESTE',
        'setor_nome' => 'Setor de teste',
        'titulo' => 'Setor de teste',
    ]);
    $responsavel->setoresSobResponsabilidade()->attach($setor->id);
    $aluno->setoresSobResponsabilidade()->attach($setor->id);

    $migration = require base_path('database/migrations/2026_12_23_000000_assign_default_cargo_to_existing_sector_responsibles.php');
    $migration->up();

    expect($responsavel->fresh()->cargo->permissoes)
        ->toBe([])
        ->and($aluno->fresh()->cargo_id)->toBeNull();
});

it('does not let create-object permission grant sector-edit routes', function () {
    $cargo = Cargo::create([
        'nome' => 'Criador de objetos',
        'is_admin' => false,
        'permissoes' => ['criar_objeto_requerimento'],
    ]);
    $usuario = criarUsuarioPermissoes('servidor', $cargo);

    $this->actingAs($usuario)
        ->post('/admin/setores', [
            'titulo' => 'Setor de teste',
            'setor_sigla' => 'TESTE',
            'setor_nome' => 'Setor de teste',
        ])
        ->assertForbidden();
});

it('does not accept sector-responsible assignments from sector create or edit forms', function () {
    $admin = criarUsuarioPermissoes('admin');
    $responsavelAtual = criarUsuarioPermissoes('servidor');
    $responsavelNovo = criarUsuarioPermissoes('servidor');
    $setor = Setor::create([
        'setor_sigla' => 'TESTE',
        'setor_nome' => 'Setor de teste',
        'titulo' => 'Setor de teste',
    ]);
    $setor->responsaveis()->attach($responsavelAtual->id);

    $this->actingAs($admin)
        ->post(route('admin.setores.store'), [
            'titulo' => 'Novo setor',
            'setor_sigla' => 'NOVO',
            'setor_nome' => 'Novo setor',
            'responsaveis' => [$responsavelNovo->id],
        ])
        ->assertSessionHasErrors('responsaveis');

    $this->put(route('admin.setores.update', $setor->id), [
        'titulo' => 'Setor atualizado',
        'setor_sigla' => 'TESTE',
        'setor_nome' => 'Setor de teste',
        'responsaveis' => [$responsavelNovo->id],
    ])->assertSessionHasErrors('responsaveis');

    expect($setor->fresh()->responsaveis->modelKeys())->toBe([$responsavelAtual->id]);
});
