@auth
    @if(auth()->user()->role === 'aluno' && !request()->routeIs('requerimentos.aluno.visualizar'))
        @php
            $reqsPendentesDoc = \App\Models\Requerimento::where('usuario_id', auth()->id())
                ->where('status', 'Pendente')
                ->with([
                    'historicos' => function ($q) {
                        $q->orderByDesc('created_at');
                    }
                ])
                ->get();
        @endphp


        @if($reqsPendentesDoc->isNotEmpty())
            <x-modal id="modal-pendencia-global" title="Ação Necessária: Documento Pendente">
                <div style="font-size: 0.95rem; color: #374151; line-height: 1.5;">
                    <p style="margin-bottom: 12px;">
                        Você possui <strong>{{ $reqsPendentesDoc->count() }}</strong>
                        {{ $reqsPendentesDoc->count() === 1 ? 'requerimento aguardando' : 'requerimentos aguardando' }}
                        o envio de documento complementar:
                    </p>

                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        @foreach($reqsPendentesDoc as $reqPend)
                            @php
                                $histPendencia = $reqPend->historicos->first(function ($h) {
                                    return !empty(trim((string) $h->nome_documento_solicitado)) || (bool) $h->solicita_novo_documento;
                                }) ?? $reqPend->historicos->first();
                                $docSolicitado = !empty(trim((string) ($histPendencia?->nome_documento_solicitado ?? '')))
                                    ? $histPendencia->nome_documento_solicitado
                                    : ($histPendencia?->observacao ?: 'Documento complementar');
                                $objetoTexto = trim((string) ($reqPend->objeto_do_requerimento ?? $reqPend->assunto?->descricao ?? ''));
                            @endphp
                            <div
                                style="background: #fffbeb; border: 1px solid #fcd34d; border-radius: 8px; padding: 14px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                                <div style="flex: 1 1 220px;">
                                    <div style="font-weight: 700; color: #92400e; font-size: 0.95rem;">
                                        Protocolo {{ $reqPend->numero_protocolo ?? ('#' . $reqPend->id) }}@if($objetoTexto !== '') —
                                        {{ $objetoTexto }}@endif
                                    </div>
                                    <div style="font-size: 0.85rem; color: #78350f; margin-top: 4px;">
                                        <strong>Documento solicitado:</strong> {{ $docSolicitado }}
                                    </div>
                                </div>
                                <a href="{{ route('requerimentos.aluno.visualizar', $reqPend->id) }}"
                                    style="display: inline-block; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 0.875rem; background-color: #d97706; color: #fff; text-decoration: none; white-space: nowrap;">
                                    Enviar documento
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>

                <x-slot:footer>
                    <button type="button" data-modal-close
                        style="padding: 8px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; color: #374151; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                        Fechar
                    </button>
                </x-slot:footer>
            </x-modal>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const modalPendencia = document.getElementById('modal-pendencia-global');
                    if (modalPendencia) {
                        modalPendencia.classList.add('active');
                        document.body.classList.add('modal-open');
                    }
                });
            </script>
        @endif
    @endif
@endauth
