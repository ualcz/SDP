<link rel="stylesheet" href="{{ asset('css/btn-ajuda.css') }}">


<x-modal id="modal-editar-{{ $assunto->id }}" title="Editar Requerimento">
    {{-- <p style="color: #9b2525; font-size: 0.875rem; line-height: 1.4; background: #fef2f2; padding: 12px 14px; border-radius: 6px; margin-bottom: 12px;">
        Estamos atualizando a função de edição de requerimentos, por favor, tente novamente mais tarde.
    </p> --}}

                            <div class="painel-edicao-assunto" style="background: #f8fafc; padding: 18px 20px;">

                                {{-- Campos de edição --}}
                                <div class="painel-campos">
                                    <div style="flex: 3; min-width: 220px;">
                                        <label class="label-campo">Descrição *</label>
                                        <input form="{{ $formUpdateId }}"
                                               type="text"
                                               name="descricao"
                                               value="{{ $assunto->descricao }}"
                                               required
                                               class="input-tabela">
                                    </div>
                                    <div style="flex: 4; min-width: 220px;">
                                        <label class="label-campo">Observação / Requisito</label>
                                        <input form="{{ $formUpdateId }}"
                                               type="text"
                                               name="observacao"
                                               value="{{ $assunto->observacao }}"
                                               placeholder="Ex: Necessita assinatura do coordenador"
                                               class="input-tabela">
                                    </div>
                                    <div style="flex: 4; min-width: 220px;">
                                        <label class="label-campo">Link da norma (opcional)</label>
                                        <input form="{{ $formUpdateId }}"
                                               type="url"
                                               name="link_norma"
                                               value="{{ $assunto->link_norma }}"
                                               placeholder="https://..."
                                               maxlength="2048"
                                               class="input-tabela">
                                    </div>

                                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 4px;">
                                        <label class="label-campo">Ativo</label>
                                        <input form="{{ $formUpdateId }}"
                                               type="checkbox"
                                               name="ativo"
                                               value="1"
                                               {{ $assunto->ativo ? 'checked' : '' }}
                                               style="width: 16px; height: 16px; accent-color: #2563eb; cursor: pointer;">
                                    </div>
                                </div>

                                {{-- Seção de documentos --}}
                                @include('admin.setor.partials.item-assunto-documentos', [
                                    'assunto'      => $assunto,
                                    'docsRowId'    => null,
                                    'docsCount'    => $docsCount,
                                    'formUpdateId' => $formUpdateId,
                                ])

                                {{-- Rodapé com Ações Estratégicas de Salvar --}}

                            </div>


            <x-slot:footer>
                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 14px; padding-top: 12px;">
                    <button type="button"
                            data-modal-close
                            class="btn-voltar"
                            style="padding: 6px 14px; font-size: 0.8125rem;">
                        Cancelar
                    </button>
                    <button form="{{ $formUpdateId }}"
                            type="submit"
                            class="btn-salvar"
                            style="padding: 7px 20px; font-size: 0.8125rem;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        Salvar Alterações
                    </button>
                </div>

        </x-slot:footer>

    @if(session('sucesso'))
        <div class="alert-sucesso">
            {{ session('sucesso') }}
        </div>
    @endif
        <x-loading-overlay
        form-id="formResultado"
        :mensagens="[
            'Atualizando status...',
            'Enviando email para o aluno...',
            'Atualizando sistema...',
            'Só mais um instante...'
        ]"
    />
</x-modal>



