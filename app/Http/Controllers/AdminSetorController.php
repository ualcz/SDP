<?php

namespace App\Http\Controllers;

use App\Models\AssuntoRequerimento;
use App\Models\DocumentoAssunto;
use App\Models\Setor;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\ModeloDocumentoService;

class AdminSetorController extends Controller
{
    private function autorizarSetor(int $setorId, string ...$permissoes): void
    {
        $usuario = request()->user();

        $autorizado = $usuario?->isAdmin()
            || collect($permissoes)->contains(fn ($permissao) => $usuario?->temPermissao($permissao));

        if (!$autorizado) {
            abort(403, 'Você não possui permissão para editar este setor.');
        }
    }

    public function index()
    {
        $consulta = Setor::withCount(['assuntos', 'assuntosAtivos']);

        $setores = $consulta->get();
        $modelos = $setores; // compatibilidade com as views

        try {
            $usuarios = Usuario::with('reportRecipient')
                ->where('role', '!=', 'aluno')
                ->orderBy('nome')
                ->get();

            $reportRecipientIds = \App\Models\ReportRecipient::pluck('usuario_id')->toArray();
            $destinatariosAtuais = \App\Models\ReportRecipient::with('usuario')->get()->pluck('usuario')->filter();
        } catch (\Illuminate\Database\QueryException $e) {
            // Fallback: coluna usuario_id ainda não existe no banco (migration pendente)
            $usuarios = Usuario::where('role', '!=', 'aluno')
                ->orderBy('nome')
                ->get()
                ->each(fn($u) => $u->setRelation('reportRecipient', null));
            $reportRecipientIds   = [];
            $destinatariosAtuais  = collect();
        }

        return view('admin.setor.index', compact('setores', 'modelos', 'usuarios', 'reportRecipientIds', 'destinatariosAtuais'));
    }

    public function create()
    {

        $usuarios = Usuario::where('role', '!=', 'aluno')
        ->orderBy('nome')
        ->get();

        return view('admin.setor.create', compact('usuarios'));
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'titulo'         => 'required|string|max:255',
            'setor_sigla'    => 'required|string|max:50',
            'setor_nome'     => 'required|string|max:255',
            'email'          => 'nullable|email|max:255',
            'ativo'          => 'nullable|boolean',
            'responsaveis'   => 'nullable|array',
            'responsaveis.*' => 'exists:usuarios,id',
        ]);

        if (
            $request->has('responsaveis')
            && !$request->user()->isAdmin()
            && !$request->user()->temPermissao('atribuir_servidores_setor')
        ) {
            abort(403, 'Você não pode atribuir responsáveis ao setor.');
        }

        $setor = Setor::create([
            'titulo'      => $dados['titulo'],
            'setor_sigla' => $dados['setor_sigla'],
            'setor_nome'  => $dados['setor_nome'],
            'email'       => $dados['email'] ?? null,
            'ativo'       => $request->has('ativo'),
        ]);


        if ($request->has('responsaveis')) {
            $setor->responsaveis()->sync($request->input('responsaveis'));
        }

        return redirect()->route('admin.setores.edit', $setor->id)
            ->with('success', 'Setor criado com sucesso!');
    }

    public function edit($id)
    {
        $this->autorizarSetor((int) $id, 'editar_setores', 'criar_objeto_requerimento');

        // Carrega o setor junto com os assuntos, documentos e os responsáveis já vinculados
        $setor = Setor::with(['assuntos.documentos', 'responsaveis'])->findOrFail($id);
        $modelo = $setor;

        // Busca a lista de todos os usuários para o formulário de seleção
        $usuarios = Usuario::where('role', '!=', 'aluno')
        ->orderBy('nome')
        ->get();

        return view('admin.setor.edit', compact('setor', 'modelo', 'usuarios'));
    }

    public function reordenarAssuntos($id, $direcao){
        $itemAtual = AssuntoRequerimento::findOrFail($id);
        $this->autorizarSetor((int) $itemAtual->setor_id, 'criar_objeto_requerimento');

        if ($direcao === 'up') {
            $itemVizinho = AssuntoRequerimento::where('ordem', '<', $itemAtual->ordem)
            ->orderBy('ordem', 'desc')
            ->first();
         } else {
            $itemVizinho = AssuntoRequerimento::where('ordem', '>', $itemAtual->ordem)
            ->orderBy('ordem', 'asc')
            ->first();
        }
        if ($itemVizinho) {
            $posicaoAtual = $itemAtual->ordem;
            $itemAtual->update(['ordem' => $itemVizinho->ordem]);
            $itemVizinho->update(['ordem' => $posicaoAtual]);
        }
        return redirect()->back()->with('success', 'Ordem atualizada com sucesso!');
    }

    public function update(Request $request, $id)
    {
        $this->autorizarSetor((int) $id, 'editar_setores');

        $setor = Setor::findOrFail($id);

        $dados = $request->validate([
            'titulo'         => 'required|string|max:255',
            'setor_sigla'    => 'required|string|max:50',
            'setor_nome'     => 'required|string|max:255',
            'email'          => 'nullable|email|max:255',
            'ativo'          => 'nullable|boolean',
            'responsaveis'   => 'nullable|array',
            'responsaveis.*' => 'exists:usuarios,id',
        ]);

        $dadosAtualizados = [
            'titulo'      => $dados['titulo'],
            'setor_sigla' => $dados['setor_sigla'],
            'setor_nome'  => $dados['setor_nome'],
            'email'       => $dados['email'] ?? null,
        ];

        $podeAtribuirResponsaveis = $request->user()->isAdmin()
            || $request->user()->temPermissao('atribuir_servidores_setor');
        if ($request->has('responsaveis') && !$podeAtribuirResponsaveis) {
            abort(403, 'Você não pode atribuir responsáveis ao setor.');
        }

        if ($request->user()->isAdmin()) {
            $dadosAtualizados['ativo'] = $request->has('ativo');
        }

        $setor->update($dadosAtualizados);

        // Apenas administradores podem alterar os responsáveis do setor.
        if ($podeAtribuirResponsaveis) {
            $setor->responsaveis()->sync($request->input('responsaveis', []));
        }

        return redirect()->route('admin.setores.edit', $setor->id)
            ->with('success', 'Setor atualizado com sucesso!');
    }

    public function previewAluno($setorId)
    {
        $this->autorizarSetor((int) $setorId, 'editar_setores', 'criar_objeto_requerimento');
        $setor = Setor::findOrFail($setorId);

        $modelos = Setor::obterSetoresFormatados();
        $modeloChave = (int) $setorId;
        $modeloAtivo = $modelos[$modeloChave] ?? ($modelos ? reset($modelos) : null);

        if (!$modeloAtivo) {
            abort(404, 'Setor não encontrado ou inativo.');
        }

        $setorDestino = [
            'nome' => $modeloAtivo['setor_nome'],
            'email' => $modeloAtivo['email'] ?? 'protocolos.seabra@ifba.edu.br',
        ];

        $alunoMenor = request()->user()->isMenorDeIdade();
        $isVisualizacaoAdmin = true;

        return view('requerimentos.form', compact(
            'modelos',
            'modeloChave',
            'modeloAtivo',
            'setorDestino',
            'alunoMenor',
            'isVisualizacaoAdmin'
        ));
    }

    public function createAssunto($setorId)
    {
        $this->autorizarSetor((int) $setorId, 'criar_objeto_requerimento');

        $setor = Setor::findOrFail($setorId);
        $modelo = $setor;

        return view('admin.setor.criar-assunto', compact('setor', 'modelo'));
    }

    public function storeAssunto(Request $request, $setorId)
    {
        $this->autorizarSetor((int) $setorId, 'criar_objeto_requerimento');

        $setor = Setor::findOrFail($setorId);

        $dados = $request->validate([
            'descricao'                => 'required|string|max:255',
            'observacao'               => 'nullable|string|max:500',
            'link_norma'               => 'nullable|url:http,https|max:2048',
            'ordem'                    => 'nullable|integer',
            'documentos'               => 'nullable|array',
            'documentos.*.nome'        => 'required_with:documentos.*.descricao,documentos.*.obrigatorio|nullable|string|max:255',
            'documentos.*.descricao'   => 'nullable|string|max:500',
            'documentos.*.link_modelo' => 'nullable|url:http,https|max:2048',
            'documentos.*.arquivo_modelo' => 'nullable|file|mimes:docx|max:10240',
            'documentos.*.obrigatorio' => 'nullable',
            'documentos.*.exige_documentos_responsaveis' => 'nullable',
        ], [
            'required'      => 'O campo :attribute é obrigatório.',
            'required_with' => 'O nome do documento é obrigatório ao preencher seus detalhes.',
            'string'        => 'O campo :attribute deve ser um texto.',
            'max'           => 'O campo :attribute não pode ter mais que :max caracteres.',
            'integer'       => 'O campo :attribute deve ser um número inteiro.',
        ], [
            'descricao'                => 'Descrição do Assunto',
            'observacao'               => 'Observação',
            'ordem'                    => 'Ordem',
            'documentos.*.nome'        => 'Nome do Documento',
            'documentos.*.descricao'   => 'Descrição do Documento',
        ]);

        $maxOrdem = $setor->assuntos()->max('ordem') ?? 0;

        DB::transaction(function () use ($setor, $dados, $maxOrdem, $request) {
            $assunto = AssuntoRequerimento::create([
                'setor_id'   => $setor->id,
                'descricao'  => trim($dados['descricao']),
                'observacao' => !empty($dados['observacao']) ? trim($dados['observacao']) : null,
                'link_norma' => !empty($dados['link_norma']) ? trim($dados['link_norma']) : null,
                'ordem'      => $dados['ordem'] ?? ($maxOrdem + 1),
                'ativo'      => true,
            ]);

            if (!empty($dados['documentos']) && is_array($dados['documentos'])) {
                foreach ($dados['documentos'] as $indice => $docData) {
                    $nome = isset($docData['nome']) ? trim($docData['nome']) : '';
                    if ($nome !== '') {
                        $documento = DocumentoAssunto::create([
                            'assunto_requerimento_id' => $assunto->id,
                            'nome'                    => $nome,
                            'descricao'               => !empty($docData['descricao']) ? trim($docData['descricao']) : null,
                            'link_modelo'             => !empty($docData['link_modelo']) ? trim($docData['link_modelo']) : null,
                            'obrigatorio'             => !empty($docData['obrigatorio']),
                            'exige_documentos_responsaveis' => !empty($docData['exige_documentos_responsaveis']),
                            'tipos_aceitos'           => 'pdf,jpg,jpeg,png',
                        ]);

                        $this->atualizarArquivoModelo($documento, $request->file("documentos.{$indice}.arquivo_modelo"));
                    }
                }
            }
        });

        return redirect()->route('admin.setores.edit', $setor->id)
            ->with('success', 'Requerimento adicionado com sucesso!');
    }

    public function updateAssunto(Request $request, $assuntoId)
    {
        $assunto = AssuntoRequerimento::with('documentos')->findOrFail($assuntoId);
        $this->autorizarSetor((int) $assunto->setor_id, 'criar_objeto_requerimento');

        $dados = $request->validate([
            'descricao'                     => 'required|string|max:255',
            'observacao'                    => 'nullable|string|max:500',
            'link_norma'                    => 'nullable|url:http,https|max:2048',
            'ativo'                         => 'nullable|boolean',
            'documentos'                    => 'nullable|array',
            'documentos.*.nome'             => 'required|string|max:255',
            'documentos.*.descricao'        => 'nullable|string|max:500',
            'documentos.*.link_modelo'      => 'nullable|url:http,https|max:2048',
            'documentos.*.arquivo_modelo'   => 'nullable|file|mimes:docx|max:10240',
            'documentos.*.obrigatorio'      => 'nullable',
            'documentos.*.exige_documentos_responsaveis' => 'nullable',
            'novos_documentos'              => 'nullable|array',
            'novos_documentos.*.nome'       => 'nullable|string|max:255',
            'novos_documentos.*.descricao'  => 'nullable|string|max:500',
            'novos_documentos.*.link_modelo'=> 'nullable|url:http,https|max:2048',
            'novos_documentos.*.arquivo_modelo' => 'nullable|file|mimes:docx|max:10240',
            'novos_documentos.*.obrigatorio'=> 'nullable',
            'novos_documentos.*.exige_documentos_responsaveis' => 'nullable',
        ]);

        DB::transaction(function () use ($assunto, $request, $dados) {
            $assunto->update([
                'descricao'  => $dados['descricao'],
                'observacao' => $dados['observacao'] ?? null,
                'link_norma' => $dados['link_norma'] ?? null,
                'ordem'      => $assunto->ordem,
                'ativo'      => $request->has('ativo'),
            ]);

            if (!empty($dados['documentos']) && is_array($dados['documentos'])) {
                foreach ($dados['documentos'] as $docId => $docData) {
                    $doc = $assunto->documentos->firstWhere('id', $docId);
                    if ($doc && !empty($docData['nome'])) {
                        $doc->update([
                            'nome'        => $docData['nome'],
                            'descricao'   => $docData['descricao'] ?? null,
                            'link_modelo' => !empty($docData['link_modelo']) ? trim($docData['link_modelo']) : null,
                            'obrigatorio' => !empty($docData['obrigatorio']),
                            'exige_documentos_responsaveis' => !empty($docData['exige_documentos_responsaveis']),
                        ]);
                        $this->atualizarArquivoModelo($doc, $request->file("documentos.{$docId}.arquivo_modelo"));
                    }
                }
            }

            if (!empty($dados['novos_documentos']) && is_array($dados['novos_documentos'])) {
                foreach ($dados['novos_documentos'] as $indice => $novoDoc) {
                    $nome = isset($novoDoc['nome']) ? trim($novoDoc['nome']) : '';
                    if ($nome !== '') {
                        $documento = DocumentoAssunto::create([
                            'assunto_requerimento_id' => $assunto->id,
                            'nome'                    => $nome,
                            'descricao'               => !empty($novoDoc['descricao']) ? trim($novoDoc['descricao']) : null,
                            'link_modelo'             => !empty($novoDoc['link_modelo']) ? trim($novoDoc['link_modelo']) : null,
                            'obrigatorio'             => !empty($novoDoc['obrigatorio']),
                            'exige_documentos_responsaveis' => !empty($novoDoc['exige_documentos_responsaveis']),
                            'tipos_aceitos'           => 'pdf,jpg,jpeg,png',
                        ]);
                        $this->atualizarArquivoModelo($documento, $request->file("novos_documentos.{$indice}.arquivo_modelo"));
                    }
                }
            }
        });

        return redirect()->route('admin.setores.edit', $assunto->setor_id)
            ->with('success', 'Requerimento e alterações salvas com sucesso!');
    }

    public function destroyAssunto($assuntoId)
    {
        $assunto = AssuntoRequerimento::with('documentos')->findOrFail($assuntoId);
        $this->autorizarSetor((int) $assunto->setor_id, 'criar_objeto_requerimento');

        $setorId = $assunto->setor_id;
        foreach ($assunto->documentos as $documento) {
            if ($documento->arquivo_modelo) {
                Storage::disk('local')->delete($documento->arquivo_modelo);
            }
        }
        $assunto->delete();

        return redirect()->route('admin.setores.edit', $setorId)
            ->with('success', 'Requerimento removido com sucesso!');
    }

    public function storeDocumento(Request $request, $assuntoId)
    {
        $assunto = AssuntoRequerimento::findOrFail($assuntoId);
        $this->autorizarSetor((int) $assunto->setor_id, 'criar_objeto_requerimento');

        $dados = $request->validate([
            'nome'          => 'required|string|max:255',
            'descricao'     => 'nullable|string|max:500',
            'link_modelo'   => 'nullable|url:http,https|max:2048',
            'arquivo_modelo' => 'nullable|file|mimes:docx|max:10240',
            'obrigatorio'   => 'nullable|boolean',
            'exige_documentos_responsaveis' => 'nullable|boolean',
            'tipos_aceitos' => 'nullable|string|max:100',
        ]);

        $documento = DocumentoAssunto::create([
            'assunto_requerimento_id' => $assunto->id,
            'nome'                    => $dados['nome'],
            'descricao'               => $dados['descricao'] ?? null,
            'link_modelo'             => !empty($dados['link_modelo']) ? trim($dados['link_modelo']) : null,
            'obrigatorio'             => $request->has('obrigatorio'),
            'exige_documentos_responsaveis' => $request->has('exige_documentos_responsaveis'),
            'tipos_aceitos'           => 'pdf,jpg,jpeg,png',
        ]);
        $this->atualizarArquivoModelo($documento, $request->file('arquivo_modelo'));

        return redirect()->route('admin.setores.edit', $assunto->setor_id)
            ->with('success', 'Documento anexado ao requerimento com sucesso!');
    }

    public function updateDocumento(Request $request, $documentoId)
    {
        $documento = DocumentoAssunto::with('assunto')->findOrFail($documentoId);
        $this->autorizarSetor((int) $documento->assunto->setor_id, 'criar_objeto_requerimento');

        $dados = $request->validate([
            'nome'          => 'required|string|max:255',
            'descricao'     => 'nullable|string|max:500',
            'link_modelo'   => 'nullable|url:http,https|max:2048',
            'arquivo_modelo' => 'nullable|file|mimes:docx|max:10240',
            'obrigatorio'   => 'nullable|boolean',
            'exige_documentos_responsaveis' => 'nullable|boolean',
            'tipos_aceitos' => 'nullable|string|max:100',
        ]);

        $documento->update([
            'nome'          => $dados['nome'],
            'descricao'     => $dados['descricao'] ?? null,
            'link_modelo'   => !empty($dados['link_modelo']) ? trim($dados['link_modelo']) : null,
            'obrigatorio'   => $request->has('obrigatorio'),
            'exige_documentos_responsaveis' => $request->has('exige_documentos_responsaveis'),
            'tipos_aceitos' => $dados['tipos_aceitos'] ?: 'pdf,jpg,jpeg,png',
        ]);
        $this->atualizarArquivoModelo($documento, $request->file('arquivo_modelo'));

        $setorId = $documento->assunto?->setor_id;

        return redirect()->route('admin.setores.edit', $setorId)
            ->with('success', 'Documento atualizado com sucesso!');
    }

    public function destroyDocumento($documentoId)
    {
        $documento = DocumentoAssunto::with('assunto')->findOrFail($documentoId);
        $this->autorizarSetor((int) $documento->assunto->setor_id, 'criar_objeto_requerimento');

        $setorId = $documento->assunto?->setor_id;
        if ($documento->arquivo_modelo) {
            Storage::disk('local')->delete($documento->arquivo_modelo);
        }
        $documento->delete();

        return redirect()->route('admin.setores.edit', $setorId)
            ->with('success', 'Documento removido com sucesso!');
    }

    public function visualizarModeloPdf($documentoId, ModeloDocumentoService $service)
    {
        $documento = DocumentoAssunto::with('assunto')->findOrFail($documentoId);
        $this->autorizarSetor((int) $documento->assunto?->setor_id, 'criar_objeto_requerimento');

        if (!$documento->arquivo_modelo || !Storage::disk('local')->exists($documento->arquivo_modelo)) {
            abort(404, 'Modelo DOCX não encontrado no servidor.');
        }

        try {
            $usuario = request()->user();
            $caminhoPdf = $service->gerarPdfParaAluno($documento, $usuario);
            $nome = 'modelo-' . \Illuminate\Support\Str::slug($documento->nome ?: 'termo') . '.pdf';

            return response()->file($caminhoPdf, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $nome . '"',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            logger()->warning('Não foi possível gerar preview em PDF do modelo: ' . $e->getMessage());
            return $this->baixarModeloDocx($documentoId);
        }
    }

    public function baixarModeloDocx($documentoId)
    {
        $documento = DocumentoAssunto::with('assunto')->findOrFail($documentoId);
        $this->autorizarSetor((int) $documento->assunto?->setor_id, 'criar_objeto_requerimento');

        if (!$documento->arquivo_modelo || !Storage::disk('local')->exists($documento->arquivo_modelo)) {
            abort(404, 'Modelo DOCX não encontrado no servidor.');
        }

        $nome = \Illuminate\Support\Str::slug($documento->nome ?: 'modelo') . '.docx';

        return Storage::disk('local')->download($documento->arquivo_modelo, $nome);
    }

    public function removerModeloDocx($documentoId)
    {
        $documento = DocumentoAssunto::with('assunto')->findOrFail($documentoId);
        $this->autorizarSetor((int) $documento->assunto?->setor_id, 'criar_objeto_requerimento');

        if ($documento->arquivo_modelo) {
            Storage::disk('local')->delete($documento->arquivo_modelo);
            $documento->update(['arquivo_modelo' => null]);
        }

        return redirect()->back()->with('success', 'Modelo DOCX removido com sucesso!');
    }

    private function atualizarArquivoModelo(DocumentoAssunto $documento, mixed $arquivo): void
    {
        if (!$arquivo) {
            return;
        }

        if (!app(ModeloDocumentoService::class)->isDocx($arquivo->getRealPath())) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'arquivo_modelo' => 'O arquivo enviado não é um documento DOCX válido.',
            ]);
        }

        $caminho = $arquivo->store('modelos_documentos', 'local');
        if (!$caminho) {
            throw new \RuntimeException('Não foi possível salvar o modelo DOCX no armazenamento local.');
        }

        $caminhoAnterior = $documento->arquivo_modelo;
        $documento->update(['arquivo_modelo' => $caminho]);
        if ($caminhoAnterior) {
            Storage::disk('local')->delete($caminhoAnterior);
        }
    }
}
