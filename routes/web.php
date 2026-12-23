<?php

use App\Http\Controllers\AdminCargoController;
use App\Http\Controllers\AdminDashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\EnvioEmailController;
use App\Http\Controllers\RequerimentoController;
use App\Http\Controllers\RequerimentoPdfController;
use App\Http\Controllers\AdminConsultaController;
use App\Http\Controllers\AdminSetorController;
use App\Http\Controllers\ResponsavelSetorController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\DocumentoRequerimentoController;
use App\Http\Controllers\DocumentoAssuntoController;
use App\Http\Controllers\ModeloController;
use App\Http\Controllers\ReportController;


/*
|--------------------------------------------------------------------------
| REDIRECIONAMENTO INICIAL
|--------------------------------------------------------------------------
*/
// Route::redirect('/', '/login');
Route::get('/', function () {
    if (auth()->check()) {
        $usuario = auth()->user();
        if ($usuario->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if ($usuario->isServidor()) {
            return redirect()->route('servidor.dashboard');
        }
        if ($usuario->ehResponsavel()) {
            $setor = $usuario->setoresSobResponsabilidade()->first();
            return $setor
                ? redirect()->route('setor.responsavel.dashboard', $setor->id)
                : redirect()->route('admin.setores.index');
        }
        return redirect()->route('requerimentos.aluno.novo');
    }
    // Visitante: carrega a home com os setores disponíveis no topo
    $modelos = \App\Models\Setor::obterSetoresFormatados();
    $isGuest = true;
    return view('home', compact('modelos', 'isGuest'));
})->name('home');

Route::get('/home', function () {
    return view('home');
})->name('home-menu');

/*
|--------------------------------------------------------------------------
| LOGIN & AUTENTICAÇÃO
|--------------------------------------------------------------------------
| Admin: email + senha local
| Aluno / Servidor: matrícula + senha SUAP
*/
Route::get('/login', function (Illuminate\Http\Request $request) {
    // Preserva a URL pretendida antes do login (vinda do botão de setor na página pública)
    if ($request->filled('redirect')) {
        session(['url.intended' => $request->input('redirect')]);
    }
    if (auth()->check()) {
        $usuario = auth()->user();
        if ($usuario->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if ($usuario->isServidor()) {
            return redirect()->route('servidor.dashboard');
        }
        if ($usuario->ehResponsavel()) {
            $setor = $usuario->setoresSobResponsabilidade()->first();
            return $setor
                ? redirect()->route('setor.responsavel.dashboard', $setor->id)
                : redirect()->route('admin.setores.index');
        }
        return redirect()->route('requerimentos.aluno.novo');
    }
    return view('auth.login');
})->name('login');

Route::get('/report', [ReportController::class, 'report'])->name('report');
Route::post('/report', [ReportController::class, 'store'])->name('send.report');

Route::post('/login', [LoginController::class, 'login']);

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| PAINEL ADMINISTRATIVO
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'permission:editar_setores'])->group(function () {
    Route::post('/admin/notifications/update', [AdminDashboardController::class, 'updateNotifications'])->name('admin.notifications.update');
    Route::get('/admin/setores/criar', [AdminSetorController::class, 'create'])->name('admin.setores.create');
    Route::post('/admin/setores', [AdminSetorController::class, 'store'])->name('admin.setores.store');
    Route::put('/admin/setores/{id}', [AdminSetorController::class, 'update'])->name('admin.setores.update');
    Route::put('/admin/modelos/{id}', [AdminSetorController::class, 'update'])->name('admin.modelos.update');
});

Route::middleware(['auth', 'permission:editar_setores,criar_objeto_requerimento'])->group(function () {
    Route::get('/admin/modelos', [AdminSetorController::class, 'index'])->name('admin.modelos.index');
    Route::get('/admin/setores/{id}/editar', [AdminSetorController::class, 'edit'])->name('admin.setores.edit');
    Route::get('/admin/modelos/{id}/editar', [AdminSetorController::class, 'edit'])->name('admin.modelos.edit');
});

Route::middleware(['auth', 'permission:criar_objeto_requerimento'])->group(function () {
    Route::get('/admin/setores/{id}/assuntos/criar', [AdminSetorController::class, 'createAssunto'])->name('admin.setores.assuntos.create');
    Route::post('/admin/setores/{id}/assuntos', [AdminSetorController::class, 'storeAssunto'])->name('admin.setores.assuntos.store');
    Route::put('/admin/assuntos/{id}', [AdminSetorController::class, 'updateAssunto'])->name('admin.assuntos.update');
    Route::delete('/admin/assuntos/{id}', [AdminSetorController::class, 'destroyAssunto'])->name('admin.assuntos.destroy');
    Route::post('/admin/assuntos/{assuntoId}/documentos', [AdminSetorController::class, 'storeDocumento'])->name('admin.documentos.store');
    Route::put('/admin/documentos/{id}', [AdminSetorController::class, 'updateDocumento'])->name('admin.documentos.update');
    Route::delete('/admin/documentos/{id}', [AdminSetorController::class, 'destroyDocumento'])->name('admin.documentos.destroy');
    Route::get('/admin/documentos/{id}/visualizar-modelo', [AdminSetorController::class, 'visualizarModeloPdf'])->name('admin.documentos.visualizar-modelo');
    Route::get('/admin/documentos/{id}/baixar-modelo', [AdminSetorController::class, 'baixarModeloDocx'])->name('admin.documentos.baixar-modelo');
    Route::delete('/admin/documentos/{id}/remover-modelo', [AdminSetorController::class, 'removerModeloDocx'])->name('admin.documentos.remover-modelo');
    Route::post('/admin/modelos/{id}/assuntos', [AdminSetorController::class, 'storeAssunto'])->name('admin.modelos.assuntos.store');
    Route::post('admin/assunto-requerimento/{id}/reordenar/{direcao}', [AdminSetorController::class, 'reordenarAssuntos'])->name('admin.reordenarAssunto');
});

Route::middleware(['auth', 'permission:gerenciar_usuarios,atribuir_servidores_setor'])
    ->get('/admin/usuarios', [UsersController::class, 'index'])
    ->name('admin.users.index');

Route::middleware(['auth', 'permission:gerenciar_usuarios'])->group(function () {
    Route::get('/admin/usuarios/registrar', [UsersController::class, 'create'])->name('admin.users.register');
    Route::post('/admin/usuarios/registrar', [UsersController::class, 'store'])->name('admin.users.criar-usuario');
    Route::patch('/admin/usuarios/{usuario}/cargo', [UsersController::class, 'atribuirCargo'])->name('admin.users.atribuir-cargo');
    Route::patch('/admin/usuarios/{usuario}/toggle-ativo', [UsersController::class, 'toggleAtivo'])->name('admin.users.toggle-ativo');
});

Route::middleware(['auth', 'permission:atribuir_servidores_setor'])->group(function () {
    Route::patch('/admin/usuarios/{usuario}/setores', [UsersController::class, 'atribuirSetores'])->name('admin.users.atribuir-setores');
});

Route::middleware(['auth', 'permission:gerenciar_cargos'])->group(function () {
    Route::get('/admin/cargos', [AdminCargoController::class, 'index'])->name('admin.cargos.index');
    Route::post('/admin/cargos', [AdminCargoController::class, 'store'])->name('admin.cargos.store');
    Route::put('/admin/cargos/{cargo}', [AdminCargoController::class, 'update'])->name('admin.cargos.update');
    Route::delete('/admin/cargos/{cargo}', [AdminCargoController::class, 'destroy'])->name('admin.cargos.destroy');
    Route::post('/admin/cargos/atribuir', [AdminCargoController::class, 'atribuirUsuario'])->name('admin.cargos.atribuir');
});

Route::middleware(['auth', 'role:admin,professor,servidor'])->group(function () {
    Route::get('/admin', function () {
        return redirect()->route('admin.dashboard');
    });
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])
        ->name('admin.dashboard');
    Route::get('/admin/setores', [AdminSetorController::class, 'index'])->name('admin.setores.index');
    Route::get('/admin/setores/{id}/preview-aluno', [AdminSetorController::class, 'previewAluno'])->name('admin.setores.preview-aluno');

    Route::get('/admin/configuracoes', function () {
        return view('admin.configuracoes');
    })->name('admin.configuracoes');
    Route::get('/admin/consultar-requerimentos', [AdminConsultaController::class, 'index'])
        ->name('admin.consultar-requerimentos');
    Route::get('/admin/historico/{id}', [RequerimentoController::class, 'showHistorico'])
        ->name('admin.historico');
});

Route::middleware(['auth', 'role:professor,servidor'])->group(function () {
    Route::get('/servidor/dashboard', [AdminDashboardController::class, 'index'])
        ->name('servidor.dashboard');
});

/*
|--------------------------------------------------------------------------
| PAINEL / SETOR - RESPONSÁVEL
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'responsavel'])->group(function () {
    Route::get('/setor/{setor_id}/dashboard', [ResponsavelSetorController::class, 'index'])
        ->name('setor.responsavel.dashboard');
    Route::get('setor/{setor}/requerimentos/{requerimento}', [ResponsavelSetorController::class, 'show'])
        ->whereNumber('requerimento')
        ->name('setor.requerimentos.show');
    Route::patch('/setor/{setor}/requerimentos/{requerimento}/atualizarStatus', [ResponsavelSetorController::class, 'atualizarStatus'])
        ->name('setor.requerimentos.atualizarStatus');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/encaminhar', [ResponsavelSetorController::class, 'encaminhar'])
        ->name('setor.requerimentos.encaminhar');
    Route::post('/setor/{setor}/requerimentos/{requerimento}/responder-encaminhamento', [ResponsavelSetorController::class, 'responderEncaminhamento'])
        ->name('setor.requerimentos.responderEncaminhamento');
});

/*
|--------------------------------------------------------------------------
| PAINEL / REQUERIMENTOS - ALUNO
|--------------------------------------------------------------------------
*/
// Rota pública — visitantes podem ver os setores/requerimentos disponíveis;
// ao escolher um setor são redirecionados para o login
Route::get('/requerimentos/aluno/novo', [RequerimentoController::class, 'create'])->name('requerimentos.aluno.novo');

Route::middleware(['auth', 'role:aluno'])->group(function () {
    Route::get('/requerimentos/aluno', function () {
        $setores = \App\Models\Setor::where('ativo', true)->get();
        return view('requerimentos.aluno', compact('setores'));
    })->name('requerimentos.aluno');

    Route::post('/requerimentos/aluno/enviar-email', [EnvioEmailController::class, 'enviar'])->name('aluno.enviar-email');
    Route::get('/requerimentos/aluno/meusRequerimentos', [RequerimentoController::class, 'index'])->name('requerimentos.aluno.meusRequerimentos');
    Route::get('/requerimentos/aluno/visualizar/{requerimento}', [RequerimentoController::class, 'show'])
        ->name('requerimentos.aluno.visualizar');
    Route::post('/requerimentos/{requerimento}/reenviar', [RequerimentoController::class, 'reenviarRequerimento'])->name('requerimentos.reenviar');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/documentos-assunto/{documento}/modelo', [DocumentoAssuntoController::class, 'baixarModelo'])
        ->name('documentos-assunto.modelo');
});

/*
|--------------------------------------------------------------------------
| PAINEL / REQUERIMENTOS - SERVIDOR
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:professor'])->group(function () {
    Route::get('/requerimentos/servidor', function () {
        return view('requerimentos.servidor');
    })->name('requerimentos.servidor');
});

/*
|--------------------------------------------------------------------------
| VISUALIZAÇÃO DE BLADE & GERAÇÃO DE PDF
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/requerimentos/visualizar-blade', [RequerimentoPdfController::class, 'visualizarBlade'])->name('requerimentos.visualizar-blade');
    Route::get('/requerimentos/gerar-pdf', [RequerimentoPdfController::class, 'gerarPdf'])->name('requerimentos.gerar-pdf');
    Route::get('/requerimentos/{id}/gerar-comprovante', [RequerimentoPdfController::class, 'gerarComprovante'])->name('requerimentos.gerar-comprovante');
    Route::get('/aluno/declaracao-ciencia/gerar', [ModeloController::class, 'gerarModelo'])->name('modelos.gerar-modelo');

    /*
    |--------------------------------------------------------------------------
    | GESTÃO DE DOCUMENTOS DO HISTÓRICO & TRAMITAÇÃO
    |--------------------------------------------------------------------------
    */
    Route::get('/documentos/{documento}/visualizar', [DocumentoRequerimentoController::class, 'visualizar'])
        ->name('documentos.preview');
    Route::get('/documentos/{documento}/baixar', [DocumentoRequerimentoController::class, 'baixar'])
        ->name('documentos.download');
});
