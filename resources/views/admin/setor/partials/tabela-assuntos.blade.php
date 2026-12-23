{{-- 2. REQUERIMENTOS DO MODELO COM OBSERVAÇÃO E DOCUMENTOS --}}
<div class="secao-bloco">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h3 style="margin: 0; font-size: 1.15rem; font-weight: 600; color: #1f2937;">
            2. Requerimentos e Documentos Exigidos
        </h3>
        @php
            $podeGerenciarObjeto = auth()->user()?->temPermissao('criar_objeto_requerimento');
        @endphp
        @if($podeGerenciarObjeto)
            <a href="{{ route('admin.setores.assuntos.create', $modelo->id) }}"
               class="btn-salvar"
               style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; padding: 7px 16px; font-weight: 600; font-size: 0.8125rem; border-radius: 6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Novo Requerimento
            </a>
        @else
            <button type="button" disabled title="Você não tem permissão para criar objetos de requerimento"
                    style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 16px; font-weight: 600; font-size: 0.8125rem; border-radius: 6px; background: #e5e7eb; color: #9ca3af; border: 1px solid #d1d5db; cursor: not-allowed;">
                Novo Requerimento
            </button>
        @endif
    </div>

    {{-- Formulários de update dos assuntos (fora da tabela para HTML 100% válido) --}}
    @foreach($modelo->assuntos as $assunto)
        <form id="form-assunto-update-{{ $assunto->id }}"
              action="{{ route('admin.assuntos.update', $assunto->id) }}"
              method="POST"
              enctype="multipart/form-data"
              style="display: none;">
            @csrf
            @method('PUT')
        </form>
    @endforeach

    <div style="overflow-x: auto;">
        <table class="tabela-assuntos">
            <thead>
                <tr>
                    <th class="col-descricao">Descrição do Requerimento</th>
                    <th class="col-observacao">Observação / Requisito</th>
                    <th class="col-docs">Documentos</th>
                    <th class="col-ativo">Ativo</th>
                    <th class="col-acoes">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($modelo->assuntos as $assunto)
                    @php
                        $modalId   = 'modal-editar-' . $assunto->id;
                        $docsCount = $assunto->documentos->count();
                    @endphp

                    <tr class="tr-assunto-linha">
                        <td title="{{ $assunto->descricao }}">{{ $assunto->descricao }}</td>
                        <td title="{{ $assunto->observacao }}" style="color: #6b7280;">
                            {{ $assunto->observacao ?: '—' }}
                        </td>
                        <td style="text-align: center;">
                            <span class="badge-docs {{ $docsCount > 0 ? 'has-docs' : '' }}">
                                {{ $docsCount }} Anexos
                            </span>
                        </td>
                        <td style="text-align: center;">
                            @if($assunto->ativo)
                                <span style="color: #059669; font-weight: 600; font-size: 0.75rem;">Sim</span>
                            @else
                                <span style="color: #dc2626; font-weight: 600; font-size: 0.75rem;">Não</span>
                            @endif
                        </td>
                        <td style="text-align: center; vertical-align: middle;">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 6px;">
                                @if($podeGerenciarObjeto)
                                    <button type="button"
                                            class="btn-editar-sm"
                                            data-modal-target="{{ $modalId }}"
                                            title="Editar requerimento e gerenciar documentos">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>
                                        Editar
                                    </button>
                                @else
                                    <button type="button"
                                            disabled
                                            title="Você não tem permissão para editar objetos de requerimento"
                                            style="display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; background: #e5e7eb; color: #9ca3af; border: 1px solid #d1d5db; cursor: not-allowed;">
                                        Editar
                                    </button>
                                @endif

                                @if($podeGerenciarObjeto)
                                <div class="arrow-actions" style="display: flex; flex-direction: column; gap: 2px;">
                                    @if ($assunto->ordem > $modelo->assuntos->min('ordem'))
                                        <form action="{{ route('admin.reordenarAssunto', [$assunto->id, 'up']) }}" method="POST" style="margin: 0;">
                                            @csrf
                                            <button type="submit" class="arrow-btn up" aria-label="Subir" style="padding: 1px;">
                                                <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width: 14px; height: 14px;">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5 12 3m0 0 7.5 7.5M12 3v18" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    @if ($assunto->ordem < $modelo->assuntos->max('ordem'))
                                        <form action="{{ route('admin.reordenarAssunto', [$assunto->id, 'down']) }}" method="POST" style="margin: 0;">
                                            @csrf
                                            <button type="submit" class="arrow-btn down" aria-label="Descer" style="padding: 1px;">
                                                <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width: 14px; height: 14px;">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5 12 21m0 0-7.5-7.5M12 21V3" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 20px; color: #6b7280;">Nenhum requerimento cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modais fora da tabela para evitar vazamento de layout e HTML inválido --}}
    @foreach($modelo->assuntos as $assunto)
        @include('admin.setor.partials.modal-editar', [
            'modalId'      => 'modal-editar-' . $assunto->id,
            'assunto'      => $assunto,
            'formUpdateId' => 'form-assunto-update-' . $assunto->id,
            'docsCount'    => $assunto->documentos->count(),
        ])
    @endforeach
</div>
