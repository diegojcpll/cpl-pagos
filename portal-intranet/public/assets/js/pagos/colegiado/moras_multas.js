'use strict';

/*
|--------------------------------------------------------------------------
| Configuración de moras y multas (Pagos > Administrar) -- mantenimiento de
| la tabla config_mora (nuevo, editar, activar/desactivar y eliminar) y, debajo,
| los colegiados con cuotas vencidas y la generación de la multa por atraso.
| Consume /api/pagos/colegiado/avanzado (listar_ajustes_mora, crear_ajuste_mora,
| editar_ajuste_mora, estado_ajuste_mora, eliminar_ajuste_mora, config_mora,
| listar_mora, generar_multa).
|--------------------------------------------------------------------------
*/

(function () {
    const API_URL = `${window.basePath}/api/pagos/colegiado/avanzado`;
    const PUEDE_MULTA = window.puedeGenerarMulta === true;
    const PUEDE_CONFIGURAR = window.puedeConfigurarMora === true;

    const $ = (id) => document.getElementById(id);

    let listado = [];
    let filtrados = [];
    let config = null;
    let pagina = 1;
    let porPagina = 5;

    /*
    |--------------------------------------------------------------------------
    | Utilidades
    |--------------------------------------------------------------------------
    */

    async function api(accion, cuerpo) {
        const opciones = {
            method: cuerpo ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        };
        if (cuerpo) {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.body = JSON.stringify(cuerpo);
        }

        const respuesta = await fetch(`${API_URL}?action=${encodeURIComponent(accion)}`, opciones);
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

    // Importe sin el símbolo: la unidad (S/) va en el encabezado de la columna

    const importe = (valor) => (Number(valor) || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const formatearMoneda = (valor) => 'S/ ' + (Number(valor) || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function avisarError(titulo, error) {
        return cplAvisar({
            titulo,
            mensaje: error.message || 'Ocurrió un error.',
            icono: 'fa-triangle-exclamation',
            variante: 'peligro',
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Métricas, filtros, tabla y paginación
    |--------------------------------------------------------------------------
    */

    function filtrar() {
        const texto = normalizarTexto($('buscarMora').value);
        const nivel = $('filtroNivelMora').value;

        filtrados = listado
            .filter((f) => {
                if (nivel && f.nivel !== nivel) return false;
                return texto === '' || normalizarTexto(`${f.nombre} ${f.num_colegiatura}`).includes(texto);
            })
            // Más cuotas vencidas primero; a igualdad, mayor saldo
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

        $('totalMora').textContent = n === 1 ? 'Se encontró 1 colegiado.' : `Se encontraron ${n} colegiados.`;
        $('resumenMora').innerHTML = n === 0
            ? `Mostrando 0 de ${listado.length} registros`
            : `Mostrando <b>${inicio + 1}</b> a <b>${inicio + visibles.length}</b> de <b>${n}</b> registros`;

        const botones = paginasVisibles(paginas).map((p) => (p === '...'
            ? '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>'
            : `<button type="button" class="maintenance-pagination__button ${p === pagina ? 'is-active' : ''}" data-pagination-page="${p}" aria-label="Ir a la página ${p}" ${p === pagina ? 'aria-current="page"' : ''}>${p}</button>`)).join('');

        const html = `
            <button type="button" class="maintenance-pagination__button" data-pagination-page="${pagina - 1}" aria-label="Página anterior" ${pagina <= 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
            ${botones}
            <button type="button" class="maintenance-pagination__button" data-pagination-page="${pagina + 1}" aria-label="Página siguiente" ${pagina >= paginas ? 'disabled' : ''}><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>`;

        ['paginacionMoraSuperior', 'paginacionMoraInferior'].forEach((id) => {
            const contenedor = $(id);
            if (contenedor) {
                contenedor.innerHTML = html;
                contenedor.style.display = 'flex';
            }
        });
    }

    function badgeNivel(fila) {
        if (fila.nivel === 'SUS') return '<span class="status-badge status-badge--inactive">Suspensión</span>';
        if (fila.nivel === 'INH') return '<span class="status-badge status-badge--info">Inhabilitación</span>';
        return '<span class="status-badge status-badge--active">Al día</span>';
    }

    function botonMulta(fila) {
        if (!PUEDE_MULTA) return '';

        let titulo;
        if (fila.corresponde_multa) titulo = `Generar multa por mora (${formatearMoneda(config ? config.monto_multa : 0)})`;
        else if (fila.multa_pendiente) titulo = 'Ya tiene una multa por mora pendiente de pago';
        else titulo = 'No le corresponde multa: no está en mora';

        return `<button type="button" class="row-actions-button" data-accion="multa" data-per-id="${fila.per_id}" title="${escaparHtml(titulo)}" aria-label="${escaparHtml(titulo)}" ${fila.corresponde_multa ? '' : 'disabled'}><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i></button>`;
    }

    function renderizarTabla(filas) {
        const tbody = $('tablaMoraBody');

        if (filas.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron colegiados.</span></td></tr>';
            return;
        }

        tbody.innerHTML = filas.map((f) => `
            <tr>
                <td class="column-id">${escaparHtml(f.num_colegiatura)}</td>
                <td class="col-nombre category-name">${escaparHtml(f.nombre)}${f.multa_pendiente ? '<br><small>Multa por mora pendiente</small>' : ''}</td>
                <td class="col-center">${Number(f.cuotas_vencidas) || 0}</td>
                <td class="column-money">${importe(f.saldo_vencido)}</td>
                <td class="col-center">${badgeNivel(f)}</td>
                <td class="col-center">${escaparHtml(f.esthab_nombre || '—')}</td>
                <td class="column-actions"><div class="row-actions row-actions--inline">${botonMulta(f)}</div></td>
            </tr>`).join('');
    }

    /*
    |--------------------------------------------------------------------------
    | Carga de datos
    |--------------------------------------------------------------------------
    */

    async function cargar() {
        try {
            const resultado = await api('listar_mora');
            listado = Array.isArray(resultado.data) ? resultado.data : [];
        } catch (error) {
            $('tablaMoraBody').innerHTML = `<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
            $('totalMora').textContent = 'Error al consultar la información';
            return;
        }

        const paginaPrevia = pagina;
        filtrar();
        pagina = Math.min(paginaPrevia, totalPaginas());
        renderizarPagina();
    }

    /*
    |--------------------------------------------------------------------------
    | Generar multa
    |--------------------------------------------------------------------------
    */

    async function generarMulta(perId) {
        const fila = listado.find((f) => Number(f.per_id) === perId);
        if (!fila) return;

        const confirmado = await cplConfirmar({
            titulo: 'Generar multa por mora',
            mensaje: `Se registrará una multa de ${formatearMoneda(config ? config.monto_multa : 0)} a ${fila.nombre}.`,
            ayuda: `Tiene ${fila.cuotas_vencidas} cuotas vencidas (${fila.nivel_texto || 'mora'}). La multa aparecerá como deuda pendiente en Registrar pago.`,
            textoAceptar: 'Aceptar',
            icono: 'fa-gavel',
            variante: 'peligro',
        });
        if (!confirmado) return;

        try {
            await api('generar_multa', { per_id: perId });
        } catch (error) {
            await avisarError('No se pudo generar la multa', error);
            return;
        }

        await cplAvisar({
            titulo: 'Multa generada',
            mensaje: `Se generó la multa para ${fila.nombre}.`,
            icono: 'fa-circle-check',
            variante: 'ok',
        });
        await cargar();
    }

    /*
    |--------------------------------------------------------------------------
    | Mantenimiento de config_mora (ajustes)
    |--------------------------------------------------------------------------
    */

    let ajustes = [];

    // Valor legible: cuotas sin decimales, montos con 2
    const valorAjuste = (a) => (a.clave === 'monto_multa' || !Number.isInteger(Number(a.valor)) ? importe(a.valor) : String(Number(a.valor)));

    // Mismo estilo de acciones que los demás mantenimientos: editar, activar/desactivar y eliminar (en rojo)
    function accionesAjuste(a) {
        if (!PUEDE_CONFIGURAR) return '';
        const nombre = escaparHtml(a.nombre);
        const estado = a.activo ? 'Desactivar' : 'Activar';
        const eliminar = a.del_sistema
            ? `<button type="button" class="row-actions-button row-actions-button--danger" disabled title="Lo usa el sistema: no se puede eliminar (puedes desactivarlo)" aria-label="${nombre} no se puede eliminar"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`
            : `<button type="button" class="row-actions-button row-actions-button--danger" data-ajuste="eliminar" data-clave="${escaparHtml(a.clave)}" title="Eliminar" aria-label="Eliminar ${nombre}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`;

        return `
            <div class="row-actions row-actions--inline">
                <button type="button" class="row-actions-button" data-ajuste="editar" data-clave="${escaparHtml(a.clave)}" title="Editar" aria-label="Editar ${nombre}">
                    <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                </button>
                <button type="button" class="row-actions-button ${a.activo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-ajuste="estado" data-clave="${escaparHtml(a.clave)}" title="${estado}" aria-label="${estado} ${nombre}">
                    <i class="fa-solid ${a.activo ? 'fa-ban' : 'fa-check'}" aria-hidden="true"></i>
                </button>
                ${eliminar}
            </div>`;
    }

    function renderizarAjustes() {
        $('totalAjustes').textContent = ajustes.length === 1 ? 'Se encontró 1 ajuste.' : `Se encontraron ${ajustes.length} ajustes.`;
        $('tablaAjustesBody').innerHTML = ajustes.length === 0
            ? '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No hay ajustes registrados.</span></td></tr>'
            : ajustes.map((a) => `
                <tr>
                    <td class="col-nombre category-name">${escaparHtml(a.nombre)}${a.del_sistema ? '<br><small>Lo usa el sistema</small>' : ''}</td>
                    <td><code>${escaparHtml(a.clave)}</code></td>
                    <td class="col-center">${valorAjuste(a)}${!a.activo && a.por_defecto !== null ? `<br><small>Se usa: ${valorAjuste({clave: a.clave, valor: a.por_defecto})}</small>` : ''}</td>
                    <td>${escaparHtml(a.descripcion || '-')}${a.nota ? `<br><small>${escaparHtml(a.nota)}</small>` : ''}</td>
                    <td class="col-center"><span class="status-badge ${a.activo ? 'status-badge--active' : 'status-badge--inactive'}">${a.activo ? 'Activo' : 'Inactivo'}</span></td>
                    <td class="column-actions">${accionesAjuste(a)}</td>
                </tr>`).join('');
    }

    async function cargarAjustes() {
        try {
            ajustes = (await api('listar_ajustes_mora')).data || [];
            renderizarAjustes();
        } catch (error) {
            $('tablaAjustesBody').innerHTML = `<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
            $('totalAjustes').textContent = 'Error al consultar los ajustes';
        }
    }

    // Tras cambiar un ajuste se recargan la configuración vigente (monto de multa) y la lista de morosos (niveles)
    async function refrescarTodo() {
        await cargarAjustes();
        try {
            config = (await api('config_mora')).data || config;
        } catch (e) { /* se mantiene la anterior */ }
        await cargar();
    }

    function abrirModalAjuste(ajuste = null) {
        $('formAjuste').reset();
        ['errorAjusteClave', 'errorAjusteValor', 'errorAjusteDescripcion'].forEach((id) => { $(id).textContent = ''; });
        $('mensajeAjuste').hidden = true;
        $('ajusteModo').value = ajuste ? 'editar' : 'crear';
        $('tituloModalAjuste').textContent = ajuste ? `Editar: ${ajuste.nombre}` : 'Nuevo ajuste';
        $('subtituloModalAjuste').textContent = ajuste ? 'Cambia el valor o la descripción del ajuste.' : 'Completa los datos del ajuste.';
        $('ajusteClave').readOnly = Boolean(ajuste);
        $('ayudaAjusteClave').hidden = Boolean(ajuste);
        $('ajusteValor').step = ajuste && ajuste.del_sistema && ajuste.clave !== 'monto_multa' ? '1' : '0.01';
        $('ayudaAjusteValor').textContent = ajuste && ajuste.del_sistema && ajuste.clave !== 'monto_multa' ? 'Número entero de cuotas vencidas.' : (ajuste && ajuste.nota ? ajuste.nota : '');

        if (ajuste) {
            $('ajusteClave').value = ajuste.clave;
            $('ajusteValor').value = Number(ajuste.valor);
            $('ajusteDescripcion').value = ajuste.descripcion || '';
        }

        $('modalAjuste').hidden = false;
        document.body.classList.add('maintenance-modal-open');
        window.setTimeout(() => $(ajuste ? 'ajusteValor' : 'ajusteClave').focus(), 0);
    }

    function cerrarModalAjuste() {
        if ($('modalAjuste').hidden) return;
        $('modalAjuste').hidden = true;
        document.body.classList.remove('maintenance-modal-open');
    }

    async function guardarAjuste(evento) {
        evento.preventDefault();
        const datos = {
            clave: $('ajusteClave').value.trim().toLowerCase(),
            valor: $('ajusteValor').value.trim(),
            descripcion: $('ajusteDescripcion').value.trim(),
        };

        ['errorAjusteClave', 'errorAjusteValor'].forEach((id) => { $(id).textContent = ''; });
        let valido = true;
        if (!/^[a-z][a-z0-9_]{2,39}$/.test(datos.clave)) {
            $('errorAjusteClave').textContent = 'De 3 a 40 caracteres: minúsculas, números y guion bajo, empezando con una letra.';
            valido = false;
        }
        if (datos.valor === '' || !(Number(datos.valor) >= 0)) {
            $('errorAjusteValor').textContent = 'Indica un valor numérico de 0 o más.';
            valido = false;
        }
        if (!valido) return;

        const boton = $('btnGuardarAjuste');
        boton.disabled = true;
        try {
            const resultado = await api($('ajusteModo').value === 'editar' ? 'editar_ajuste_mora' : 'crear_ajuste_mora', datos);
            cerrarModalAjuste();
            if (typeof window.cplToast === 'function') window.cplToast(resultado.msg);
            await refrescarTodo();
        } catch (error) {
            $('mensajeAjuste').textContent = error.message;
            $('mensajeAjuste').hidden = false;
        } finally {
            boton.disabled = false;
        }
    }

    async function cambiarEstadoAjuste(ajuste) {
        const desactivar = ajuste.activo;
        const confirmado = await cplConfirmar({
            titulo: desactivar ? 'Desactivar ajuste' : 'Activar ajuste',
            mensaje: desactivar
                ? `«${ajuste.nombre}» dejará de usarse${ajuste.por_defecto !== null ? `: el sistema aplicará el valor del Reglamento (${valorAjuste({clave: ajuste.clave, valor: ajuste.por_defecto})})` : ''}.`
                : `«${ajuste.nombre}» volverá a usarse con el valor ${valorAjuste(ajuste)}.`,
            textoAceptar: desactivar ? 'Desactivar' : 'Activar',
            icono: desactivar ? 'fa-ban' : 'fa-check',
            variante: desactivar ? 'peligro' : undefined,
        });
        if (!confirmado) return;

        try {
            const resultado = await api('estado_ajuste_mora', {clave: ajuste.clave});
            if (typeof window.cplToast === 'function') window.cplToast(resultado.msg);
            await refrescarTodo();
        } catch (error) {
            await avisarError('No se pudo cambiar el estado', error);
        }
    }

    async function eliminarAjuste(ajuste) {
        const confirmado = await cplConfirmar({
            titulo: 'Eliminar ajuste',
            mensaje: `Se eliminará el ajuste «${ajuste.nombre}». Esta acción no se puede deshacer.`,
            textoAceptar: 'Eliminar',
            icono: 'fa-trash-can',
            variante: 'peligro',
        });
        if (!confirmado) return;

        try {
            const resultado = await api('eliminar_ajuste_mora', {clave: ajuste.clave});
            if (typeof window.cplToast === 'function') window.cplToast(resultado.msg);
            await refrescarTodo();
        } catch (error) {
            await avisarError('No se pudo eliminar', error);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Eventos e inicio
    |--------------------------------------------------------------------------
    */

    function configurarEventos() {
        $('buscarMora').addEventListener('input', filtrar);
        $('filtroNivelMora').addEventListener('change', filtrar);

        $('btnLimpiarFiltrosMora').addEventListener('click', () => {
            $('buscarMora').value = '';
            $('filtroNivelMora').value = '';
            if (window.CustomSelect) window.CustomSelect.refrescar();
            filtrar();
        });

        $('registrosPorPaginaMora').addEventListener('change', (e) => {
            porPagina = e.target.value === 'todos' ? 'todos' : Number(e.target.value);
            pagina = 1;
            renderizarPagina();
        });

        document.addEventListener('click', (e) => {
            const boton = e.target.closest('[data-pagination-page]');
            if (!boton || boton.disabled) return;
            const destino = Number(boton.dataset.paginationPage);
            if (destino < 1 || destino > totalPaginas() || destino === pagina) return;
            pagina = destino;
            renderizarPagina();
        });

        $('tablaMoraBody').addEventListener('click', (e) => {
            const boton = e.target.closest('[data-accion="multa"]');
            if (boton && !boton.disabled) generarMulta(Number(boton.dataset.perId));
        });

        $('tablaAjustesBody').addEventListener('click', (e) => {
            const boton = e.target.closest('[data-ajuste]');
            if (!boton || boton.disabled) return;
            const ajuste = ajustes.find((a) => a.clave === boton.dataset.clave);
            if (!ajuste) return;
            if (boton.dataset.ajuste === 'editar') abrirModalAjuste(ajuste);
            if (boton.dataset.ajuste === 'estado') cambiarEstadoAjuste(ajuste);
            if (boton.dataset.ajuste === 'eliminar') eliminarAjuste(ajuste);
        });

        $('btnNuevoAjuste')?.addEventListener('click', () => abrirModalAjuste(null));
        $('formAjuste').addEventListener('submit', guardarAjuste);
        document.querySelectorAll('[data-close-modal="ajuste"]').forEach((el) => el.addEventListener('click', cerrarModalAjuste));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') cerrarModalAjuste();
        });
    }

    async function iniciar() {
        configurarEventos();

        try {
            const resultado = await api('config_mora');
            config = resultado.data || null;
        } catch (error) {
            console.error('Error al cargar la configuración de mora:', error);
        }

        await cargarAjustes();
        await cargar();
    }

    iniciar();
})();
