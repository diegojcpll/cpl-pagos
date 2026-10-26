'use strict';

/*
|--------------------------------------------------------------------------
| Cierre de caja -- historial de cierres diarios y registro de uno nuevo
| (lo recaudado por el sistema vs. lo declarado por el cajero, por forma
| de pago). Consume /api/pagos/colegiado/avanzado (listar_cierres,
| totales_fecha, registrar_cierre) y /api/pagos/colegiado/colegiados
| (catalogos) para la lista de cajeros.
|--------------------------------------------------------------------------
*/

(function () {
    const API_AVANZADO = `${window.basePath}/api/pagos/colegiado/avanzado`;
    const API_COLEGIADOS = `${window.basePath}/api/pagos/colegiado/colegiados`;
    const PUEDE_REGISTRAR = window.puedeRegistrarCierre === true;

    const $ = (id) => document.getElementById(id);

    let cierres = [];
    let pagina = 1;
    let porPagina = 5;
    let trabajadoresCargados = false;
    let peticionTotales = 0;

    /*
    |--------------------------------------------------------------------------
    | Utilidades
    |--------------------------------------------------------------------------
    */

    async function api(url, accion, cuerpo, parametros) {
        const query = new URLSearchParams({ action: accion, ...(parametros || {}) });
        const opciones = {
            method: cuerpo ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        };
        if (cuerpo) {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.body = JSON.stringify(cuerpo);
        }

        const respuesta = await fetch(`${url}?${query}`, opciones);
        let resultado;
        try {
            resultado = await respuesta.json();
        } catch (e) {
            throw new Error('El servidor devolvió una respuesta no válida.');
        }
        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'Ocurrió un error.');
        return resultado;
    }

    // Importe sin el símbolo: la unidad (S/) va en el encabezado de la columna

    const importe = (valor) => (Number(valor) || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const formatearMoneda = (valor) => 'S/ ' + (Number(valor) || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // Fecha local de hoy (toISOString devolvería la de UTC y en la noche saldría mañana)
    function hoyLocal() {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    // yyyy-mm-dd -> dd/mm/yyyy (formato en que el servidor devuelve las fechas de los cierres)
    function aFormatoLista(iso) {
        const [a, m, d] = String(iso).split('-');
        return a && m && d ? `${d}/${m}/${a}` : '';
    }

    /*
    |--------------------------------------------------------------------------
    | Vista 1: cierres registrados
    |--------------------------------------------------------------------------
    */

    function totalPaginas() {
        return Math.max(1, Math.ceil(cierres.length / porPagina));
    }

    function paginasVisibles(total) {
        if (total <= 5) return Array.from({ length: total }, (_, i) => i + 1);
        if (pagina <= 3) return [1, 2, 3, '...', total];
        if (pagina >= total - 2) return [1, '...', total - 2, total - 1, total];
        return [1, '...', pagina, '...', total];
    }

    function renderizarCierres() {
        const paginas = totalPaginas();
        if (pagina > paginas) pagina = paginas;

        const inicio = (pagina - 1) * porPagina;
        const visibles = cierres.slice(inicio, inicio + porPagina);
        const n = cierres.length;
        const tbody = $('tablaCierresBody');

        $('totalCierres').textContent = n === 1 ? 'Se encontró 1 cierre registrado.' : `Se encontraron ${n} cierres registrados.`;
        $('resumenCierres').innerHTML = n === 0
            ? 'Mostrando 0 registros'
            : `Mostrando <b>${inicio + 1}</b> a <b>${inicio + visibles.length}</b> de <b>${n}</b> registros`;

        if (n === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Todavía no hay cierres registrados.</span></td></tr>';
        } else {
            tbody.innerHTML = visibles.map((c) => {
                const estado = c.cuadrado
                    ? '<span class="status-badge status-badge--active">Cuadrado</span>'
                    : '<span class="status-badge status-badge--info">Con diferencia</span>';

                return `
                    <tr>
                        <td class="column-id">${escaparHtml(c.cc_id)}</td>
                        <td class="category-name">${escaparHtml(c.trabajador || 'Sin especificar')}</td>
                        <td class="col-center">${escaparHtml(c.fecha)}</td>
                        <td class="column-money">${importe(c.total_sistema)}</td>
                        <td class="column-money">${importe(c.total_declarado)}</td>
                        <td class="column-money">${importe(c.diferencia)}</td>
                        <td class="col-center">${estado}</td>
                    </tr>`;
            }).join('');
        }

        const botones = paginasVisibles(paginas).map((p) => (p === '...'
            ? '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>'
            : `<button type="button" class="maintenance-pagination__button ${p === pagina ? 'is-active' : ''}" data-pagination-page="${p}" aria-label="Ir a la página ${p}" ${p === pagina ? 'aria-current="page"' : ''}>${p}</button>`)).join('');

        const html = `
            <button type="button" class="maintenance-pagination__button" data-pagination-page="${pagina - 1}" aria-label="Página anterior" ${pagina <= 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
            ${botones}
            <button type="button" class="maintenance-pagination__button" data-pagination-page="${pagina + 1}" aria-label="Página siguiente" ${pagina >= paginas ? 'disabled' : ''}><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>`;

        ['paginacionCierresSuperior', 'paginacionCierresInferior'].forEach((id) => {
            const contenedor = $(id);
            if (contenedor) {
                contenedor.innerHTML = html;
                contenedor.style.display = 'flex';
            }
        });
    }

    async function cargarCierres() {
        try {
            const resultado = await api(API_AVANZADO, 'listar_cierres');
            cierres = (Array.isArray(resultado.data) ? resultado.data : [])
                .sort((a, b) => Number(b.cc_id) - Number(a.cc_id));
            renderizarCierres();
        } catch (error) {
            $('tablaCierresBody').innerHTML = `<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
            $('totalCierres').textContent = 'Error al consultar la información';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Vista 2: nuevo cierre
    |--------------------------------------------------------------------------
    */

    function mostrarMensajeCierre(texto) {
        const caja = $('mensajeFormularioCierre');
        caja.textContent = texto || '';
        caja.hidden = !texto;
    }

    async function cargarTrabajadores() {
        if (trabajadoresCargados) return;

        try {
            const resultado = await api(API_COLEGIADOS, 'catalogos');
            const trabajadores = Array.isArray(resultado.data?.trabajadores) ? resultado.data.trabajadores : [];

            $('cierreTrabajador').innerHTML = '<option value="">Sin especificar</option>'
                + trabajadores.map((t) => `<option value="${t.tra_id}">${escaparHtml(t.tra_apellidos_nombres)}</option>`).join('');
            if (window.CustomSelect) window.CustomSelect.refrescar();
            trabajadoresCargados = true;
        } catch (error) {
            console.error('Error al cargar los cajeros:', error);
        }
    }

    function filaDetalle(f) {
        const sistema = Number(f.sistema) || 0;

        return `
            <tr data-fp-codigo="${escaparHtml(f.fp_codigo)}" data-sistema="${sistema}">
                <td class="category-name">${escaparHtml(f.fp_nombre)}</td>
                <td class="column-money">${importe(sistema)}</td>
                <td class="column-money"><input type="number" class="input-declarado" min="0" step="0.01" inputmode="decimal" value="${sistema.toFixed(2)}" aria-label="Declarado en ${escaparHtml(f.fp_nombre)}"></td>
                <td class="column-money" data-diferencia>${importe(0)}</td>
            </tr>`;
    }

    function recalcularDiferencia() {
        let totalSistema = 0;
        let totalDeclarado = 0;

        document.querySelectorAll('#tablaCierreDetalleBody tr[data-fp-codigo]').forEach((fila) => {
            const sistema = Number(fila.dataset.sistema) || 0;
            const declarado = Number(fila.querySelector('.input-declarado').value) || 0;
            totalSistema += sistema;
            totalDeclarado += declarado;
            fila.querySelector('[data-diferencia]').textContent = importe(declarado - sistema);
        });

        const diferencia = Math.round((totalDeclarado - totalSistema) * 100) / 100;
        const clase = Math.abs(diferencia) < 0.01 ? 'is-cuadrado' : 'is-diferencia';

        $('cierreTotalInfo').innerHTML =
            `Total sistema: <strong>${formatearMoneda(totalSistema)}</strong> · Total declarado: <strong>${formatearMoneda(totalDeclarado)}</strong> · Diferencia: <strong class="${clase}">${formatearMoneda(diferencia)}</strong>`;
    }

    async function cargarTotalesFecha(fecha) {
        const tbody = $('tablaCierreDetalleBody');
        const turno = ++peticionTotales;

        mostrarMensajeCierre('');

        if (!fecha) {
            tbody.innerHTML = '<tr><td colspan="4" class="maintenance-table-empty"><span>Elige una fecha para cargar los totales.</span></td></tr>';
            recalcularDiferencia();
            return;
        }

        if (cierres.some((c) => c.fecha === aFormatoLista(fecha))) {
            mostrarMensajeCierre('Ya existe un cierre registrado para esa fecha.');
        }

        tbody.innerHTML = '<tr><td colspan="4" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando totales...</span></td></tr>';

        try {
            const resultado = await api(API_AVANZADO, 'totales_fecha', null, { fecha });
            if (turno !== peticionTotales) return;

            const formas = Array.isArray(resultado.data) ? resultado.data : [];
            tbody.innerHTML = formas.length
                ? formas.map(filaDetalle).join('')
                : '<tr><td colspan="4" class="maintenance-table-empty"><span>No hay formas de pago activas.</span></td></tr>';
            recalcularDiferencia();
        } catch (error) {
            if (turno !== peticionTotales) return;
            tbody.innerHTML = `<tr><td colspan="4" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
    }

    function abrirNuevoCierre() {
        $('formCierre').reset();
        $('errorCierreFecha').textContent = '';
        $('errorCierreDetalle').textContent = '';
        mostrarMensajeCierre('');

        const hoy = hoyLocal();
        $('cierreFecha').max = hoy;
        $('cierreFecha').value = hoy;
        if (window.CustomSelect) window.CustomSelect.refrescar();

        $('vistaCierres').hidden = true;
        $('vistaNuevoCierre').hidden = false;
        window.scrollTo({ top: 0 });

        cargarTrabajadores();
        cargarTotalesFecha(hoy);
    }

    function volverACierres() {
        $('vistaNuevoCierre').hidden = true;
        $('vistaCierres').hidden = false;
    }

    function estadoGuardando(guardando) {
        $('btnGuardarCierre').disabled = guardando;
        $('btnCancelarCierre').disabled = guardando;
        $('textoBtnGuardarCierre').textContent = guardando ? 'Guardando...' : 'Aceptar';
        $('iconoBtnGuardarCierre').className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }

    async function guardarCierre(evento) {
        evento.preventDefault();

        const fecha = $('cierreFecha').value;
        $('errorCierreFecha').textContent = '';
        $('errorCierreDetalle').textContent = '';
        mostrarMensajeCierre('');

        if (!fecha) {
            $('errorCierreFecha').textContent = 'Selecciona la fecha a cerrar.';
            return;
        }
        const hoyLocal = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        if (fecha > hoyLocal) {
            $('errorCierreFecha').textContent = 'No se puede cerrar la caja de una fecha futura.';
            return;
        }

        const filas = [...document.querySelectorAll('#tablaCierreDetalleBody tr[data-fp-codigo]')];
        if (filas.length === 0) {
            $('errorCierreDetalle').textContent = 'No hay formas de pago para declarar.';
            return;
        }

        const detalle = filas.map((fila) => ({
            fp_codigo: fila.dataset.fpCodigo,
            declarado: parseFloat(fila.querySelector('.input-declarado').value) || 0,
        }));

        if (detalle.some((d) => d.declarado < 0)) {
            $('errorCierreDetalle').textContent = 'Los montos declarados no pueden ser negativos.';
            return;
        }

        estadoGuardando(true);
        try {
            await api(API_AVANZADO, 'registrar_cierre', {
                cc_fecha: fecha,
                tra_id: $('cierreTrabajador').value,
                detalle,
                cc_observacion: $('cierreObservacion').value.trim(),
            });

            volverACierres();
            await cargarCierres();
            await cplAvisar({
                titulo: 'Cierre registrado',
                mensaje: 'El cierre de caja se registró correctamente.',
                icono: 'fa-circle-check',
                variante: 'ok',
            });
        } catch (error) {
            mostrarMensajeCierre(error.message);
        } finally {
            estadoGuardando(false);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Eventos e inicio
    |--------------------------------------------------------------------------
    */

    function configurarEventos() {
        $('registrosPorPaginaCierres').addEventListener('change', (e) => {
            porPagina = Number(e.target.value) || 5;
            pagina = 1;
            renderizarCierres();
        });

        document.addEventListener('click', (e) => {
            const boton = e.target.closest('[data-pagination-page]');
            if (!boton || boton.disabled) return;
            const destino = Number(boton.dataset.paginationPage);
            if (destino < 1 || destino > totalPaginas() || destino === pagina) return;
            pagina = destino;
            renderizarCierres();
        });

        if (!PUEDE_REGISTRAR) return;

        $('btnNuevoCierre').addEventListener('click', abrirNuevoCierre);
        $('btnVolverCierres').addEventListener('click', volverACierres);
        $('btnCancelarCierre').addEventListener('click', volverACierres);
        $('formCierre').addEventListener('submit', guardarCierre);
        $('cierreFecha').addEventListener('change', (e) => cargarTotalesFecha(e.target.value));

        $('tablaCierreDetalleBody').addEventListener('input', (e) => {
            if (e.target.classList.contains('input-declarado')) recalcularDiferencia();
        });
    }

    configurarEventos();
    cargarCierres();
})();
