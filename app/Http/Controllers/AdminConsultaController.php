<?php

namespace App\Http\Controllers;

use App\Models\Requerimento;
use App\Models\RequerimentosPais;
use App\Models\AssuntoRequerimento;
use App\Models\Setor;
use Illuminate\Http\Request;

class AdminConsultaController extends Controller
{
    public function index(Request $request)
    {
        $query = Requerimento::with(['usuario', 'assunto.setor']);

        // 1. Filtro por Aluno (Nome ou Matrícula)
        if ($request->filled('aluno')) {
            $aluno = trim($request->input('aluno'));
            $query->whereHas('usuario', function ($q) use ($aluno) {
                $q->where('nome', 'LIKE', "%{$aluno}%")
                  ->orWhere('matricula', 'LIKE', "%{$aluno}%");
            });
        }

        // 2. Filtro por Turma
        if ($request->filled('turma')) {
            $turma = trim($request->input('turma'));
            $query->whereHas('usuario', function ($q) use ($turma) {
                $q->where('turma_codigo', 'LIKE', "%{$turma}%");
            });
        }

        // 3. Filtro por Setor
        if ($request->filled('setor')) {
            $setorFiltro = $request->input('setor');
            $query->where('setor_id', $setorFiltro);
        }

        // 4. Filtro por Status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        } elseif (! $request->has('status')) {
            // Primeiro acesso (parâmetro 'status' não existe na URL): filtra por 'Aberto'
            $query->where('status', 'Aberto');
        }

        // 5. Filtro por Intervalo de Datas
        $hasDataInicio = $request->filled('data_inicio');
        $hasDataFim = $request->filled('data_fim');

        if ($hasDataInicio || $hasDataFim) {
            if ($hasDataInicio) {
                $query->whereDate('created_at', '>=', $request->input('data_inicio'));
            }
            if ($hasDataFim) {
                $query->whereDate('created_at', '<=', $request->input('data_fim'));
            }
        }
         $requerimentos = $query->latest()->get();

        // Requerimentos enviados pelos pais
    $requerimentosPais = RequerimentosPais::query();


    if ($request->filled('data_fim')) {
        $requerimentosPais->whereDate('created_at', '<=', $request->input('data_fim'));
    }

    $requerimentosPais = $requerimentosPais->latest()->get();

    // Identifica a origem de cada registro
    $requerimentos->each(function ($item) {
        $item->origem = 'aluno';
    });

    $requerimentosPais->each(function ($item) {
        $item->origem = 'pais';
    });

    // Junta os resultados
    $todosRequerimentos = $requerimentos
        ->concat($requerimentosPais)
        ->sortByDesc('created_at')
        ->values();

        // Paginando para evitar lentidão e mantendo os parâmetros de busca na URL
        // Paginação conjunta
$pagina = $request->input('page', 1);
$porPagina = 50;

$total = $todosRequerimentos->count();

$todosRequerimentos = new \Illuminate\Pagination\LengthAwarePaginator(
    $todosRequerimentos->forPage($pagina, $porPagina),
    $total,
    $porPagina,
    $pagina,
    ['path' => $request->url(), 'query' => $request->query()]
);
        $setores = Setor::where('ativo', true)->orderBy('setor_sigla')->get();
        $assuntos = AssuntoRequerimento::orderBy('descricao')->get();

        return view('admin.consultaRequerimento', [
            'requerimentos' => $todosRequerimentos,
            'setores'       => $setores,
            'assuntos'      => $assuntos,
        ]);
    }
}
