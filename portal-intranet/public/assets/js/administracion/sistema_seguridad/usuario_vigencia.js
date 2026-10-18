/*
|--------------------------------------------------------------------------
| Vigencia de los cargos de un usuario (delegación de roles)
|--------------------------------------------------------------------------
| Cada cargo asignado puede estar disponible SIEMPRE o solo POR FECHAS (desde / hasta). Sirve, por ejemplo, para que
| la Secretaria tenga un cargo propio fijo y, además, el del Decano durante un encargo, sin compartir contraseñas.
| Se usa en «Agregar usuario» (prefijo «new») y «Editar usuario» (prefijo «edit»).
|
|   window.cplVigenciaCargos.pintar(prefijo, cargosDetalles?)  -> redibuja las filas según los cargos marcados
|   window.cplVigenciaCargos.leer(prefijo)                    -> { cargoId: {desde, hasta} } para enviar al servidor
|   window.cplVigenciaCargos.validar(prefijo)                 -> texto del error, o null
*/
(function () {
    'use strict';

    if (window.cplVigenciaCargos) {
        return;
    }

    // Lo que el usuario eligió por cargo, para no perderlo al marcar/desmarcar otros cargos.
    const estado = { new: {}, edit: {} };

    function contenedor(prefijo) {
        return document.getElementById(prefijo === 'new' ? 'vigencia-nuevo' : 'vigencia-edit');
    }

    function marcados(prefijo) {
        return Array.from(document.querySelectorAll(`input[name="${prefijo}-cargos"]:checked`)).map((cb) => ({
            id: String(cb.value),
            nombre: (cb.nextElementSibling ? cb.nextElementSibling.textContent : cb.value).trim()
        }));
    }

    function esc(t) {
        return String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    /** Guarda en `estado` lo que hay escrito en pantalla antes de redibujar. */
    function recoger(prefijo) {
        const cont = contenedor(prefijo);

        if (!cont) {
            return;
        }

        cont.querySelectorAll('.vigencia-row').forEach((fila) => {
            estado[prefijo][fila.dataset.cargo] = {
                modo: fila.querySelector('.vigencia-modo').value,
                desde: fila.querySelector('.vigencia-desde').value,
                hasta: fila.querySelector('.vigencia-hasta').value
            };
        });
    }

    function pintar(prefijo, previos) {
        const cont = contenedor(prefijo);

        if (!cont) {
            return;
        }

        if (Array.isArray(previos)) {
            estado[prefijo] = {};
            previos.forEach((c) => {
                const tieneFechas = Boolean(c.vigente_desde || c.vigente_hasta);
                estado[prefijo][String(c.cargo_id)] = { modo: tieneFechas ? 'fechas' : 'siempre', desde: c.vigente_desde || '', hasta: c.vigente_hasta || '' };
            });
        } else {
            recoger(prefijo);
        }

        const roles = marcados(prefijo);

        if (roles.length === 0) {
            cont.hidden = true;
            cont.innerHTML = '';

            return;
        }

        cont.hidden = false;
        cont.innerHTML = `
            <p class="vigencia-cargos__titulo">Disponibilidad de cada cargo</p>
            <p class="vigencia-cargos__ayuda">«Siempre disponible» para los cargos propios. «Por fechas» para un encargo temporal (por ejemplo, cuando el Decano delega en la Secretaria).</p>
            ${roles.map((r) => {
                const v = estado[prefijo][r.id] || { modo: 'siempre', desde: '', hasta: '' };

                return `
                <div class="vigencia-row" data-cargo="${esc(r.id)}">
                    <span class="vigencia-row__rol">${esc(r.nombre)}</span>
                    <select class="vigencia-modo" aria-label="Disponibilidad de ${esc(r.nombre)}">
                        <option value="siempre"${v.modo === 'fechas' ? '' : ' selected'}>Siempre disponible</option>
                        <option value="fechas"${v.modo === 'fechas' ? ' selected' : ''}>Por fechas</option>
                    </select>
                    <span class="vigencia-row__fechas"${v.modo === 'fechas' ? '' : ' hidden'}>
                        <label>Desde <input type="date" class="vigencia-desde" value="${esc(v.desde)}"></label>
                        <label>Hasta <input type="date" class="vigencia-hasta" value="${esc(v.hasta)}"></label>
                    </span>
                </div>`;
            }).join('')}`;
    }

    function leer(prefijo) {
        recoger(prefijo);

        const salida = {};

        marcados(prefijo).forEach((r) => {
            const v = estado[prefijo][r.id];

            if (v && v.modo === 'fechas') {
                salida[r.id] = { desde: v.desde || '', hasta: v.hasta || '' };
            }
        });

        return salida;
    }

    function validar(prefijo) {
        const vigencias = leer(prefijo);
        const nombres = Object.fromEntries(marcados(prefijo).map((r) => [r.id, r.nombre]));
        const hoy = new Date();
        const hoyTexto = `${hoy.getFullYear()}-${String(hoy.getMonth() + 1).padStart(2, '0')}-${String(hoy.getDate()).padStart(2, '0')}`;

        for (const [id, v] of Object.entries(vigencias)) {
            if (!v.desde && !v.hasta) {
                return `Indica al menos una fecha para el cargo «${nombres[id]}», o déjalo como «Siempre disponible».`;
            }
            if (v.desde && v.hasta && v.hasta < v.desde) {
                return `En «${nombres[id]}», la fecha «Hasta» no puede ser anterior a «Desde».`;
            }
            if (v.hasta && v.hasta < hoyTexto) {
                return `En «${nombres[id]}», la fecha «Hasta» no puede estar en el pasado.`;
            }
        }

        return null;
    }

    document.addEventListener('change', (e) => {
        const modo = e.target.closest('.vigencia-modo');

        if (modo) {
            const fila = modo.closest('.vigencia-row');
            fila.querySelector('.vigencia-row__fechas').hidden = modo.value !== 'fechas';

            return;
        }

        // Al marcar o desmarcar cargos se redibujan las filas.
        const check = e.target.closest('input[name="new-cargos"], input[name="edit-cargos"]');

        if (check) {
            pintar(check.name === 'new-cargos' ? 'new' : 'edit');
        }
    });

    window.cplVigenciaCargos = { pintar, leer, validar, limpiar: (prefijo) => { estado[prefijo] = {}; pintar(prefijo); } };
})();
