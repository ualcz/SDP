<?php

namespace App\Http\Controllers;

use App\Models\Setor;
use App\Models\Requerimento;
use App\Models\HistoricoRequerimento;
use App\Services\DocumentoRequerimentoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ResponsavelSetorController extends Controller
{
    private function autorizarAcessoSetor(Setor $setor): void
    {
        $usuario = Auth::user();

        if (
            !$usuario->isAdmin()
            && !$usuario->ehResponsavelDoSetor($setor->id)
        ) {
            abort(403, 'Você não possui permissão para acessar este setor.');
        }
    }

    public function index(Request $request, $id)
    {
        $setor = Setor::findOrFail($id);

        $this->autorizarAcessoSetor($setor);

        $filters = $request->validate([
            'aluno'       => ['nullable', 'string', 'max:255'],
            'turma'       => ['nullable', 'string', 'max:255'],
            'status'      => ['nullable', 'in:Aberto,Em Análise,Despacho,Deferido,Indeferido,Pendente,Concluído,Encerrado'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim'    => ['nullable', 'date', 'after_or_equal:data_inicio'],
        ]);

        $query = Requerimento::with('usuario')->where('setor_id', $setor->id);

        if (empty($filters['status'])) {
            $query->where(function ($statusQuery) {
                $statusQuery->whereNull('status')
                    ->orWhereNotIn('status', ['Concluído', 'Encerrado']);
            });
        }

        if (!empty($filters['aluno'])) {
            $query->whereHas('usuario', function ($usuarioQuery) use ($filters) {
                $usuarioQuery->where('nome', 'like', '%' . $filters['aluno'] . '%');
            });
        }

        if (!empty($filters['turma'])) {
            $query->whereHas('usuario', function ($usuarioQuery) use ($filters) {
                $usuarioQuery->where('turma_codigo', 'like', '%' . $filters['turma'] . '%');
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['data_inicio'])) {
            $query->whereDate('created_at', '>=', $filters['data_inicio']);
        }

        if (!empty($filters['data_fim'])) {
            $query->whereDate('created_at', '<=', $filters['data_fim']);
        }

        $requerimentos = $query
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('setor.responsavel.dashboard', compact('setor', 'requerimentos'));
    }

    public function porStatus(Request $request, $id, string $status)
    {
        $setor = Setor::findOrFail($id);

        $this->autorizarAcessoSetor($setor);

        $statusMap = [
            'todos'      => null,
            'Aberto'     => 'Aberto',
            'analise'    => 'Em Análise',
            'deferido' => 'Deferido',
            'indeferido' => 'Indeferido',
            'pendente' => 'Pendente',
            'concluido'  => 'Concluído',
            'encerrado'  => 'Encerrado',
        ];

        $statusBanco = $statusMap[$status] ?? ucwords(str_replace('-', ' ', $status));

        // Instancia a Query base
        $query = Requerimento::with('usuario')->where('setor_id', $setor->id);

        // 1. Filtro por Status (se aplicável)
        if ($statusBanco && $status !== 'todos') {
            $query->where('status', $statusBanco);
        }

        // 2. Filtro por Busca Textual (Protocolo, Nome ou Matrícula)
        if ($request->filled('busca')) {
            $termo = $request->input('busca');
            $query->where(function ($q) use ($termo) {
                $q->where('numero_protocolo', 'like', "%{$termo}%")
                  ->orWhereHas('usuario', function ($qUser) use ($termo) {
                      $qUser->where('nome', 'like', "%{$termo}%")
                            ->orWhere('matricula', 'like', "%{$termo}%");
                  });
            });
        }

        // 3. Filtro por Período de Datas
        if ($request->filled('data_inicio')) {
            $query->whereDate('created_at', '>=', $request->input('data_inicio'));
        }
        if ($request->filled('data_fim')) {
            $query->whereDate('created_at', '<=', $request->input('data_fim'));
        }

        $requerimentosAgrupados = $query->get()->groupBy('objetoDoRequerimento');

        return view('setor.requerimentos.status', [
            'setor'                  => $setor,
            'requerimentosAgrupados' => $requerimentosAgrupados,
            'statusAtual'            => $statusBanco ?? 'Todos',
        ]);
    }

    public function show(Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarAcessoSetor($setor);

        // Permite visualização se o setor for o detentor atual ou o setor de origem do encaminhamento
        if ((int) $requerimento->setor_id !== (int) $setor->id && (int) $requerimento->setor_retorno_id !== (int) $setor->id) {
            abort(404);
        }

        // Carrega o usuário, endereço, assunto e os históricos (linha do tempo com documentos)
        $requerimento->load(['usuario.endereco', 'assunto', 'historicos.usuario', 'historicos.documentos', 'setor', 'setorRetorno']);
        $setoresDestino = Setor::query()
            ->where('ativo', true)
            ->where('id', '!=', $setor->id)
            ->whereHas('responsaveis')
            ->orderBy('setor_nome')
            ->get();

        return view('setor.requerimentos.show', compact('setor', 'requerimento', 'setoresDestino'));
    }

    public function atualizarStatus(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarAcessoSetor($setor);

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }

        $validated = $request->validate([
            'status'     => 'required|in:Em Análise,Deferido,Indeferido,Pendente,Concluído,Encerrado',
            'observacao' => 'required_if:status,Indeferido|nullable|string',
            'solicita_novo_documento' => 'nullable|boolean',
            'nome_documento_solicitado' => 'required_if:solicita_novo_documento,1|nullable|string',
            'arquivos'   => 'nullable|array',
            'arquivos.*' => 'nullable|file|max:51200',
        ]);

        $solicitaNovoDocumento = $validated['status'] === 'Pendente'
            || $request->boolean('solicita_novo_documento');
        $request->merge([
            'solicita_novo_documento' => $solicitaNovoDocumento,
            'nome_documento_solicitado' => $solicitaNovoDocumento
                ? ($validated['nome_documento_solicitado'] ?? 'Documento indeferido')
                : null,
        ]);

        $requerimento->update([
            'status' => $validated['status'],
        ]);

        $novoHistorico = HistoricoRequerimento::create([
            'requerimento_id'           => $requerimento->id,
            'user_id'                   => Auth::id() ?? $requerimento->usuario_id,
            'status'                    => $requerimento->status,
            'observacao'                => $validated['observacao'] ?? 'Despacho registrado pelo setor.',
            'solicita_novo_documento'   => $solicitaNovoDocumento,
            'nome_documento_solicitado' => $solicitaNovoDocumento ? ($validated['nome_documento_solicitado'] ?? 'Documento indeferido') : null,
        ]);

        // Salva arquivos anexados pelo servidor vinculados ao histórico
        $arquivos = $request->file('arquivos', []);
        if (!empty($arquivos) && $novoHistorico) {
            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $novoHistorico,
                arquivos: is_array($arquivos) ? $arquivos : [$arquivos],
                usuario: auth()->user(),
                titulo: 'Despacho / Documento do Setor'
            );
        }

        // Envia e-mail de notificação para o aluno (com cópia para o setor)
        $requerimento->notificarPartes(
            mensagem: $validated['observacao'] ?? '',
            remetente: 'setor',
            arquivos: is_array($arquivos) ? $arquivos : [],
            solicitaNovoDocumento: $solicitaNovoDocumento
        );

        activity()
            ->performedOn($requerimento)
            ->causedBy(auth()->user())
            ->withProperties([
                'status' => $validated['status'],
                'setor' => $setor->setor_sigla,
            ])
            ->log('Status do requerimento atualizado');

        return redirect()
            ->back()
            ->with('success', 'Status do requerimento atualizado para "' . $requerimento->status . '" com sucesso!');
    }

    public function encaminhar(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarAcessoSetor($setor);

        // Se já foi encaminhado, redireciona graciosamente em vez de lançar 404 kkkkkkkkkk
        if ((int) $requerimento->setor_id !== (int) $setor->id || $requerimento->setor_retorno_id) {
            return redirect()
                ->route('setor.responsavel.dashboard', $setor->id)
                ->with('success', 'Requerimento encaminhado com sucesso.');
        }

        $validated = $request->validate([
            'setor_destino_id' => ['required', 'integer', Rule::exists('setores', 'id')->where('ativo', true)],
            'observacao' => 'required|string|max:10000',
            'arquivos' => 'nullable|array',
            'arquivos.*' => 'nullable|file|max:51200',
        ]);

        $destino = Setor::query()
            ->where('ativo', true)
            ->whereHas('responsaveis')
            ->find($validated['setor_destino_id']);

        if (!$destino || (int) $destino->id === (int) $setor->id) {
            return back()->withErrors(['setor_destino_id' => 'Selecione outro setor ativo com responsáveis.']);
        }

        $historico = DB::transaction(function () use ($setor, $destino, $requerimento, $validated) {
            $atual = Requerimento::query()->lockForUpdate()->findOrFail($requerimento->id);
            if ((int) $atual->setor_id !== (int) $setor->id || $atual->setor_retorno_id) {
                return null;
            }

            $atual->update([
                'setor_id' => $destino->id,
                'setor_retorno_id' => $setor->id,
                'status' => 'Encaminhado',
            ]);

            return HistoricoRequerimento::create([
                'requerimento_id' => $atual->id,
                'user_id' => Auth::id(),
                'status' => $atual->status,
                'observacao' => "Encaminhado de {$setor->setor_nome} para {$destino->setor_nome}.\n\n{$validated['observacao']}",
            ]);
        });

        if (!$historico) {
            return redirect()
                ->route('setor.responsavel.dashboard', $setor->id)
                ->with('success', 'Requerimento encaminhado com sucesso.');
        }

        $arquivos = $request->file('arquivos', []);
        if (!empty($arquivos)) {
            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $historico,
                arquivos: $arquivos,
                usuario: Auth::user(),
                titulo: 'Documento de encaminhamento'
            );
        }

        // Envia e-mail avisando o setor de destino sobre o requerimento encaminhado
        try {
            $requerimento->fresh(['usuario'])->notificarEncaminhamento(
                setorOrigem: $setor,
                setorDestino: $destino,
                mensagem: $validated['observacao'],
                tipo: 'encaminhamento',
                arquivos: is_array($arquivos) ? $arquivos : []
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Erro ao enviar e-mail de encaminhamento do requerimento #{$requerimento->id}: " . $e->getMessage());
        }

        return redirect()
            ->route('setor.responsavel.dashboard', $setor->id)
            ->with('success', 'Requerimento encaminhado para ' . $destino->setor_nome . '.');
    }

    public function responderEncaminhamento(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarAcessoSetor($setor);

        // Se já foi devolvido, redireciona graciosamente em vez de lançar 404
        if ((int) $requerimento->setor_id !== (int) $setor->id || !$requerimento->setor_retorno_id) {
            return redirect()
                ->route('setor.responsavel.dashboard', $setor->id)
                ->with('success', 'Resposta registrada com sucesso.');
        }

        $validated = $request->validate([
            'observacao' => 'required|string|max:10000',
            'arquivos' => 'nullable|array',
            'arquivos.*' => 'nullable|file|max:51200',
        ]);

        [$setorOrigem, $historico] = DB::transaction(function () use ($setor, $requerimento, $validated) {
            $atual = Requerimento::query()->lockForUpdate()->findOrFail($requerimento->id);
            if ((int) $atual->setor_id !== (int) $setor->id || !$atual->setor_retorno_id) {
                return [null, null];
            }

            $setorOrigem = Setor::findOrFail($atual->setor_retorno_id);
            $atual->update([
                'setor_id' => $setorOrigem->id,
                'setor_retorno_id' => null,
            ]);

            $historico = HistoricoRequerimento::create([
                'requerimento_id' => $atual->id,
                'user_id' => Auth::id(),
                'status' => $atual->status,
                'observacao' => "Resposta de {$setor->setor_nome} para {$setorOrigem->setor_nome}.\n\n{$validated['observacao']}",
            ]);

            return [$setorOrigem, $historico];
        });

        if (!$historico) {
            return redirect()
                ->route('setor.responsavel.dashboard', $setor->id)
                ->with('success', 'Resposta registrada com sucesso.');
        }

        $arquivos = $request->file('arquivos', []);
        if (!empty($arquivos)) {
            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $historico,
                arquivos: $arquivos,
                usuario: Auth::user(),
                titulo: 'Resposta do setor'
            );
        }

        // Envia e-mail avisando o setor de origem que o encaminhamento foi respondido
        try {
            $requerimento->fresh(['usuario'])->notificarEncaminhamento(
                setorOrigem: $setor,
                setorDestino: $setorOrigem,
                mensagem: $validated['observacao'],
                tipo: 'resposta',
                arquivos: is_array($arquivos) ? $arquivos : []
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Erro ao enviar e-mail de resposta de encaminhamento do requerimento #{$requerimento->id}: " . $e->getMessage());
        }

        return redirect()
            ->route('setor.responsavel.dashboard', $setor->id)
            ->with('success', 'Resposta registrada e requerimento devolvido para ' . $setorOrigem->setor_nome . '.');
    }
}
