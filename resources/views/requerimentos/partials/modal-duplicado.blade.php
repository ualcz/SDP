<div id="modal-requerimento-duplicado" role="dialog" aria-modal="true" aria-labelledby="modal-dup-titulo"
     style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 99999; align-items: center; justify-content: center; background: rgba(15, 23, 42, 0.65); padding: 16px; box-sizing: border-box;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 460px; width: 100%; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15); border: 1px solid #e2e8f0;">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
            <div style="width: 40px; height: 40px; border-radius: 50%; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
            </div>
            <h3 id="modal-dup-titulo" style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #0f172a;">
                Requerimento já enviado
            </h3>
        </div>

        <p id="modal-dup-mensagem" style="margin: 0 0 12px; color: #334155; font-size: 0.95rem; line-height: 1.5;"></p>

        <div id="modal-dup-detalhes" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; margin-bottom: 18px; font-size: 0.85rem; color: #475569;"></div>

        <div style="display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap;">
            <button type="button" id="btn-fechar-modal-duplicado"
                    style="padding: 9px 16px; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-weight: 600; font-size: 0.9rem; cursor: pointer;">
                Fechar
            </button>
            <a id="modal-dup-link" href="#"
               style="padding: 9px 16px; border-radius: 8px; background: #059669; color: #ffffff; font-weight: 600; font-size: 0.9rem; text-decoration: none; display: inline-flex; align-items: center;">
                Ver requerimento enviado →
            </a>
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('modal-requerimento-duplicado');
        const btnFechar = document.getElementById('btn-fechar-modal-duplicado');
        const elMensagem = document.getElementById('modal-dup-mensagem');
        const elDetalhes = document.getElementById('modal-dup-detalhes');
        const elLink = document.getElementById('modal-dup-link');

        if (!modal) return;

        const fechar = () => {
            modal.style.display = 'none';
        };

        btnFechar?.addEventListener('click', fechar);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) fechar();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.style.display === 'flex') fechar();
        });

        window.abrirModalRequerimentoDuplicado = function (dados = {}) {
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }

            elMensagem.textContent = dados.message || dados.mensagem || 'Você já enviou um requerimento deste mesmo tipo nos últimos 10 minutos.';
            elLink.href = dados.requerimento_url || dados.url || '#';

            const partes = [];
            if (dados.protocolo) partes.push(`<div><strong>Protocolo:</strong> ${dados.protocolo}</div>`);
            if (dados.objeto) partes.push(`<div><strong>Assunto:</strong> ${dados.objeto}</div>`);

            if (partes.length > 0) {
                elDetalhes.innerHTML = partes.join('');
                elDetalhes.style.display = 'block';
            } else {
                elDetalhes.style.display = 'none';
            }

            modal.style.display = 'flex';
        };

        @if (session('requerimento_duplicado'))
            document.addEventListener('DOMContentLoaded', () => {
                window.abrirModalRequerimentoDuplicado(@json(session('requerimento_duplicado')));
            });
        @endif
    })();
</script>
