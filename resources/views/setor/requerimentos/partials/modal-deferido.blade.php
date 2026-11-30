<link rel="stylesheet" href="{{ asset('css/btn-ajuda.css') }}">


<x-modal id="modal-deferir/indeferir" title="Deferir/Indeferir">
    <div style="display: flex; justify-content: flex-end;"><button type="button" class="btn-ajuda" data-modal-target="modal-ajuda">?</button></div>
     <form action="{{ route('setor.requerimentos.atualizarStatus', [$setor->id, $requerimento->id]) }}" method="POST" enctype="multipart/form-data" id="formResultado">
            @csrf
            @method('PATCH')
        <label for="parecer" class="info-label">Resultado:</label>
        <div class="custom-select-wrapper">
            <select name="status" id="parecer" class="custom-select" required onchange="toggleMensagemIndeferido()">
                <option value="">Selecione...</option>
                <option value="Deferido" {{ $requerimento->status == 'Deferido' ? 'selected' : '' }}>Deferido</option>
                <option value="Indeferido" {{ $requerimento->status == 'Indeferido' ? 'selected' : '' }}>Indeferido</option>
            </select>
        </div>
        <br>
        <label for="observacao" class="info-label">Resposta | Parecer:</label>
        <textarea
            name="observacao"
            id="observacao"
            class="form-control"
            rows="3"
            placeholder="Descreva o parecer ou a resposta ao requerimento..."
            required
        >{{ old('observacao') }}</textarea>
        <br>
        <br>
        <div>
            <label for="arquivos_servidor" class="info-label">Anexar Documento / Parecer / Despacho (opcional):</label>
            <x-file-input
                name="arquivos[]"
                label=''
                help-text="Você pode anexar um ou mais documentos (PDF, imagens, documentos Word) para ficarem registrados no histórico desta tramitação."
                id="arquivos_servidor"
                class="form-control file-input"
                multiple
                accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
            />
        </div>

    </form>



            <x-slot:footer>
            <button type="button" data-modal-close class="btn-atualizar">
                Cancelar
            </button>

            <button
                type="submit"
                form="formResultado"
                class="btn-atualizar"
            >
               Enviar parecer
            </button>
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


<x-modal id="modal-ajuda" title="Deferir/Indeferir" size='sm'>
    <p>Aqui você pode dar um parecer ao aluno sobre o resultado da solicitação do requerimento.
    Para solicitar que ele faça alterações, acesse o local dedicado a isso no botão "Solicitar Alteração" no espaço de ações.
    </p>
</x-modal>
