/**
 * Utilidades JS compartidas por todo el panel administrativo.
 * Se carga en admin_head.php (una sola vez por página), antes que el JS
 * propio de cada módulo, por lo que estas funciones quedan disponibles
 * como globales para cualquier script que se cargue después.
 */

// Escapa texto antes de insertarlo como HTML, para evitar XSS al pintar
// datos que vienen del servidor (nombres, descripciones, etc.) en el DOM.
function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

/*
 * Cuadros de diálogo del sistema: reemplazan a window.confirm / alert / prompt.
 * Los nativos muestran "<dominio> dice", con otra letra y otros botones; estos usan
 * el mismo aspecto que los modales de confirmación de mantenimientos.css
 * (.maintenance-modal: ícono, X arriba, «✕ Cancelar» y «✓ Aceptar»).
 *
 *   cplConfirmar({ titulo, mensaje, ayuda, textoAceptar, icono, variante }) -> Promise<boolean>
 *   cplAvisar({ titulo, mensaje, ayuda, icono, variante })                  -> Promise<void>
 *   cplPedirTexto({ titulo, mensaje, etiqueta, placeholder, valor })        -> Promise<string|null>
 *
 * variante: 'advertencia' (naranja, por defecto) | 'peligro' (rojo) | 'ok' (verde).
 * Cancelar, la X, Esc y el clic en el fondo devuelven false / null.
 * Si mantenimientos.css no estuviera cargado, se usa el diálogo nativo como respaldo.
 */
(function () {
    const CLASE_ICONO = {
        advertencia: '',
        peligro: ' maintenance-confirmation-icon--delete',
        ok: ' maintenance-confirmation-icon--activate',
    };
    let contador = 0;

    function hayEstilos() {
        return !!document.querySelector('link[href*="mantenimientos.css"]');
    }

    function abrirDialogo(op) {
        return new Promise((resolve) => {
            const id = 'cplDialogo' + (++contador);
            const elementoPrevio = document.activeElement;
            const variante = CLASE_ICONO[op.variante] !== undefined ? op.variante : 'advertencia';
            const peligro = variante === 'peligro';

            const modal = document.createElement('div');
            modal.className = 'maintenance-modal';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.setAttribute('aria-labelledby', id + 'Titulo');
            // Por encima de cualquier otra capa de la pantalla (algunas usan 9999).
            modal.style.zIndex = '100000';

            modal.innerHTML = `
                <div class="maintenance-modal__backdrop" data-cpl="fondo"></div>
                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="${id}Titulo" data-cpl="titulo"></h2>
                            <p data-cpl="subtitulo" hidden></p>
                        </div>
                        <button type="button" class="maintenance-modal__close" data-cpl="cerrar" aria-label="Cerrar" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>
                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon${CLASE_ICONO[variante]}" aria-hidden="true">
                            <i class="fa-solid" data-cpl="icono"></i>
                        </div>
                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" data-cpl="mensaje"></p>
                            <p class="maintenance-confirmation-help" data-cpl="ayuda" hidden></p>
                        </div>
                        <div class="maintenance-form__group" data-cpl="campo" hidden>
                            <label for="${id}Campo" data-cpl="etiqueta"></label>
                            <input type="text" id="${id}Campo" autocomplete="off">
                        </div>
                    </div>
                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" data-cpl="cancelar" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button${peligro ? ' maintenance-primary-button--delete' : ''}" data-cpl="aceptar">
                            <i class="fa-solid ${op.iconoAceptar || 'fa-check'}" aria-hidden="true"></i>
                            <span data-cpl="textoAceptar"></span>
                        </button>
                    </footer>
                </div>`;

            const el = (nombre) => modal.querySelector('[data-cpl="' + nombre + '"]');
            // Todo el texto variable entra con textContent: nunca se interpreta como HTML.
            el('titulo').textContent = op.titulo || 'Confirmar';
            el('mensaje').textContent = op.mensaje || '';
            el('textoAceptar').textContent = op.textoAceptar || 'Aceptar';
            (op.icono || 'fa-circle-question').split(/\s+/).filter(Boolean).forEach((clase) => el('icono').classList.add(clase));

            if (op.subtitulo) {
                el('subtitulo').textContent = op.subtitulo;
                el('subtitulo').hidden = false;
            }
            if (op.ayuda) {
                el('ayuda').textContent = op.ayuda;
                el('ayuda').hidden = false;
            }

            const campo = op.conCampo ? modal.querySelector('input') : null;
            if (op.conCampo) {
                el('campo').hidden = false;
                el('etiqueta').textContent = op.etiqueta || '';
                campo.placeholder = op.placeholder || '';
                campo.value = op.valor || '';
            }
            if (op.soloAceptar) {
                el('cancelar').hidden = true;
            }

            const yaBloqueado = document.body.classList.contains('maintenance-modal-open');
            let cerrado = false;

            const cerrar = (aceptado) => {
                if (cerrado) return;
                cerrado = true;
                document.removeEventListener('keydown', alTeclear, true);
                modal.remove();
                if (!yaBloqueado) document.body.classList.remove('maintenance-modal-open');
                if (elementoPrevio instanceof HTMLElement && document.body.contains(elementoPrevio)) {
                    elementoPrevio.focus();
                }
                if (op.conCampo) resolve(aceptado ? campo.value.trim() : null);
                else resolve(op.soloAceptar ? undefined : !!aceptado);
            };

            function alTeclear(evento) {
                if (evento.key === 'Escape') {
                    evento.preventDefault();
                    evento.stopPropagation();
                    cerrar(false);
                } else if (evento.key === 'Enter' && campo && document.activeElement === campo) {
                    evento.preventDefault();
                    cerrar(true);
                }
            }

            el('aceptar').addEventListener('click', () => cerrar(true));
            el('cancelar').addEventListener('click', () => cerrar(false));
            el('cerrar').addEventListener('click', () => cerrar(false));
            el('fondo').addEventListener('click', () => cerrar(false));
            document.addEventListener('keydown', alTeclear, true);

            document.body.appendChild(modal);
            document.body.classList.add('maintenance-modal-open');

            window.setTimeout(() => {
                // En acciones destructivas el foco queda en Cancelar, para que Enter no borre por descuido.
                const destino = campo || (peligro && !op.soloAceptar ? el('cancelar') : el('aceptar'));
                destino.focus();
            }, 0);
        });
    }

    window.cplConfirmar = function (opciones) {
        const op = opciones || {};
        if (!hayEstilos()) return Promise.resolve(window.confirm(op.mensaje || op.titulo || '¿Continuar?'));
        return abrirDialogo(op);
    };

    window.cplAvisar = function (opciones) {
        const op = Object.assign({ titulo: 'Aviso', icono: 'fa-circle-info', soloAceptar: true }, opciones || {});
        if (!hayEstilos()) {
            window.alert(op.mensaje || op.titulo);
            return Promise.resolve();
        }
        return abrirDialogo(op);
    };

    /**
     * Aviso flotante breve (abajo a la derecha) para confirmar un guardado cuya consecuencia no se ve en pantalla.
     * No ocupa espacio en la página: no la desplaza como lo hacía el aviso verde en línea.
     *   cplToast('Datos guardados correctamente.')
     */
    window.cplToast = function (mensaje, milisegundos) {
        if (!document.getElementById('cplToastEstilos')) {
            const estilos = document.createElement('style');
            estilos.id = 'cplToastEstilos';
            estilos.textContent = '.cpl-toast{position:fixed;right:24px;bottom:24px;z-index:10050;max-width:360px;padding:12px 16px;'
                + 'border-radius:10px;background:#166534;color:#fff;font-size:14px;box-shadow:0 8px 24px rgba(0,0,0,.25);'
                + 'opacity:0;transform:translateY(8px);transition:opacity .2s,transform .2s}'
                + '.cpl-toast.is-visible{opacity:1;transform:none}';
            document.head.appendChild(estilos);
        }

        document.querySelectorAll('.cpl-toast').forEach((t) => t.remove());

        const toast = document.createElement('div');
        toast.className = 'cpl-toast';
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');
        toast.textContent = mensaje;
        document.body.appendChild(toast);

        window.requestAnimationFrame(() => toast.classList.add('is-visible'));
        window.setTimeout(() => {
            toast.classList.remove('is-visible');
            window.setTimeout(() => toast.remove(), 250);
        }, milisegundos || 3200);
    };

    window.cplPedirTexto = function (opciones) {
        const op = Object.assign({ titulo: 'Ingresar dato', icono: 'fa-pen', variante: 'ok' }, opciones || {}, { conCampo: true });
        if (!hayEstilos()) {
            const valor = window.prompt(op.mensaje || op.etiqueta || op.titulo, op.valor || '');
            return Promise.resolve(valor === null ? null : valor.trim());
        }
        return abrirDialogo(op);
    };
})();
