<?php

namespace App\Http\Controllers;

use App\Models\Requerimento;
use Illuminate\Http\Request;
use App\Models\Setor;
use App\Services\DocumentoRequerimentoService;

class RequerimentoController extends Controller
{
    public function create(Request $request)
    {
        $modelos = Setor::obterSetoresFormatados();

        $isGuest = !auth()->check();

        if ($isGuest) {
            // Visitante: exibe todos os setores sem filtro por matrícula
            $alunoMenor = false;
        } else {
            $matricula = strtoupper($request->user()->matricula ?? '');
            $coordenacaoPermitida = null;

            // Remove os 5 primeiros caracteres (4 dígitos do ano + 1 do período)
            // Exemplo: '20211180001' vira '180001'
            $sufixoMatricula = substr($matricula, 5);

            // Identifica o setor com base no início do código do curso
            if (str_starts_with($sufixoMatricula, '18')) {
                $coordenacaoPermitida = 'COINF - Coord. Informática';
            } elseif (str_starts_with($sufixoMatricula, 'SEAADS')) {
                $coordenacaoPermitida = 'COADS - Coord. de ADS';
            } elseif (str_starts_with($sufixoMatricula, '28')) {
                $coordenacaoPermitida = 'COMAM - Coord. de Meio Ambiente';
            } elseif (str_starts_with($sufixoMatricula, 'SEALIC')) {
                $coordenacaoPermitida = 'COCIE - Coord. Licenciatura';
            }

            $coordenacaoPermitida = $coordenacaoPermitida
                ? mb_strtoupper(trim($coordenacaoPermitida), 'UTF-8')
                : null;

            $coordenacoesRestritas = array_map(
                fn ($sigla) => mb_strtoupper(trim($sigla), 'UTF-8'),
                [
                    'COINF - Coord. Informática',
                    'COADS - Coord. de ADS',
                    'COMAM - Coord. de Meio Ambiente',
                    'COCIE - Coord. Licenciatura',
                    'BIBLIOTECA',
                ]
            );

            $modelos = array_filter($modelos, function ($mod) use ($coordenacaoPermitida, $coordenacoesRestritas) {
                $sigla = mb_strtoupper(trim($mod['setor_sigla'] ?? ''), 'UTF-8');

                if (in_array($sigla, $coordenacoesRestritas, true)) {
                    return $coordenacaoPermitida !== null && $sigla === $coordenacaoPermitida;
                }

                return true;
            });

            $alunoMenor = $request->user()->isMenorDeIdade();
        }

        // 2. Define o setor selecionado via query string (?setor=...)
        $setorParam = $request->query('setor', $request->query('modelo'));
        $modeloAtivo = null;

        if ($setorParam) {
            if (isset($modelos[$setorParam])) {
                $modeloAtivo = $modelos[$setorParam];
            } else {
                foreach ($modelos as $mod) {
                    if (strcasecmp($mod['setor_sigla'], $setorParam) === 0) {
                        $modeloAtivo = $mod;
                        break;
                    }
                }
            }
        }

        // 3. Para visitantes sem setor na URL: não pré-seleciona nenhum card.
        //    Para autenticados SEM setor na URL: também não pré-seleciona (troca dinâmica via JS).
        if (!$modeloAtivo && !$isGuest && $setorParam) {
            $modeloAtivo = !empty($modelos) ? reset($modelos) : null;
        }

        $modeloChave = $modeloAtivo['id'] ?? null;
        $setorDestino = [
            'nome' => $modeloAtivo['setor_nome'] ?? 'Setor Responsável',
            'email' => $modeloAtivo['email'] ?? 'protocolos.seabra@ifba.edu.br',
        ];

        return view('requerimentos.form', compact('modelos', 'modeloChave', 'modeloAtivo', 'setorDestino', 'alunoMenor', 'isGuest'));
    }

    //Método para mostrar requerimentos que já foram realizados pelo usuário;
    public function index(Request $request)
    {
        //Implementação da lógica de que o usuário logado só pode ver os seus próprios requerimentos;
        //Uso de chave estrangeira na tabela requerimentos;
        $query = auth()->user()->requerimentos();

        if ($request->filled('busca')) {
            $busca = $request->input('busca');
            $query->where(function($q) use ($busca) {
                $q->where('objetoDoRequerimento', 'LIKE', '%' . $busca . '%')
                  ->orWhere('numero_protocolo', 'LIKE', '%' . $busca . '%')
                  ->orWhere('status', 'LIKE', '%' . $busca . '%');

                if (stripos('aberto', $busca) !== false) {
                    $q->orWhere('status', 'Despacho');
                }
            });
        }
        if ($request->filled('objetoDoRequerimento')) {
            $query->where('objetoDoRequerimento', 'LIKE', '%' . $request->input('objetoDoRequerimento') . '%');
        }
        if ($request->filled('status')) {
            $statusFiltro = $request->input('status');
            if (strcasecmp($statusFiltro, 'Aberto') === 0) {
                $query->whereIn('status', ['Aberto', 'Despacho']);
            } else {
                $query->where('status', 'LIKE', '%' . $statusFiltro . '%');
            }
        }
        if ($request->filled('numero_protocolo')) {
            $query->where('numero_protocolo', 'LIKE', '%' . $request->input('numero_protocolo') . '%');
        }

        $requerimentos = $query->orderByRaw("CASE WHEN LOWER(status) = 'indeferido' THEN 0 ELSE 1 END")
                               ->latest()
                               ->get();
        return view('requerimentos.meusRequerimentos', compact('requerimentos'));
    }
    public function show(Requerimento $requerimento)
    {
        $donoId = $requerimento->usuario_id ?? $requerimento->user_id;
        if ((int) $donoId !== (int) auth()->id()) {
            abort(403, 'Acesso não autorizado.');
        }
        $requerimento->load(['usuario.endereco', 'assunto', 'historicos.usuario', 'historicos.documentos']);
        return view('requerimentos.show', compact('requerimento'));
    }

    public function showHistorico($id)
    {
        $requerimento = Requerimento::with([
            'historicos.usuario',
            'historicos.documentos',
            'usuario.endereco',
            'setor'
        ])->findOrFail($id);
        $user = auth()->user();
        if ($user && $user->ehResponsavelDoSetor($requerimento->setor_id)) {
            return redirect()->route('setor.requerimentos.show', [
                'setor'        => $requerimento->setor_id,
                'requerimento' => $requerimento->id,
            ]);
        }
        $historicos = $requerimento->historicos;
        return view('admin.historico', compact('requerimento', 'historicos'));
    }

    public function reenviarRequerimento(Request $request, Requerimento $requerimento)
    {
        if ((int) $requerimento->usuario_id !== (int) auth()->id()) {
            abort(403, 'Acesso não autorizado.');
        }

        $ultimoHistorico = $requerimento->historicos()->reorder()->latest('created_at')->first();
        $exigeDocumentos = $requerimento->status === 'Indeferido'
            || (bool) $ultimoHistorico?->solicita_novo_documento;

        $validated = $request->validate([
            'motivo_correcao' => 'required|string|max:3000',
            'arquivos'        => [$exigeDocumentos ? 'required' : 'nullable', 'array', 'min:1'],
            'arquivos.*'      => [$exigeDocumentos ? 'required' : 'nullable', 'file', 'max:51200'],
        ]);
        $requerimento->update([
            'status' => 'Em Análise',
        ]);

        $arquivos = $request->file('arquivos', []);

        $novoHistorico = \App\Models\HistoricoRequerimento::create([
            'requerimento_id'           => $requerimento->id,
            'user_id'                   => auth()->id() ?? $requerimento->usuario_id,
            'status'                    => $requerimento->status,
            'observacao'                => $validated['motivo_correcao'],
            'solicita_novo_documento'   => false,
            'nome_documento_solicitado' => null,
        ]);

        // Salva os documentos enviados vinculados ao histórico
        if (!empty($arquivos)) {
            $titulo = $ultimoHistorico?->nome_documento_solicitado ?? 'Documento de Correção';
            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $novoHistorico,
                arquivos: is_array($arquivos) ? $arquivos : [$arquivos],
                usuario: auth()->user(),
                titulo: $titulo
            );
        }

        $requerimento->notificarPartes(
            mensagem: $validated['motivo_correcao'],
            remetente: 'aluno',
            arquivos: is_array($arquivos) ? $arquivos : [$arquivos]
        );

        return redirect()
            ->back()
            ->with('success', 'Correção e novos documentos enviados ao setor com sucesso!');
    }
}
