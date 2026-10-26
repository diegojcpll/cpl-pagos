'use strict';

/*
|--------------------------------------------------------------------------
| Moras y multas -- colegiados con cuotas vencidas, nivel de mora
| (al día / inhabilitación / suspensión), configuración de umbrales y
| generación de la multa por atraso. Consume
| /api/pagos/colegiado/avanzado (config_mora, listar_mora,
| guardar_config_mora, generar_multa).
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

    function tarjeta(icono, valor, etiqueta, tono) {
        return `
            <article class="metric-card metric-card--${tono}">
                <div class="metric-card__icon"><i class="${icono}" aria-hidden="true"></i></div>
                <div class="metric-card__data"><span class="metric-card__value">${valor}</span><span class="metric-card__label">${etiqueta}</span></div>
            </article>`;
    }

    function renderizarMetricas() {
        const inhabilitacion = listado.filter((f) => f.nivel === 'INH').length;
        const suspension = listado.filter((f) => f.nivel === 'SUS').length;
        const conCuotas = listado.filter((f) => Number(f.cuotas_vencidas) > 0).length;
        const saldoVencido = listado.reduce((acc, f) => acc + Number(f.saldo_vencido || 0), 0);

        $('metricasMora').innerHTML =
            tarjeta('fa-solid fa-user-xmark', inhabilitacion, 'En nivel de inhabilitación', 'yellow') +
            tarjeta('fa-solid fa-user-slash', suspension, 'En nivel de suspensión', 'yellow') +
            tarjeta('fa-solid fa-hourglass-half', conCuotas, 'Con cuotas vencidas', 'gray') +
            tarjeta('fa-solid fa-sack-dollar', formatearMoneda(saldoVencido), 'Saldo vencido total', 'gray');
    }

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

        renderizarMetricas();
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
    | Configuración de umbrales
    |--------------------------------------------------------------------------
    */

    function rellenarFormularioConfig() {
        if (!config) return;
        $('cfgTolerancia').value = config.tolerancia_inhabilitacion;
        $('cfgLimite').value = config.limite_suspension;
        $('cfgMulta').value = config.monto_multa;
        // Con la UIT cargada en «Parámetros económicos» la multa es el 1.5 % de la UIT y no se edita aquí (Reglamento Art. 70).
        $('cfgMulta').readOnly = Boolean(config.multa_desde_uit);
        $('cfgMulta').title = config.multa_desde_uit ? 'Es el 1.5 % de la UIT: se cambia en Parámetros económicos' : '';
        limpiarErroresConfig();
    }

    function limpiarErroresConfig() {
        ['errorCfgTolerancia', 'errorCfgLimite', 'errorCfgMulta'].forEach((id) => { $(id).textContent = ''; });
        $('mensajeConfigMora').hidden = true;
        $('mensajeConfigMora').textContent = '';
    }

    function estadoGuardandoConfig(guardando) {
        $('btnGuardarConfigMora').disabled = guardando;
        $('btnCancelarConfigMora').disabled = guardando;
        $('textoBtnGuardarConfigMora').textContent = guardando ? 'Guardando...' : 'Aceptar';
        $('iconoBtnGuardarConfigMora').className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }

    function validarConfig() {
        limpiarErroresConfig();
        const tolerancia = Number($('cfgTolerancia').value);
        const limite = Number($('cfgLimite').value);
        const multa = Number($('cfgMulta').value);
        let valido = true;

        if (!Number.isInteger(tolerancia) || tolerancia < 1) {
            $('errorCfgTolerancia').textContent = 'Indica un número entero de cuotas, mínimo 1.';
            valido = false;
        }
        if (!Number.isInteger(limite) || limite < 2) {
            $('errorCfgLimite').textContent = 'Indica un número entero de cuotas, mínimo 2.';
            valido = false;
        } else if (valido && limite <= tolerancia) {
            $('errorCfgLimite').textContent = 'Debe ser mayor que las cuotas para inhabilitar.';
            valido = false;
        }
        if ($('cfgMulta').value === '' || !(multa >= 0)) {
            $('errorCfgMulta').textContent = 'Indica un monto válido (0 o más).';
            valido = false;
        }

        return valido;
    }

    async function guardarConfig(evento) {
        evento.preventDefault();
        if (!validarConfig()) return;

        estadoGuardandoConfig(true);
        try {
            const resultado = await api('guardar_config_mora', {
                tolerancia: $('cfgTolerancia').value,
                limite: $('cfgLimite').value,
                multa: $('cfgMulta').value,
            });
            config = resultado.data || config;
            rellenarFormularioConfig();
            await cplAvisar({
                titulo: 'Configuración guardada',
                mensaje: 'Los nuevos umbrales de mora ya están vigentes.',
                icono: 'fa-circle-check',
                variante: 'ok',
            });
            await cargar();
        } catch (error) {
            $('mensajeConfigMora').textContent = error.message;
            $('mensajeConfigMora').hidden = false;
        } finally {
            estadoGuardandoConfig(false);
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

        if (PUEDE_CONFIGURAR) {
            $('formConfigMora').addEventListener('submit', guardarConfig);
            $('btnCancelarConfigMora').addEventListener('click', rellenarFormularioConfig);
        }
    }

    async function iniciar() {
        configurarEventos();

        try {
            const resultado = await api('config_mora');
            config = resultado.data || null;
            if (PUEDE_CONFIGURAR) rellenarFormularioConfig();
        } catch (error) {
            console.error('Error al cargar la configuración de mora:', error);
        }

        await cargar();
    }

    iniciar();
})();
