/**
 * Comprime uma imagem no navegador utilizando Canvas API.
 * Reduz resolução e qualidade preservando total legibilidade de textos e assinaturas,
 * evitando picos de memória em dispositivos móveis (sem FileReader/DataURL).
 */
export async function comprimirImagem(file, maxDimension = 1920, quality = 0.78) {
    if (!file.type.match(/^image\/(jpeg|jpg|png|webp)$/i) || file.size < 350 * 1024) {
        return file;
    }

    let bitmap = null;
    let img = null;
    let objectUrl = null;
    const canvas = document.createElement('canvas');

    try {
        let origWidth = 0;
        let origHeight = 0;

        if (typeof createImageBitmap === 'function') {
            bitmap = await createImageBitmap(file);
            origWidth = bitmap.width;
            origHeight = bitmap.height;
        } else {
            objectUrl = URL.createObjectURL(file);
            img = await new Promise((resolve, reject) => {
                const image = new Image();
                image.onload = () => resolve(image);
                image.onerror = reject;
                image.src = objectUrl;
            });
            origWidth = img.width;
            origHeight = img.height;
        }

        let width = origWidth;
        let height = origHeight;

        if (width > maxDimension || height > maxDimension) {
            if (width > height) {
                height = Math.round((height * maxDimension) / width);
                width = maxDimension;
            } else {
                width = Math.round((width * maxDimension) / height);
                height = maxDimension;
            }
        }

        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(bitmap || img, 0, 0, width, height);

        if (bitmap && typeof bitmap.close === 'function') {
            bitmap.close();
            bitmap = null;
        }
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        if (img) {
            img.src = '';
            img = null;
        }

        const blob = await new Promise((resolve) => {
            canvas.toBlob((b) => resolve(b), 'image/jpeg', quality);
        });

        if (!blob || blob.size >= file.size) {
            return file;
        }

        const novoNome = file.name.replace(/\.[^.]+$/, '.jpg');
        const compressedFile = new File([blob], novoNome, {
            type: 'image/jpeg',
            lastModified: Date.now()
        });

        compressedFile.tamanhoOriginal = file.size;
        return compressedFile;
    } catch (err) {
        console.warn('Falha ao comprimir imagem, usando arquivo original:', err);
        return file;
    } finally {
        if (bitmap && typeof bitmap.close === 'function') {
            bitmap.close();
        }
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }
        canvas.width = 0;
        canvas.height = 0;
    }
}

/**
 * Intercepta a seleção de arquivos e comprime imagens pesadas antes do upload.
 */
export async function processarCompressaoInput(input) {
    if (!input.files || input.files.length === 0 || input.dataset.compressing === 'true') {
        return;
    }

    const arquivosOriginais = Array.from(input.files);
    const temImagemPesada = arquivosOriginais.some(
        f => f.type.match(/^image\/(jpeg|jpg|png|webp)$/i) && f.size >= 350 * 1024
    );

    if (!temImagemPesada) {
        return;
    }

    input.dataset.compressing = 'true';
    const cardCampo = input.closest('.campo') || input.parentElement;
    const feedbackBox = cardCampo?.querySelector('.file-feedback-box');

    let statusAviso = cardCampo?.querySelector('.status-otimizando');
    if (!statusAviso) {
        statusAviso = document.createElement('div');
        statusAviso.className = 'status-otimizando';
        statusAviso.style.cssText = 'color: #0284c7; font-size: 12px; margin-top: 6px; font-weight: 500; display: flex; align-items: center; gap: 4px;';
        statusAviso.innerHTML = '⚡ <em>Otimizando imagens para envio rápido...</em>';
        if (feedbackBox) {
            feedbackBox.appendChild(statusAviso);
        } else if (cardCampo) {
            cardCampo.appendChild(statusAviso);
        }
    }

    try {
        const arquivosProcessados = [];
        for (const file of arquivosOriginais) {
            arquivosProcessados.push(await comprimirImagem(file));
        }

        const dataTransfer = new DataTransfer();
        arquivosProcessados.forEach(f => dataTransfer.items.add(f));
        input.files = dataTransfer.files;

        const lista = cardCampo?.querySelector('ul');
        if (lista) {
            lista.innerHTML = '';
            Array.from(input.files).forEach(file => {
                const li = document.createElement('li');
                const tamanhoMB = (file.size / 1024 / 1024).toFixed(2);
                if (file.tamanhoOriginal) {
                    const originalMB = (file.tamanhoOriginal / 1024 / 1024).toFixed(2);
                    li.innerHTML = `<strong>${file.name}</strong> (${tamanhoMB} MB <span style="color:#059669; font-weight:600;">✓ Reduzido de ${originalMB} MB</span>)`;
                } else {
                    li.textContent = `${file.name} (${tamanhoMB} MB)`;
                }
                lista.appendChild(li);
            });
        }
    } catch (err) {
        console.warn('Erro ao otimizar imagem no cliente:', err);
    } finally {
        if (statusAviso) {
            statusAviso.remove();
        }
        input.dataset.compressing = 'false';
    }
}
