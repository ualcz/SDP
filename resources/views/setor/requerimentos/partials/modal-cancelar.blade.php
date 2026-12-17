<x-modal id="modal-cancelar" title="Cancelar Requerimento">
    <form action="{{ route('setor.requerimentos.atualizarStatus', [$setor->id, $requerimento->id]) }}" method="POST"
        id="formCancelar">
        @csrf
        @method('PATCH')

        <input type="hidden" name="status" value="Cancelado">

        <div
            style="background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px; border-radius: 6px; margin: 12px 0; font-size: 0.9rem; line-height: 1.4;">
            <strong>Atenção:</strong> Ao confirmar, este requerimento será marcado como <strong>Cancelado</strong> de
            forma definitiva e não poderá mais ser tramitado. A justificativa ficará registrada no histórico e o aluno
            será notificado por e-mail.
        </div>

        <label for="observacao_cancelar" class="info-label">
            Justificativa do cancelamento: <span style="color: #dc2626;">*</span>
        </label>
        <textarea name="observacao" id="observacao_cancelar" class="form-control" rows="3" required
            placeholder="Informe a justificativa para cancelar este requerimento...">{{ old('observacao') }}</textarea>
    </form>

    <x-slot:footer>
        <button type="button" data-modal-close class="btn-atualizar">
            Voltar
        </button>

        <button type="submit" form="formCancelar" class="btn-atualizar"
            style="background-color: #dc2626; border-color: #dc2626; color: #fff;">
            Confirmar cancelamento
        </button>
    </x-slot:footer>
</x-modal>

<x-loading-overlay form-id="formCancelar" :mensagens="[
        'Cancelando requerimento...',
        'Registrando justificativa no histórico...',
        'Notificando o aluno por e-mail...'
    ]" />