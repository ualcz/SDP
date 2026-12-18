import { processarCompressaoInput } from './form/image-compressor.js?v=20261218';
import {
    alternarObjetoOutro,
    atualizarAssuntoSelecionado,
    mostrarDocumentosAssunto,
    mudarPasso,
    verInfoAluno
} from './form/steps.js?v=20261218';
import { selecionarSetor } from './form/setor.js?v=20261218';

// Expõe funções usadas por atributos inline (onclick/onchange) e scripts Blade
window.verInfoAluno = verInfoAluno;
window.alternarObjetoOutro = alternarObjetoOutro;
window.atualizarAssuntoSelecionado = atualizarAssuntoSelecionado;
window.selecionarSetor = selecionarSetor;
window.mudarPasso = mudarPasso;
window.mostrarDocumentosAssunto = mostrarDocumentosAssunto;

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[action*="enviar-email"]');
    if (!form) return;

    const radioSelecionado = form.querySelector('input[name="objetoDoRequerimento"]:checked');
    radioSelecionado?.dispatchEvent(new Event('change', { bubbles: true }));

    let etapaInicial = Number(window.history.state?.sdpRequerimentoEtapa);
    if (![1, 2, 3].includes(etapaInicial)) {
        etapaInicial = 1;
    }

    if (etapaInicial > 1 && !form.querySelector('input[name="setor_id"]')?.value) {
        etapaInicial = 1;
    }

    if (etapaInicial === 3) {
        const temObjeto = form.querySelector('input[name="objetoDoRequerimento"]:checked');
        const motivo = form.querySelector('textarea[name="motivo"]');
        if (!temObjeto || !motivo?.value.trim()) {
            etapaInicial = 2;
        }
    }

    mudarPasso(etapaInicial);

    const btnEnviar = form.querySelector('button[type="submit"]');

    function habilitarBotao(habilitar) {
        if (!btnEnviar) return;
        btnEnviar.disabled = !habilitar;

        if (habilitar) {
            btnEnviar.style.opacity = '1';
            btnEnviar.style.cursor = 'pointer';
            btnEnviar.title = '';
        } else {
            btnEnviar.style.opacity = '0.45';
            btnEnviar.style.cursor = 'not-allowed';
            btnEnviar.title = 'Anexe todos os documentos obrigatórios para enviar';
        }
    }

    // Verifica se todos os documentos obrigatórios do bloco visível estão preenchidos
    function verificarDocumentosObrigatorios() {
        const blocoAtivo = Array.from(
            document.querySelectorAll('.bloco-documentos-assunto')
        ).find(b => b.style.display !== 'none' && window.getComputedStyle(b).display !== 'none');

        if (!blocoAtivo) {
            habilitarBotao(true);
            return;
        }

        const inputs = blocoAtivo.querySelectorAll('input[type="file"][data-obrigatorio="true"]');

        if (inputs.length === 0) {
            habilitarBotao(true);
            return;
        }

        const todoPreenchido = Array.from(inputs).every(input =>
            input.files && input.files.length > 0 && input.dataset.compressing !== 'true'
        );

        habilitarBotao(todoPreenchido);

        inputs.forEach(input => {
            if (input.files && input.files.length > 0) {
                input.style.outline = '2px solid #10b981';
                input.style.borderRadius = '4px';
            } else {
                input.style.outline = '';
            }
        });
    }

    window.verificarDocumentosObrigatorios = verificarDocumentosObrigatorios;

    // Reage a qualquer mudança de arquivo no formulário
    form.addEventListener('change', async (e) => {
        if (e.target.matches('input[type="file"]')) {
            const input = e.target;
            const processamento = processarCompressaoInput(input);
            verificarDocumentosObrigatorios();
            await processamento;
            const feedbackBox = document.getElementById(input.dataset.feedbackId);
            if (feedbackBox) {
                const lista = feedbackBox.querySelector('ul');
                lista.innerHTML = '';
                Array.from(input.files || []).forEach(file => {
                    const item = document.createElement('li');
                    item.textContent = `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                    lista.appendChild(item);
                });
                feedbackBox.style.display = input.files && input.files.length > 0 ? 'block' : 'none';
            }
            verificarDocumentosObrigatorios();
        }
    });

    // Reage à mudança de assunto (troca de bloco visível)
    const observer = new MutationObserver(() => {
        verificarDocumentosObrigatorios();
    });

    document.querySelectorAll('.bloco-documentos-assunto').forEach(bloco => {
        observer.observe(bloco, { attributes: true, attributeFilter: ['style'] });
    });

    // Limpa aviso de erro da justificativa ao digitar
    const campoMotivo = form.querySelector('textarea[name="motivo"]');
    if (campoMotivo) {
        campoMotivo.addEventListener('input', () => {
            const erroMotivo = document.getElementById('erro-motivo');
            if (campoMotivo.value.trim()) {
                campoMotivo.style.borderColor = '';
                if (erroMotivo) erroMotivo.style.display = 'none';
            }
        });
    }

    // Estado inicial
    verificarDocumentosObrigatorios();
});
