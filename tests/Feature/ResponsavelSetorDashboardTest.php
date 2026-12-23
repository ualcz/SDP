<?php

use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Usuario;
use App\Models\Cargo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('cargos', function (Blueprint $table) {
        $table->id();
        $table->string('nome');
        $table->text('descricao')->nullable();
        $table->boolean('is_admin')->default(false);
        $table->json('permissoes')->nullable();
        $table->timestamps();
    });

    Schema::create('usuarios', function (Blueprint $table) {
        $table->id();
        $table->string('nome');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('turma_codigo')->nullable();
        $table->string('role')->default('aluno');
        $table->unsignedBigInteger('cargo_id')->nullable();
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
        $table->timestamps();
    });

    Schema::create('requerimentos', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('usuario_id');
        $table->unsignedBigInteger('setor_id')->nullable();
        $table->string('objetoDoRequerimento');
        $table->text('motivo')->nullable();
        $table->string('status')->nullable();
        $table->timestamps();
    });

    Schema::create('historico_requerimentos', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('requerimento_id');
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('status');
        $table->text('observacao')->nullable();
        $table->boolean('solicita_novo_documento')->default(false);
        $table->string('nome_documento_solicitado')->nullable();
        $table->timestamps();
    });
});

it('renders the sector dashboard with filtered and paginated requests', function () {
    $responsavel = Usuario::create([
        'nome' => 'Responsável',
        'email' => 'responsavel@example.com',
        'password' => Hash::make('password'),
        'role' => 'responsavel',
    ]);

    $setor = Setor::create([
        'setor_sigla' => 'CORES',
        'setor_nome' => 'Coordenação de Registros Escolares',
        'titulo' => 'Requerimentos da CORES',
    ]);
    $responsavel->setoresSobResponsabilidade()->attach($setor->id);

    $aluna = Usuario::create([
        'nome' => 'Ana Silva',
        'email' => 'ana@example.com',
        'password' => Hash::make('password'),
        'turma_codigo' => '2026.1.INFO',
        'role' => 'aluno',
    ]);

    Requerimento::create([
        'usuario_id' => $aluna->id,
        'setor_id' => $setor->id,
        'objetoDoRequerimento' => 'Declaração',
        'motivo' => 'Solicitação de declaração',
        'status' => 'Aberto',
    ]);

    Requerimento::create([
        'usuario_id' => $aluna->id,
        'setor_id' => $setor->id,
        'objetoDoRequerimento' => 'Histórico escolar',
        'motivo' => 'Solicitação concluída',
        'status' => 'Concluído',
    ]);

    Requerimento::create([
        'usuario_id' => $aluna->id,
        'setor_id' => $setor->id,
        'objetoDoRequerimento' => 'Protocolo encerrado',
        'motivo' => 'Solicitação encerrada',
        'status' => 'Encerrado',
    ]);

    $responsePadrao = $this->actingAs($responsavel)
        ->get(route('setor.responsavel.dashboard', $setor->id));

    $responsePadrao->assertOk()
        ->assertSee('Declaração')
        ->assertDontSee('Histórico escolar')
        ->assertDontSee('Protocolo encerrado');

    $response = $this->actingAs($responsavel)
        ->get(route('setor.responsavel.dashboard', $setor->id) . '?aluno=Ana&turma=2026.1&status=Aberto');

    $response->assertOk()
        ->assertSee('Requerimentos do setor')
        ->assertSee('Ana Silva')
        ->assertSee('Declaração')
        ->assertDontSee('Histórico escolar');

    $responseConcluidos = $this->get(route('setor.responsavel.dashboard', $setor->id) . '?status=Concluído');

    $responseConcluidos->assertOk()
        ->assertSee('Histórico escolar')
        ->assertDontSee('Declaração')
        ->assertDontSee('Protocolo encerrado');

    $responseEncerrados = $this->get(route('setor.responsavel.dashboard', $setor->id) . '?status=Encerrado');

    $responseEncerrados->assertOk()
        ->assertSee('Protocolo encerrado')
        ->assertDontSee('Declaração');
});

it('paginates the sector dashboard and preserves filters', function () {
    $responsavel = Usuario::create([
        'nome' => 'Responsável',
        'email' => 'responsavel-paginacao@example.com',
        'password' => Hash::make('password'),
        'role' => 'responsavel',
    ]);

    $setor = Setor::create([
        'setor_sigla' => 'CORES',
        'setor_nome' => 'Coordenação de Registros Escolares',
        'titulo' => 'Requerimentos da CORES',
    ]);
    $responsavel->setoresSobResponsabilidade()->attach($setor->id);

    $aluna = Usuario::create([
        'nome' => 'Ana Paginada',
        'email' => 'ana-paginacao@example.com',
        'password' => Hash::make('password'),
        'turma_codigo' => '2026.1.INFO',
        'role' => 'aluno',
    ]);

    foreach (range(1, 51) as $numero) {
        Requerimento::create([
            'usuario_id' => $aluna->id,
            'setor_id' => $setor->id,
            'objetoDoRequerimento' => "Requerimento {$numero}",
            'motivo' => 'Solicitação paginada',
            'status' => 'Aberto',
        ]);
    }

    $primeiraPagina = $this->actingAs($responsavel)
        ->get(route('setor.responsavel.dashboard', $setor->id) . '?status=Aberto');

    $primeiraPagina->assertOk()
        ->assertViewHas('requerimentos', function ($requerimentos) {
            return $requerimentos->count() === 50
                && $requerimentos->lastPage() === 2
                && $requerimentos->hasPages();
        })
        ->assertSeeText('Página 1 de 2')
        ->assertSeeText('Próxima');

    $segundaPagina = $this->actingAs($responsavel)
        ->get(route('setor.responsavel.dashboard', $setor->id) . '?status=Aberto&page=2');

    $segundaPagina->assertOk()
        ->assertViewHas('requerimentos', function ($requerimentos) {
            return $requerimentos->count() === 1
                && $requerimentos->currentPage() === 2;
        })
        ->assertSeeText('Página 2 de 2')
        ->assertSeeText('Anterior');
});

it('allows an administrative cargo to access and attend a sector without assignment', function () {
    $cargoAdmin = Cargo::create([
        'nome' => 'Gestor administrativo',
        'descricao' => 'Acesso administrativo',
        'is_admin' => true,
        'permissoes' => [],
    ]);

    $usuario = Usuario::create([
        'nome' => 'Administrador por cargo',
        'email' => 'admin-cargo@example.com',
        'password' => Hash::make('password'),
        'role' => 'servidor',
        'cargo_id' => $cargoAdmin->id,
    ]);

    $setor = Setor::create([
        'setor_sigla' => 'SETOR-X',
        'setor_nome' => 'Setor não atribuído',
        'titulo' => 'Requerimentos do Setor X',
    ]);

    $aluno = Usuario::create([
        'nome' => 'Aluno',
        'email' => 'aluno-setor-x@example.com',
        'password' => Hash::make('password'),
        'role' => 'aluno',
    ]);

    Requerimento::create([
        'usuario_id' => $aluno->id,
        'setor_id' => $setor->id,
        'objetoDoRequerimento' => 'Solicitação administrativa',
        'motivo' => 'Teste de acesso',
        'status' => 'Aberto',
    ]);

    expect($usuario->isAdmin())->toBeTrue();

    $this->actingAs($usuario)
        ->get(route('setor.responsavel.dashboard', $setor->id))
        ->assertOk()
        ->assertSee('Solicitação administrativa');
});
