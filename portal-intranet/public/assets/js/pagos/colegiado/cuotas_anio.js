'use strict';

/*
|--------------------------------------------------------------------------
| Generación de cuotas -- las cuotas se generan solas (al incorporar y el día 1
| de cada mes). Esta pantalla muestra el estado de cada mes del año y permite
| completar, para todos los colegiados a la vez, los meses atrasados.
| Consume /api/pagos/colegiado/cuotas_anio (resumen, generar_faltantes).
|--------------------------------------------------------------------------
*/

(function () {
    const API_URL = `${window.basePath}/api/pagos/colegiado/cuotas_anio`;
    const PUEDE_GENERAR = window.puedeGenerarCuotas === true;

    const $ = (id) => document.getElementById(id);

    let resumenVigente = null; // año en curso: alimenta las tarjetas y el «Generar desde»
    let anioMostrado = null;

    const dinero = (valor) => 'S/ ' + (Number(valor) || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // Importe sin el símbolo: la unidad (S/) va en el encabezado de la columna
    const importe = (valor) => (Number(valor) || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    async function api(accion, cuerpo, consulta = '') {
        const opciones = {
            method: cuerpo ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        };
        if (cuerpo) {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.body = JSON.stringify(cuerpo);
        }

        const respuesta = await fetch(`${API_URL}?action=${encodeURIComponent(accion)}${consulta}`, opciones);
        let resultado;
        try {
            resultado = await respuesta.json();
        } catch (e) {
            throw new Error('El servidor devolvió una respuesta no válida.');
        }
        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'Ocurrió un error.');
        return resultado;
    }

    const mesVigente = () => (resumenVigente ? String(resumenVigente.hoy).slice(0, 7) : '');

    function estadoDelMes(mes) {
        const vigente = mesVigente();
        if (mes.periodo > vigente) {
            return mes.n > 0
                ? '<span class="status-badge status-badge--info">Pagado por adelantado</span>'
                : '<span class="status-badge status-badge--neutral">Aún no corresponde</span>';
        }
        if (mes.n === 0) return '<span class="status-badge status-badge--inactive">Sin generar</span>';
        if (mes.faltan > 0) return `<span class="status-badge status-badge--info">Faltan ${mes.faltan}</span>`;
        return '<span class="status-badge status-badge--active">Completo</span>';
    }

    function tarjeta(icono, valor, etiqueta, tono) {
        return `
            <article class="metric-card metric-card--${tono}">
                <div class="metric-card__icon"><i class="${icono}" aria-hidden="true"></i></div>
                <div class="metric-card__data"><span class="metric-card__value">${valor}</span><span class="metric-card__label">${etiqueta}</span></div>
            </article>`;
    }

    function renderizarTarjetas() {
        const vigente = mesVigente();
        const mes = resumenVigente.meses.find((m) => m.periodo === vigente);
        const atrasados = resumenVigente.meses.filter((m) => m.periodo < vigente && m.faltan > 0).length;

        $('metricasCuotas').innerHTML =
            tarjeta('fa-solid fa-users', resumenVigente.colegiados_cotizan, 'Colegiados que pagan cuota', 'gray') +
            tarjeta('fa-solid fa-coins', dinero(resumenVigente.monto_sugerido), 'Cuota mensual vigente', 'gray') +
            tarjeta('fa-solid fa-calendar-day', mes ? `${mes.n} / ${mes.n + mes.faltan}` : '—', 'Cuotas del mes vigente generadas', mes && mes.faltan > 0 ? 'yellow' : 'gray') +
            tarjeta('fa-solid fa-calendar-xmark', atrasados, 'Meses atrasados con cuotas por generar', atrasados > 0 ? 'yellow' : 'gray');
    }

    function rellenarDesde() {
        if (!PUEDE_GENERAR) return;
        const vigente = mesVigente();
        const opciones = resumenVigente.meses.filter((m) => m.periodo <= vigente);
        const primeroConFaltantes = opciones.find((m) => m.faltan > 0);

        $('cuotasDesde').innerHTML = opciones
            .map((m) => `<option value="${m.periodo}">${m.nombre}${m.faltan > 0 ? ` (faltan ${m.faltan})` : ''}</option>`)
            .join('');
        $('cuotasDesde').value = (primeroConFaltantes || opciones[opciones.length - 1]).periodo;
        if (window.CustomSelect) window.CustomSelect.refrescar();

        if ($('cuotasMonto').value === '') $('cuotasMonto').value = Number(resumenVigente.monto_sugerido).toFixed(2);
    }

    function renderizarTabla(datos) {
        $('tituloAnioCuotas').textContent = `Meses de ${datos.anio}`;
        $('subtituloAnioCuotas').textContent = 'Estado de las cuotas ordinarias de cada mes.';

        $('tablaCuotasBody').innerHTML = datos.meses.map((m) => `
            <tr>
                <td class="col-nombre">${m.nombre}</td>
                <td class="col-der">${m.n}</td>
                <td class="col-der">${m.periodo > mesVigente() ? '—' : m.faltan}</td>
                <td class="col-der">${m.deben}</td>
                <td class="col-der">${importe(m.monto - m.cobrado)}</td>
                <td class="col-der">${importe(m.cobrado)}</td>
                <td>${estadoDelMes(m)}</td>
            </tr>`).join('');
    }

    async function cargarAnio(anio) {
        const datos = (resumenVigente && Number(anio) === Number(resumenVigente.anio))
            ? resumenVigente
            : (await api('resumen', null, `&anio=${encodeURIComponent(anio)}`)).data;
        anioMostrado = datos.anio;

        const anios = (resumenVigente || datos).anios;
        $('selectAnioCuotas').innerHTML = anios.map((a) => `<option value="${a}">${a}</option>`).join('');
        $('selectAnioCuotas').value = String(datos.anio);
        if (window.CustomSelect) window.CustomSelect.refrescar();

        renderizarTabla(datos);
    }

    async function recargar() {
        const anioActual = new Date().getFullYear();
        resumenVigente = (await api('resumen', null, `&anio=${anioActual}`)).data;
        renderizarTarjetas();
        rellenarDesde();
        await cargarAnio(anioMostrado || anioActual);
    }

    function mostrarMensaje(texto) {
        const caja = $('mensajeCuotas');
        if (!caja) return;
        caja.textContent = texto;
        caja.hidden = texto === '';
    }

    async function generarFaltantes() {
        mostrarMensaje('');
        $('errorCuotasMonto').textContent = '';

        const monto = Number($('cuotasMonto').value);
        if (!(monto > 0)) {
            $('errorCuotasMonto').textContent = 'Indica un valor de cuota mayor que cero.';
            return;
        }

        const desde = $('cuotasDesde').value;
        const nombreDesde = $('cuotasDesde').selectedOptions[0]?.textContent.replace(/\s*\(faltan \d+\)/, '') || desde;

        const confirmado = await cplConfirmar({
            titulo: 'Generar cuotas faltantes',
            mensaje: `Se creará la cuota de ${dinero(monto)} de cada mes desde ${nombreDesde} hasta el mes vigente, para todos los colegiados que la deban.`,
            ayuda: 'Quien ya tiene la cuota de un mes (incluso si la pagó por adelantado) no recibe otra.',
            textoAceptar: 'Aceptar',
            icono: 'fa-layer-group',
        });
        if (!confirmado) return;

        const boton = $('btnGenerarFaltantes');
        boton.disabled = true;
        $('textoBtnGenerarFaltantes').textContent = 'Generando...';
        $('iconoBtnGenerarFaltantes').className = 'fa-solid fa-spinner fa-spin';

        try {
            const resultado = await api('generar_faltantes', { desde, monto });
            const r = resultado.data;
            await cplAvisar({
                titulo: r.creadas > 0 ? 'Cuotas generadas' : 'Nada por generar',
                mensaje: r.creadas > 0
                    ? `Se crearon ${r.creadas} cuotas (${dinero(r.monto)}) en ${r.meses} ${r.meses === 1 ? 'mes' : 'meses'}.`
                    : 'Todos los colegiados ya tienen sus cuotas hasta el mes vigente.',
                icono: 'fa-circle-check',
                variante: 'ok',
            });
            await recargar();
        } catch (error) {
            mostrarMensaje(error.message);
        } finally {
            boton.disabled = false;
            $('textoBtnGenerarFaltantes').textContent = 'Generar cuotas faltantes de todos';
            $('iconoBtnGenerarFaltantes').className = 'fa-solid fa-layer-group';
        }
    }

    async function iniciar() {
        $('selectAnioCuotas').addEventListener('change', async (e) => {
            try {
                await cargarAnio(Number(e.target.value));
            } catch (error) {
                $('subtituloAnioCuotas').textContent = error.message;
            }
        });
        if (PUEDE_GENERAR) $('btnGenerarFaltantes').addEventListener('click', generarFaltantes);

        try {
            await recargar();
        } catch (error) {
            $('tablaCuotasBody').innerHTML = `<tr><td colspan="7" class="maintenance-table-empty"><span>${error.message}</span></td></tr>`;
            $('subtituloAnioCuotas').textContent = 'Error al consultar la información';
        }
    }

    iniciar();
})();
