import { getSetorAtualId } from './setor.js?v=20261218';

export function verInfoAluno() {
    const divInfoAluno = document.querySelector('.info-aluno');
    divInfoAluno.classList.toggle('active');

    const imgBotao = document.querySelector('#ver-info-aluno img');

    if (divInfoAluno.classList.contains('active')) {
        imgBotao.src = "/img/icons/chevron-up.svg";
    } else {
        imgBotao.src = "/img/icons/chevron-down.svg";
    }
}

export function alternarObjetoOutro(ativo) {
    const campoOutro = document.querySelector('input[name="objeto_outro"]');
    if (!campoOutro) return;

    campoOutro.disabled = !ativo;
    campoOutro.style.backgroundColor = ativo ? '#fff' : '#f1f5f9';
    campoOutro.style.borderColor = ativo ? '#ccc' : '#cbd5e1';
    campoOutro.style.color = ativo ? '#111827' : '#64748b';
    campoOutro.style.cursor = ativo ? 'text' : 'not-allowed';

    const ajudaOutro = document.getElementById('objeto-outro-ajuda');
    if (ajudaOutro) ajudaOutro.style.display = ativo ? 'none' : 'flex';

    if (ativo) {
        mostrarDocumentosAssunto('outro');
    } else {
        campoOutro.value = '';
    }
}

export function atualizarAssuntoSelecionado(input) {
    const assuntoId = document.querySelector('input[name="assunto_requerimento_id"]');
    if (assuntoId) {
        assuntoId.value = input.dataset.assuntoId || '';
    }
}

export function mudarPasso(passo) {
    // Etapa 1 → 2: validar se um setor foi selecionado
    if (passo === 2 && !getSetorAtualId()) {
        const inputSetorId = document.querySelector('input[name="setor_id"]');
        if (!inputSetorId || !inputSetorId.value) {
            alert('Por favor, selecione um Setor antes de prosseguir.');
            return;
        }
    }

    if (passo === 3) {
        const radioChecked = document.querySelector('input[name="objetoDoRequerimento"]:checked');
        if (!radioChecked) {
            alert('Por favor, selecione um Objeto do Requerimento antes de prosseguir.');
            return;
        }

        const motivo = document.querySelector('textarea[name="motivo"]');
        const erroMotivo = document.getElementById('erro-motivo');
        if (!motivo || !motivo.value.trim()) {
            if (erroMotivo) erroMotivo.style.display = 'block';
            if (motivo) {
                motivo.style.borderColor = '#dc2626';
                motivo.focus();
                motivo.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            alert('Por favor, preencha a Justificativa / Motivo antes de prosseguir.');
            return;
        } else {
            if (erroMotivo) erroMotivo.style.display = 'none';
            if (motivo) motivo.style.borderColor = '';
        }
    }

    document.querySelectorAll('.form-step').forEach(el => {
        el.style.display = 'none';
    });

    const etapaAlvo = document.querySelector(`.form-step[data-step="${passo}"]`);
    if (etapaAlvo) {
        etapaAlvo.style.display = 'block';
        etapaAlvo.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const estadoHistorico = window.history.state;
        window.history.replaceState({
            ...(estadoHistorico && typeof estadoHistorico === 'object' ? estadoHistorico : {}),
            sdpRequerimentoEtapa: passo
        }, '');
    }
}

export function mostrarDocumentosAssunto(index) {
    document.querySelectorAll('.bloco-documentos-assunto').forEach((el) => {
        const ativo = (index === 'outro') ? (el.id === 'bloco-doc-outro') : (el.id === `bloco-doc-${index}`);
        el.style.display = ativo ? 'block' : 'none';
        el.querySelectorAll('input[type="file"]').forEach(input => {
            input.disabled = !ativo;
        });
    });

    if (typeof window.verificarDocumentosObrigatorios === 'function') {
        window.verificarDocumentosObrigatorios();
    }
}
