import { mudarPasso, mostrarDocumentosAssunto } from './steps.js?v=20261218';

let setorAtualId = null;

function escaparHtml(valor) {
    return String(valor ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

export function getSetorAtualId() {
    return setorAtualId;
}

export function selecionarSetor(setorId) {
    const setores = window.SDP_SETORES || [];
    const setor = setores.find(s => String(s.id) === String(setorId));
    if (!setor) return;

    setorAtualId = setorId;

    // 1. Destacar card selecionado
    document.querySelectorAll('.cardapio-card').forEach(card => {
        card.classList.remove('cardapio-card-ativo');
        const btn = card.querySelector('.cardapio-btn');
        if (btn) {
            btn.classList.remove('active');
            btn.textContent = 'Acessar Formulário →';
        }
    });
    const cardAtivo = document.getElementById('card-setor-' + setorId);
    if (cardAtivo) {
        cardAtivo.classList.add('cardapio-card-ativo');
        const btn = cardAtivo.querySelector('.cardapio-btn');
        if (btn) {
            btn.classList.add('active');
            btn.textContent = 'Setor Selecionado ✓';
        }
    }

    // 2. Atualizar setor_id e setor nos hidden inputs do form
    const inputSetorId = document.querySelector('input[name="setor_id"]');
    const inputSetor   = document.querySelector('input[name="setor"]');
    if (inputSetorId) inputSetorId.value = setorId;
    if (inputSetor)   inputSetor.value   = setorId;
    const inputAssuntoId = document.querySelector('input[name="assunto_requerimento_id"]');
    if (inputAssuntoId) inputAssuntoId.value = '';

    // 3. Atualizar título e nome nas etapas 2 e 3
    const titulo = setor.titulo || 'Requerimento Geral';
    const nomeSetor = setor.setor_nome || 'Setor Responsável';
    ['etapa2', 'etapa3'].forEach(sufixo => {
        const elTitulo = document.getElementById('titulo-setor-' + sufixo);
        const elNome   = document.getElementById('nome-setor-' + sufixo);
        if (elTitulo) elTitulo.textContent = titulo;
        if (elNome)   elNome.textContent   = nomeSetor;
    });

    // 4. Reconstruir lista de objetos (etapa 2)
    const containerObjetos = document.getElementById('container-objetos');
    if (containerObjetos) {
        containerObjetos.innerHTML = '';
        const assuntos = setor.assuntos_detalhes || [];
        assuntos.forEach((assunto, idx) => {
            const descricao = assunto.descricao || assunto.titulo || '';
            const obs       = assunto.observacao || '';
            const linkNorma = assunto.link_norma || '';

            const label = document.createElement('label');
            label.className = 'opcao-objeto-card';

            let normaBtn = '';
            if (linkNorma) {
                normaBtn = `<a href="${linkNorma}" target="_blank" rel="noopener noreferrer"
                               onclick="event.stopPropagation()" class="opcao-norma-btn"
                               title="Consultar norma" aria-label="Consultar norma de ${descricao}">?</a>`;
            }

            let obsHtml = '';
            if (obs) {
                obsHtml = `<span class="opcao-observacao">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                    ${obs}
                </span>`;
            }

            label.innerHTML = `
                <span class="opcao-header">
                    <input type="radio" class="opcao-radio" name="objetoDoRequerimento" value="${descricao}"
                           data-assunto-id="${assunto.id || ''}"
                           onchange="atualizarAssuntoSelecionado(this); alternarObjetoOutro(false); mostrarDocumentosAssunto(${idx});
                                     document.querySelectorAll('.opcao-objeto-card').forEach(el => el.classList.remove('opcao-selecionada'));
                                     this.closest('.opcao-objeto-card').classList.add('opcao-selecionada');">
                    <span class="opcao-titulo">${descricao}</span>
                    ${normaBtn}
                </span>
                ${obsHtml}
            `;
            containerObjetos.appendChild(label);
        });
    }

    // 5. Reconstruir blocos de documentos (etapa 3)
    const containerDocs = document.getElementById('container-documentos');
    if (containerDocs) {
        const modeloUrlTemplate = containerDocs.dataset.modeloUrlTemplate || '';
        containerDocs.innerHTML = '';
        const assuntos  = setor.assuntos_detalhes || [];
        const alunoMenor = window.SDP_MENOR || false;

        assuntos.forEach((assunto, idx) => {
            const docs = assunto.documentos_obrigatorios || [];
            const div  = document.createElement('div');
            div.className = 'bloco-documentos-assunto';
            div.id        = 'bloco-doc-' + idx;
            div.style.display = idx === 0 ? '' : 'none';

            let docsHtml = '';
            if (docs.length > 0) {
                docsHtml += `<h3 style="font-size:1.25rem;text-align:center;margin-bottom:12px;">Documentos Obrigatórios</h3>`;
                docs.forEach(doc => {
                    const obrigatorioLabel = doc.obrigatorio
                        ? '<span style="color:#dc2626;font-weight:normal;">(Obrigatório)</span>'
                        : '<span style="color:#6b7280;font-weight:normal;">(Opcional)</span>';
                    const descricaoBox = doc.descricao?.trim()
                        ? `<div style="background:#fffbeb;color:#78350f;padding:10px 14px;margin:8px 0 12px;font-size:15px;font-weight:600;line-height:1.5;border:1px solid #fcd34d;">${doc.descricao}</div>`
                        : '';
                    const tipos = (doc.tipos_aceitos || '.pdf,.doc,.docx,.png,.jpg,.jpeg')
                        .replace(/\s/g, '').replace(/\./g, '').split(',').map(t => '.' + t).join(',');
                    const docId = doc.id ?? idx;
                    const feedbackId = `feedback-documento-${idx}-${docId}`;
                    const exigeDocumentoResponsavel = alunoMenor && doc.exige_documentos_responsaveis;
                    let modeloActions = '';

                    if (doc.arquivo_modelo) {
                        const modeloUrl = modeloUrlTemplate
                            ? modeloUrlTemplate.replace('__ID__', encodeURIComponent(docId))
                            : `/documentos-assunto/${encodeURIComponent(docId)}/modelo`;
                        modeloActions += `
                            <a href="${escaparHtml(modeloUrl)}"
                               style="display:inline-flex;align-items:center;gap:6px;color:#1d4ed8;font-size:13px;line-height:1.2;font-weight:600;text-decoration:underline;"
                               title="Baixar modelo preenchido com seus dados em formato PDF">
                                <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                Baixar modelo preenchido (PDF)
                            </a>`;
                    }

                    if (doc.link_modelo) {
                        let linkExterno = '';
                        try {
                            const url = new URL(doc.link_modelo, window.location.origin);
                            if (url.protocol === 'http:' || url.protocol === 'https:') {
                                linkExterno = url.href;
                            }
                        } catch (_) {}

                        if (linkExterno) {
                            modeloActions += `
                                <a href="${escaparHtml(linkExterno)}" target="_blank" rel="noopener noreferrer"
                                   style="display:inline-flex;align-items:center;gap:6px;color:#0284c7;font-size:13px;line-height:1.2;font-weight:600;text-decoration:underline;"
                                   title="Acessar site ou formul\u00E1rio externo">
                                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                        <polyline points="15 3 21 3 21 9"></polyline>
                                        <line x1="10" y1="14" x2="21" y2="3"></line>
                                    </svg>
                                    Acessar site / formul\u00E1rio externo
                                </a>`;
                        }
                    }

                    const modeloActionsBox = modeloActions
                        ? `<div style="display:flex;flex-wrap:wrap;gap:14px;margin:4px 0 12px;">${modeloActions}</div>`
                        : '';
                    docsHtml += `
                        <div class="campo documento-configurado ${doc.obrigatorio ? 'documento-obrigatorio' : ''}">
                            <label style="display:block;font-weight:bold;margin-bottom:4px;font-size:14px;">
                                ${doc.nome} ${obrigatorioLabel}
                            </label>
                            ${descricaoBox}
                            ${modeloActionsBox}
                            <small style="display:block;color:#666;margin-bottom:8px;font-size:12px;">
                                ${doc.obrigatorio ? 'Campo obrigatório.' : 'Documento opcional. Selecione um arquivo.'}
                            </small>
                            <label class="custom-file-upload">
                                <input type="file" class="doc-file-input"
                                       name="documentos[${docId}]"
                                       accept="${tipos}"
                                       data-obrigatorio="${doc.obrigatorio ? 'true' : 'false'}"
                                       data-feedback-id="${feedbackId}">
                                <div class="file-upload-text">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 8px;display:block;">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <polyline points="17 8 12 3 7 8"/>
                                        <line x1="12" y1="3" x2="12" y2="15"/>
                                    </svg>
                                    <strong>Clique aqui</strong> para selecionar os arquivos
                                </div>
                            </label>
                            <div id="${feedbackId}" class="file-feedback-box">
                                <strong>Arquivos selecionados:</strong>
                                <ul></ul>
                            </div>
                            ${exigeDocumentoResponsavel ? `
                                <label style="display:block;font-weight:bold;margin:16px 0 4px;font-size:14px;">
                                    ${doc.nome} de um responsável legal
                                    <span style="color:#dc2626;font-weight:normal;">(Obrigatório)</span>
                                </label>
                                <small style="display:block;color:#666;margin-bottom:8px;font-size:12px;">
                                    Anexe a cópia do documento de um responsável.
                                </small>
                                <label class="custom-file-upload">
                                    <input type="file" class="doc-file-input"
                                           name="documentos_responsavel[${docId}]"
                                           accept="${tipos}"
                                           data-obrigatorio="true"
                                           data-feedback-id="${feedbackId}-responsavel">
                                    <div class="file-upload-text">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 8px;display:block;">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="17 8 12 3 7 8"/>
                                            <line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                        <strong>Clique aqui</strong> para selecionar os arquivos
                                    </div>
                                </label>
                                <div id="${feedbackId}-responsavel" class="file-feedback-box">
                                    <strong>Arquivos selecionados:</strong>
                                    <ul></ul>
                                </div>
                            ` : ''}
                        </div>`;
                });
            } else {
                docsHtml = `<p style="color:#666;font-size:14px;margin-bottom:12px;">Este assunto não possui documentos obrigatórios.</p>`;
            }

            div.innerHTML = `
                <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:6px;padding:10px 14px;margin-bottom:16px;">
                    <span style="font-size:12px;color:#15803d;text-transform:uppercase;font-weight:600;display:block;">Assunto Selecionado:</span>
                    <strong style="font-size:16px;color:#047857;">${assunto.descricao}</strong>
                </div>
                ${docsHtml}
            `;
            containerDocs.appendChild(div);
        });

        if (typeof window.verificarDocumentosObrigatorios === 'function') {
            const observer = new MutationObserver(() => window.verificarDocumentosObrigatorios());
            containerDocs.querySelectorAll('.bloco-documentos-assunto').forEach(bloco => {
                observer.observe(bloco, { attributes: true, attributeFilter: ['style'] });
            });
            window.verificarDocumentosObrigatorios();
        }
    }

    // 6. Limpar seleção de objeto anterior
    document.querySelectorAll('input[name="objetoDoRequerimento"]').forEach(r => r.checked = false);
    mostrarDocumentosAssunto(0);
    mudarPasso(2);
}
