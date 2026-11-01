'use strict';

/*
|--------------------------------------------------------------------------
| Recalcular habilitación -- padrón con el estado actual vs. el que
| corresponde por cuotas vencidas, y acciones para regularizar a cada
| colegiado: ver deudas vencidas, recalcular, registrar pago, generar
| multa, historial y constancia. Consume /api/pagos/colegiado/avanzado
| (listar_mora, config_mora, deudas_vencidas, historial_habilitacion,
| recalcular_habilitacion, recalcular_todos, generar_multa) y
| /recalcular_habilitacion/exportar para el Excel.
|--------------------------------------------------------------------------
*/

(function () {
    const API_URL = `${window.basePath}/api/pagos/colegiado/avanzado`;
    const PUEDE = {
        recalcular: window.puedeRecalcularHabilitacion === true,
        multa: window.puedeGenerarMulta === true,
        pago: window.puedeRegistrarPago === true,
    };
    const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'set', 'oct', 'nov', 'dic'];
    // Licencia (3) y Expulsado (5): decisiones administrativas, la mora no las cambia
    const ADMINISTRATIVOS = [3, 5];

    const $ = (id) => document.getElementById(id);

    let listado = [];
    let filtrados = [];
    let pagina = 1;
    let porPagina = 5;
    let config = null;
    let temporizadorAviso = null;

    /*
    |--------------------------------------------------------------------------
    | Utilidades
    |--------------------------------------------------------------------------
    */

    async function api(accion, cuerpo, parametros) {
        const query = new URLSearchParams({ action: accion, ...(parametros || {}) });
        const opciones = { method: cuerpo ? 'POST' : 'GET', credentials: 'same-origin', headers: { Accept: 'application/json' } };
        if (cuerpo) {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.body = JSON.stringify(cuerpo);
        }

        const respuesta = await fetch(`${API_URL}?${query}`, opciones);
        let resultado;
        try {
            resultado = await respuesta.json();
        } catch (e) {
            throw new Error('El servidor devolvió una respuesta no válida.');
        }
        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'Ocurrió un error.');
        return resultado;
    }

    function normalizarTexto(valor) {
        return String(valor ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
    }

    const fmtNum = (n) => (Number(n) || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const fmt = (n) => 'S/ ' + fmtNum(n);

    function fechaCorta(iso) {
        if (!iso) return '—';
        const [a, m, d] = String(iso).slice(0, 10).split('-').map(Number);
        if (!a || !m || !d) return '—';
        return `${String(d).padStart(2, '0')} ${MESES[m - 1]} ${a}`;
    }

    function fechaHora(valor) {
        if (!valor) return '—';
        return `${fechaCorta(valor)} · ${String(valor).slice(11, 16)}`;
    }

    function badgeEstado(nombre, esthabId) {
        const clase = { 1: 'status-badge--active', 2: 'status-badge--info', 4: 'status-badge--inactive' }[esthabId] || 'status-badge--neutral';
        return `<span class="status-badge ${clase}">${escaparHtml(nombre || '—')}</span>`;
    }

    function mostrarAviso(mensaje, tipo) {
        const aviso = $('avisoHabilitacion');
        aviso.className = `habilitacion-aviso habilitacion-aviso--${tipo || 'success'}`;
        aviso.innerHTML = `<i class="fa-solid ${tipo === 'error' ? 'fa-circle-xmark' : 'fa-circle-check'}" aria-hidden="true"></i><span>${escaparHtml(mensaje)}</span>`;
        aviso.hidden = false;
        window.clearTimeout(temporizadorAviso);
        temporizadorAviso = window.setTimeout(() => { aviso.hidden = true; }, 7000);
    }

    function avisarError(titulo, error) {
        return cplAvisar({
            titulo,
            mensaje: error.message || 'Ocurrió un error.',
            icono: 'fa-triangle-exclamation',
            variante: 'peligro',
        });
    }

    const urlRegistrarPago = (perId) => `${window.basePath}/registrar_pago?per_id=${encodeURIComponent(perId)}`;
    const urlConstancia = (colId) => `${window.basePath}/generar_constancias?col_id=${encodeURIComponent(colId)}`;

    /*
    |--------------------------------------------------------------------------
    | Métricas, filtros, tabla y paginación
    |--------------------------------------------------------------------------
    */

    function tarjeta(icono, valor, etiqueta, tono) {
        return `
            <article class="metric-card metric-card--${tono}">
                <div class="metric-card__icon"><i class="${icono}" aria-hidden="true"></i></div>
                <div class="metric-card__data"><span class="metric-card__value">${valor}</span><span class="metric-card__label">${etiqueta}</span></div>
            </article>`;
    }

    function renderizarMetricas() {
        const contar = (id) => listado.filter((f) => f.esthab_id === id).length;
        const desactualizados = listado.filter((f) => f.desactualizado).length;

        $('metricasHabilitacion').innerHTML =
            tarjeta('fa-solid fa-user-check', contar(1), 'Habilitados', 'green') +
            tarjeta('fa-solid fa-user-xmark', contar(2), 'Inhabilitados', 'yellow') +
            tarjeta('fa-solid fa-user-slash', contar(4), 'Suspendidos', 'gray') +
            tarjeta('fa-solid fa-triangle-exclamation', desactualizados, 'Con estado desactualizado', desactualizados > 0 ? 'yellow' : 'green');
    }

    // Rangos del filtro «Cuotas vencidas» (los mismos umbrales de la regla de mora: 3 inhabilita, más de 6 suspende)
    function cuotasEnRango(cuotas, rango) {
        switch (rango) {
            case '0': return cuotas === 0;
            case '1-2': return cuotas >= 1 && cuotas <= 2;
            case '3-6': return cuotas >= 3 && cuotas <= 6;
            case '7+': return cuotas >= 7;
            default: return true;
        }
    }

    function filtrar() {
        const texto = normalizarTexto($('buscarHabilitacion').value);
        const estado = $('filtroEstadoHabilitacion').value;
        const soloDesactualizados = $('soloDiscrepancias').checked;
        const rangoCuotas = $('filtroCuotasHabilitacion').value;

        filtrados = listado
            .filter((f) => {
                if (soloDesactualizados && !f.desactualizado) return false;
                if (estado !== '' && String(f.esthab_id) !== estado) return false;
                if (!cuotasEnRango(Number(f.cuotas_vencidas) || 0, rangoCuotas)) return false;
                return texto === '' || normalizarTexto(`${f.nombre} ${f.num_colegiatura}`).includes(texto);
            })
            // Más cuotas vencidas primero
            .sort((a, b) => (Number(b.cuotas_vencidas) - Number(a.cuotas_vencidas)) || (Number(b.saldo_vencido) - Number(a.saldo_vencido)));

        pagina = 1;
        renderizarPagina();
    }

    function totalPaginas() {
        return porPagina === 'todos' ? 1 : Math.max(1, Math.ceil(filtrados.length / porPagina));
    }

    function paginasVisibles(total) {
        if (total <= 5) return Array.from({ length: total }, (_, i) => i + 1);
        if (pagina <= 3) return [1, 2, 3, '...', total];
        if (pagina >= total - 2) return [1, '...', total - 2, total - 1, total];
        return [1, '...', pagina, '...', total];
    }

    function renderizarPagina() {
        const paginas = totalPaginas();
        if (pagina > paginas) pagina = paginas;

        const inicio = porPagina === 'todos' ? 0 : (pagina - 1) * porPagina;
        const visibles = porPagina === 'todos' ? filtrados : filtrados.slice(inicio, inicio + porPagina);
        const n = filtrados.length;

        renderizarTabla(visibles);

        $('totalHabilitacion').textContent = n === 1 ? 'Se encontró 1 colegiado.' : `Se encontraron ${n} colegiados.`;
        $('resumenHabilitacion').innerHTML = n === 0
            ? `Mostrando 0 de ${listado.length} registros`
            : `Mostrando <b>${inicio + 1}</b> a <b>${inicio + visibles.length}</b> de <b>${n}</b> registros`;

        const botones = paginasVisibles(paginas).map((p) => (p === '...'
            ? '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>'
            : `<button type="button" class="maintenance-pagination__button ${p === pagina ? 'is-active' : ''}" data-pagination-page="${p}" aria-label="Ir a la página ${p}" ${p === pagina ? 'aria-current="page"' : ''}>${p}</button>`)).join('');

        const html = `
            <button type="button" class="maintenance-pagination__button" data-pagination-page="${pagina - 1}" aria-label="Página anterior" title="Página anterior" ${pagina <= 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
            ${botones}
            <button type="button" class="maintenance-pagination__button" data-pagination-page="${pagina + 1}" aria-label="Página siguiente" title="Página siguiente" ${pagina >= paginas ? 'disabled' : ''}><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>`;

        document.querySelectorAll('[data-paginacion]').forEach((c) => {
            c.innerHTML = html;
            c.style.display = 'flex';
        });
    }

    function boton(accion, f, icono, titulo, deshabilitado) {
        return `<button type="button" class="row-actions-button" data-action="${accion}" data-col-id="${f.col_id}" title="${escaparHtml(titulo)}" aria-label="${escaparHtml(titulo)}" ${deshabilitado ? 'disabled' : ''}><i class="${icono}" aria-hidden="true"></i></button>`;
    }

    function enlace(url, icono, titulo, deshabilitado) {
        if (deshabilitado) {
            return `<button type="button" class="row-actions-button" title="${escaparHtml(titulo)}" aria-label="${escaparHtml(titulo)}" disabled><i class="${icono}" aria-hidden="true"></i></button>`;
        }
        return `<a class="row-actions-button" href="${url}" title="${escaparHtml(titulo)}" aria-label="${escaparHtml(titulo)}"><i class="${icono}" aria-hidden="true"></i></a>`;
    }

    function acciones(f) {
        let html = boton('deudas', f, 'fa-regular fa-eye', f.cuotas_vencidas ? `Ver ${f.cuotas_vencidas} deudas vencidas` : 'No tiene deudas vencidas', !f.cuotas_vencidas);

        if (PUEDE.recalcular) {
            html += boton('recalcular', f, 'fa-solid fa-rotate', f.desactualizado ? `Aplicar estado correcto: ${f.estado_correcto}` : 'Su estado ya está al día', !f.desactualizado);
        }
        if (PUEDE.pago) {
            html += enlace(urlRegistrarPago(f.per_id), 'fa-solid fa-cash-register', 'Registrar pago', false);
        }
        if (PUEDE.multa) {
            const titulo = f.corresponde_multa ? `Generar multa por mora (${fmt(config ? config.monto_multa : 0)})`
                : f.multa_pendiente ? 'Ya tiene una multa por mora pendiente de pago'
                    : 'No le corresponde multa: no está en mora';
            html += boton('multa', f, 'fa-solid fa-gavel', titulo, !f.corresponde_multa);
        }
        html += boton('historial', f, 'fa-solid fa-clock-rotate-left', 'Historial de habilitación', false);
        html += enlace(urlConstancia(f.col_id), 'fa-solid fa-file-signature',
            f.esthab_id === 1 ? 'Generar constancia de habilidad' : 'Solo para colegiados habilitados', f.esthab_id !== 1);

        return `<div class="row-actions row-actions--inline">${html}</div>`;
    }

    function renderizarTabla(filas) {
        const tbody = $('tablaHabilitacionBody');

        if (!filas.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron colegiados.</span></td></tr>';
            return;
        }

        tbody.innerHTML = filas.map((f) => {
            // Sin la columna «Estado correcto»: si el estado guardado no coincide con las cuotas, un aviso junto al estado actual
            const aviso = f.desactualizado && !f.sancionado && !ADMINISTRATIVOS.includes(f.esthab_id)
                ? ` <i class="fa-solid fa-triangle-exclamation habilitacion-alerta-icono" title="Por sus cuotas le corresponde: ${escaparHtml(f.estado_correcto)}" aria-label="Por sus cuotas le corresponde: ${escaparHtml(f.estado_correcto)}"></i>`
                : '';

            return `
                <tr class="${f.desactualizado ? 'is-desactualizado' : ''}">
                    <td class="column-id">${escaparHtml(f.num_colegiatura)}</td>
                    <td class="category-name">${escaparHtml(f.nombre)}${f.multa_pendiente ? '<br><small class="habilitacion-hint">Multa por mora pendiente</small>' : ''}</td>
                    <td class="col-center">${f.cuotas_vencidas ? `${f.cuotas_vencidas}<br><small class="habilitacion-hint">${fmt(f.saldo_vencido)}</small>` : '0'}</td>
                    <td class="col-center">${badgeEstado(f.esthab_nombre, f.esthab_id)}${aviso}</td>
                    <td class="column-actions">${acciones(f)}</td>
                </tr>`;
        }).join('');
    }

    async function cargar() {
        try {
            const [mora, cfg] = await Promise.all([api('listar_mora'), config ? Promise.resolve({ data: config }) : api('config_mora')]);
            config = cfg.data;
            listado = (mora.data || []).map((f) => ({ ...f, esthab_id: Number(f.esthab_id), estado_correcto_id: Number(f.estado_correcto_id) }));
        } catch (error) {
            $('tablaHabilitacionBody').innerHTML = `<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
            $('totalHabilitacion').textContent = 'Error al consultar la información';
            return;
        }

        renderizarMetricas();
        const paginaPrevia = pagina;
        filtrar();
        pagina = Math.min(paginaPrevia, totalPaginas());
        renderizarPagina();
    }

    /*
    |--------------------------------------------------------------------------
    | Vista de detalle (pantalla completa, sin modal)
    |--------------------------------------------------------------------------
    */

    function abrirDetalle(titulo, descripcion, perIdPago) {
        $('tituloDetalleHabilitacion').textContent = titulo;
        $('subtituloDetalleHabilitacion').textContent = descripcion;
        $('cuerpoDetalleHabilitacion').innerHTML = '<div class="habilitacion-cargando"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Cargando...</div>';
        $('pieDetalleHabilitacion').innerHTML = '';

        const btnPago = $('btnPagoDesdeDetalle');
        if (btnPago) {
            btnPago.hidden = !(PUEDE.pago && perIdPago);
            if (perIdPago) btnPago.href = urlRegistrarPago(perIdPago);
        }

        $('vistaPadronHabilitacion').hidden = true;
        $('vistaDetalleHabilitacion').hidden = false;
        window.scrollTo({ top: 0 });
    }

    function volverAlPadron() {
        $('vistaDetalleHabilitacion').hidden = true;
        $('vistaPadronHabilitacion').hidden = false;
    }

    // alinear: '' (izquierda) | 'col-center' | 'column-money'
    function tablaDetalle(cabeceras, alinear, filas, vacio) {
        const encabezado = cabeceras.map((c, i) => `<th scope="col" class="${alinear[i] || ''}">${c}</th>`).join('');
        const cuerpo = filas.length
            ? filas.map((fila) => `<tr>${fila.map((v, i) => `<td class="${alinear[i] || ''}">${v}</td>`).join('')}</tr>`).join('')
            : `<tr><td colspan="${cabeceras.length}" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>${escaparHtml(vacio)}</span></td></tr>`;

        return `<table class="maintenance-data-table habilitacion-tabla"><thead><tr>${encabezado}</tr></thead><tbody>${cuerpo}</tbody></table>`;
    }

    function textoEstado(f) {
        return `${f.esthab_nombre || 'Sin estado'}${f.desactualizado ? ` (le corresponde: ${f.estado_correcto})` : ''}`;
    }

    async function verDeudas(f) {
        abrirDetalle(`Deudas vencidas · ${f.nombre}`, `Nº ${f.num_colegiatura} · ${textoEstado(f)}`, f.per_id);

        try {
            const { data } = await api('deudas_vencidas', null, { per_id: f.per_id });
            const deudas = Array.isArray(data) ? data : [];
            const total = deudas.reduce((suma, d) => suma + Number(d.saldo || 0), 0);

            $('cuerpoDetalleHabilitacion').innerHTML = tablaDetalle(
                ['Concepto', 'Venció', 'Atraso', 'Monto', 'Saldo'],
                ['category-name', 'col-center', 'col-center', 'column-money', 'column-money'],
                deudas.map((d) => [
                    `${escaparHtml(d.concepto || d.codigo || 'Deuda')}${d.descripcion ? `<br><small class="habilitacion-hint">${escaparHtml(d.descripcion)}</small>` : ''}`,
                    fechaCorta(d.vencimiento),
                    `<span class="habilitacion-atraso ${d.dias_atraso > 90 ? 'is-grave' : ''}">${d.dias_atraso} días</span>`,
                    fmt(d.monto),
                    fmt(d.saldo),
                ]),
                'No tiene deudas vencidas.'
            );
            $('pieDetalleHabilitacion').innerHTML = deudas.length
                ? `<div class="habilitacion-total">Total vencido <strong>${fmt(total)}</strong></div>`
                : '';
        } catch (error) {
            $('cuerpoDetalleHabilitacion').innerHTML = `<div class="maintenance-form-message">${escaparHtml(error.message)}</div>`;
        }
    }

    async function verHistorial(f) {
        abrirDetalle(`Historial de habilitación · ${f.nombre}`, 'Cambios de estado: por pagos, sanciones, renuncias y traslados (según la bitácora).', null);

        try {
            const { data } = await api('historial_habilitacion', null, { col_id: f.col_id });
            const historial = Array.isArray(data) ? data : [];

            $('cuerpoDetalleHabilitacion').innerHTML = tablaDetalle(
                ['Fecha', 'Cambio', 'Origen', 'Cuotas vencidas', 'Usuario'],
                ['col-center', '', '', 'col-center', ''],
                historial.map((h) => [
                    fechaHora(h.fecha),
                    h.antes
                        ? `${escaparHtml(h.antes)} <i class="fa-solid fa-arrow-right habilitacion-hint" aria-hidden="true"></i> ${escaparHtml(h.despues)}`
                        : `Pasó a ${escaparHtml(h.despues)}`,
                    escaparHtml(h.origen || '—'),
                    h.cuotas_vencidas ?? '—',
                    escaparHtml(h.usuario || 'Sistema'),
                ]),
                'Todavía no tiene cambios de habilitación registrados.'
            );
            $('pieDetalleHabilitacion').innerHTML = `<p class="habilitacion-hint habilitacion-nota">Estado actual: ${escaparHtml(f.esthab_nombre || '—')}.</p>`;
        } catch (error) {
            $('cuerpoDetalleHabilitacion').innerHTML = `<div class="maintenance-form-message">${escaparHtml(error.message)}</div>`;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Acciones con confirmación (cuadros del sistema)
    |--------------------------------------------------------------------------
    */

    async function ejecutar(opciones, accion) {
        const confirmado = await cplConfirmar(opciones);
        if (!confirmado) return;

        try {
            const mensaje = await accion();
            mostrarAviso(mensaje);
            await cargar();
        } catch (error) {
            await avisarError('No se pudo completar la operación', error);
        }
    }

    function recalcularUno(f) {
        return ejecutar({
            titulo: 'Aplicar estado correcto',
            mensaje: `${f.nombre} pasará de ${f.esthab_nombre} a ${f.estado_correcto}.`,
            ayuda: `Tiene ${f.cuotas_vencidas} deudas vencidas. El cambio queda registrado en la bitácora.`,
            textoAceptar: 'Aceptar',
            icono: 'fa-rotate',
        }, async () => {
            await api('recalcular_habilitacion', { col_id: f.col_id });
            return `${f.nombre} ahora figura como ${f.estado_correcto}.`;
        });
    }

    function recalcularTodos() {
        const n = listado.filter((f) => f.desactualizado).length;

        return ejecutar({
            titulo: 'Recalcular todos',
            mensaje: n
                ? `Se actualizará el estado de ${n} ${n === 1 ? 'colegiado' : 'colegiados'} con estado desactualizado.`
                : 'Todos los estados están al día; no se espera ningún cambio.',
            ayuda: 'Licencia y Expulsado no se modifican. Cada cambio queda registrado en la bitácora.',
            textoAceptar: 'Aceptar',
            icono: 'fa-rotate',
        }, async () => {
            const { data } = await api('recalcular_todos', {});
            return `Evaluados: ${data.evaluados}. Actualizados: ${data.actualizados}.`;
        });
    }

    function generarMulta(f) {
        return ejecutar({
            titulo: 'Generar multa por mora',
            mensaje: `Se registrará una multa de ${fmt(config ? config.monto_multa : 0)} a ${f.nombre}.`,
            ayuda: `Tiene ${f.cuotas_vencidas} deudas vencidas (${f.nivel_texto}). La multa aparecerá en Registrar pago.`,
            textoAceptar: 'Aceptar',
            icono: 'fa-gavel',
            variante: 'peligro',
        }, async () => {
            await api('generar_multa', { per_id: f.per_id });
            return `Multa generada para ${f.nombre}.`;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Eventos
    |--------------------------------------------------------------------------
    */

    function exportar() {
        const q = new URLSearchParams();
        const texto = $('buscarHabilitacion').value.trim();
        if (texto) q.set('q', texto);
        if ($('filtroEstadoHabilitacion').value) q.set('estado', $('filtroEstadoHabilitacion').value);
        if ($('soloDiscrepancias').checked) q.set('discrepancias', '1');

        const cadena = q.toString();
        window.location.href = `${window.basePath}/recalcular_habilitacion/exportar${cadena ? '?' + cadena : ''}`;
    }

    function configurarEventos() {
        $('buscarHabilitacion').addEventListener('input', filtrar);
        $('filtroEstadoHabilitacion').addEventListener('change', filtrar);
        $('filtroCuotasHabilitacion').addEventListener('change', filtrar);
        $('soloDiscrepancias').addEventListener('change', filtrar);

        $('porPaginaHabilitacion').addEventListener('change', (e) => {
            porPagina = e.target.value === 'todos' ? 'todos' : Number(e.target.value);
            pagina = 1;
            renderizarPagina();
        });

        document.querySelectorAll('[data-paginacion]').forEach((c) => {
            c.addEventListener('click', (e) => {
                const b = e.target.closest('[data-pagination-page]');
                if (!b || b.disabled) return;
                const destino = Number(b.dataset.paginationPage);
                if (destino < 1 || destino > totalPaginas() || destino === pagina) return;
                pagina = destino;
                renderizarPagina();
            });
        });

        $('tablaHabilitacionBody').addEventListener('click', (e) => {
            const b = e.target.closest('button[data-action]');
            if (!b || b.disabled) return;

            const f = listado.find((x) => x.col_id === Number(b.dataset.colId));
            if (!f) return;

            switch (b.dataset.action) {
                case 'deudas': verDeudas(f); break;
                case 'recalcular': recalcularUno(f); break;
                case 'multa': generarMulta(f); break;
                case 'historial': verHistorial(f); break;
            }
        });

        $('btnExportarHabilitacion').addEventListener('click', exportar);
        $('btnVolverPadron').addEventListener('click', volverAlPadron);

        const btnTodos = $('btnRecalcularTodos');
        if (btnTodos) btnTodos.addEventListener('click', recalcularTodos);
    }

    configurarEventos();
    cargar();
})();
