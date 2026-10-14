/*
|--------------------------------------------------------------------------
| Página de inicio: pestañas y secciones de publicaciones
|--------------------------------------------------------------------------
| - Maneja las 4 pestañas (Banners principales, Accesos rápidos, Reconocimientos y
|   Convenios). Banners y Accesos los pinta Banners_AccesosRapidos.js.
| - Reconocimientos y Convenios comparten el mismo componente: cada sección puede
|   mostrarse en modo automático (las N publicaciones más recientes) o con selección
|   manual (las elegidas, en el orden elegido), con vista previa de lo que verá el público.
| - Todo se guarda al instante, igual que Banners y Accesos.
| - El interruptor «Visible en el portal» de las tres secciones (Accesos, Reconocimientos
|   y Convenios) también se maneja aquí.
|
| Nota: la navegación del menú (AJAX) vuelve a ejecutar este archivo en cada visita y
| reemplaza el HTML; por eso los eventos se enganchan a los elementos de la página y no a
| `document`, para que no se acumulen.
*/
(function () {
    'use strict';

    const config = window.paginaInicioConfig || { pestanaInicial: 'banners', pestanas: [], canEditInicio: false };
    const API = `${window.basePath}/api/portalweb/configuracion/pagina_inicio`;
    const MAIN_SITE = String(window.__MAIN_SITE_URL || '').replace(/\/+$/, '');
    const PUEDE_EDITAR = !!config.canEditInicio;
    const PUEDE_EDITAR_ACCESOS = !!(window.accesosPermisos && window.accesosPermisos.canEdit);

    const SECCIONES_PUBLICACION = ['reconocimientos', 'convenios'];
    const TEXTOS = {
        reconocimientos: {
            plural: 'reconocimientos',
            singular: 'reconocimiento',
            vacioAuto: 'Todavía no hay reconocimientos publicados.',
            vacioManual: 'Elige al menos un reconocimiento para que se muestre en el portal.',
        },
        convenios: {
            plural: 'convenios',
            singular: 'convenio',
            vacioAuto: 'Todavía no hay convenios publicados.',
            vacioManual: 'Elige al menos un convenio para que se muestre en el portal.',
        },
    };

    /** Estado de cada sección, indexado por su clave. */
    const estado = {};
    const temporizadores = {};
    const guardados = {};

    /* ───────────────────────── Avisos ───────────────────────── */
    function avisar(tipo, titulo, mensaje) {
        let contenedor = document.getElementById('toast-container');
        if (!contenedor) {
            contenedor = document.createElement('div');
            contenedor.id = 'toast-container';
            document.body.appendChild(contenedor);
        }

        const iconos = {
            success: '<i class="fa-solid fa-circle-check" style="font-size:36px;color:#22c55e" aria-hidden="true"></i>',
            warning: '<i class="fa-solid fa-triangle-exclamation" style="font-size:36px;color:#ea580c" aria-hidden="true"></i>',
            error: '<i class="fa-solid fa-circle-exclamation" style="font-size:36px;color:#ff3b3f" aria-hidden="true"></i>',
        };

        const aviso = document.createElement('div');
        aviso.className = `toast-custom toast-${tipo}`;
        aviso.innerHTML = `<div style="flex-shrink:0;">${iconos[tipo] || iconos.error}</div>
            <div class="toast-content"><span class="toast-title"></span><span class="toast-message"></span></div>`;
        aviso.querySelector('.toast-title').textContent = titulo;
        aviso.querySelector('.toast-message').textContent = mensaje;
        contenedor.appendChild(aviso);

        window.setTimeout(() => {
            aviso.classList.add('hiding');
            aviso.addEventListener('animationend', () => aviso.remove());
        }, 3500);
    }

    /* ───────────────────────── Utilidades ───────────────────────── */
    /** Archivos subidos (fotos, logos) viven en la raíz del dominio principal, no en el intranet. */
    function urlArchivo(ruta) {
        const texto = String(ruta || '').trim();
        if (!texto) return '';
        if (/^(https?:)?\/\//i.test(texto) || texto.startsWith('data:') || texto.startsWith('blob:')) return texto;

        // Prefijo viejo /portal_cpl_1 de rutas antiguas (el sitio público también lo quita).
        let limpia = texto.replace(/^\/?portal_cpl_1\//, '/').replace(/^\/+/, '');
        // En local el proyecto cuelga de una carpeta (/CPL_PRUEBA) que la ruta guardada puede traer ya.
        const prefijo = MAIN_SITE.replace(/^https?:\/\/[^/]+/i, '').replace(/^\/+/, '');
        if (prefijo && limpia.startsWith(prefijo + '/')) limpia = limpia.slice(prefijo.length + 1);

        return `${MAIN_SITE}/${limpia}`;
    }

    function formatearFecha(valor) {
        const coincidencia = String(valor || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
        return coincidencia ? `${coincidencia[3]}/${coincidencia[2]}/${coincidencia[1]}` : '';
    }

    function tituloDe(seccion, item) {
        if (seccion === 'reconocimientos') {
            return [item.nombre, item.distincion].filter(Boolean).join(' – ') || item.titulo || 'Reconocimiento';
        }
        return item.titulo || item.institucion || 'Convenio';
    }

    function panelDe(seccion) {
        return document.querySelector(`[data-pi-seccion="${seccion}"]`);
    }

    function llamarApi(accion, datos) {
        return fetch(`${API}?action=${accion}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos),
        }).then(async (respuesta) => {
            let cuerpo = {};
            try { cuerpo = await respuesta.json(); } catch (error) { cuerpo = {}; }
            if (!respuesta.ok || cuerpo.success === false) {
                throw new Error(cuerpo.message || 'No se pudo guardar el cambio.');
            }
            return cuerpo;
        });
    }

    /* ───────────────────────── Pestañas ───────────────────────── */
    const CLASES_ACTIVA = ['border-[#C90000]', 'text-[#C90000]'];
    const CLASES_INACTIVA = ['border-transparent', 'text-gray-500', 'hover:text-gray-800'];

    function cambiarPestana(id, actualizarDireccion) {
        const destino = config.pestanas.includes(id) ? id : config.pestanaInicial;

        document.querySelectorAll('[data-pi-tab]').forEach((boton) => {
            const activa = boton.dataset.piTab === destino;
            boton.setAttribute('aria-selected', activa ? 'true' : 'false');
            CLASES_ACTIVA.forEach((clase) => boton.classList.toggle(clase, activa));
            CLASES_INACTIVA.forEach((clase) => boton.classList.toggle(clase, !activa));
        });

        document.querySelectorAll('[data-pi-panel]').forEach((panel) => {
            const visible = panel.dataset.piPanel === destino;
            panel.classList.toggle('hidden', !visible);
            panel.classList.toggle('block', visible);
        });

        if (actualizarDireccion && window.history && typeof window.history.replaceState === 'function') {
            window.history.replaceState(null, '', `#${destino}`);
        }
    }

    function iniciarPestanas() {
        document.querySelectorAll('[data-pi-tab]').forEach((boton) => {
            boton.addEventListener('click', () => cambiarPestana(boton.dataset.piTab, true));
        });

        cambiarPestana(String(window.location.hash || '').replace(/^#/, ''), false);
    }

    /* ───────────────────────── Visibilidad de la sección ───────────────────────── */
    function pintarVisibilidad(seccion) {
        const interruptor = document.querySelector(`[data-pi-visible="${seccion}"]`);
        const texto = document.querySelector(`[data-pi-visible-texto="${seccion}"]`);
        const datos = estado[seccion];
        if (!datos) return;

        if (interruptor) {
            interruptor.dataset.active = datos.activo ? 'true' : 'false';
            interruptor.setAttribute('aria-checked', datos.activo ? 'true' : 'false');
            interruptor.title = datos.activo
                ? 'Visible en el portal: clic para ocultar esta sección'
                : 'Oculta: clic para mostrar esta sección en el portal';
        }

        if (texto) {
            texto.textContent = datos.activo ? 'Visible en el portal' : 'Oculta en el portal';
            texto.classList.toggle('pi-barra__texto--apagada', !datos.activo);
        }
    }

    async function alternarVisibilidad(seccion) {
        const datos = estado[seccion];
        if (!datos) return;

        const nuevo = !datos.activo;
        datos.activo = nuevo;
        pintarVisibilidad(seccion);
        if (SECCIONES_PUBLICACION.includes(seccion)) pintarVistaPrevia(seccion);

        try {
            await llamarApi('cambiar_visibilidad', { seccion, activo: nuevo });
            avisar('success', 'Estado actualizado', nuevo
                ? 'La sección ya se muestra en el portal.'
                : 'La sección se ocultó del portal.');
        } catch (error) {
            datos.activo = !nuevo;
            pintarVisibilidad(seccion);
            if (SECCIONES_PUBLICACION.includes(seccion)) pintarVistaPrevia(seccion);
            avisar('error', '¡Error!', error.message);
        }
    }

    function enlazarVisibilidad(panel, seccion) {
        const interruptor = panel.querySelector(`[data-pi-visible="${seccion}"]`);
        if (!interruptor) return;

        const puede = seccion === 'accesos_rapidos' ? PUEDE_EDITAR_ACCESOS : PUEDE_EDITAR;
        if (!puede) return;

        interruptor.addEventListener('click', () => alternarVisibilidad(seccion));
        interruptor.addEventListener('keydown', (evento) => {
            if (evento.key === 'Enter' || evento.key === ' ') {
                evento.preventDefault();
                alternarVisibilidad(seccion);
            }
        });
    }

    /* ───────────────────────── Reconocimientos y Convenios ───────────────────────── */
    function itemsVisibles(seccion) {
        const datos = estado[seccion];
        if (datos.modo === 'manual') {
            const porId = new Map(datos.disponibles.map((item) => [item.id, item]));
            return datos.seleccionados.map((id) => porId.get(id)).filter(Boolean);
        }
        return datos.disponibles.slice(0, datos.cantidad);
    }

    function htmlMiniatura(seccion, item, grande) {
        // Convenio sin portada elegida o reconocimiento sin foto: el portal público muestra el logo del CPL, y la
        // vista previa también (antes quedaba un ícono genérico).
        const logo = urlArchivo('/assets/img/logo-cpl.png');
        const ruta = urlArchivo(item.imagen) || logo;
        const icono = seccion === 'reconocimientos' ? 'fa-award' : 'fa-handshake';
        // El ícono queda detrás; si la imagen carga, lo tapa; si falla, se quita y se ve el ícono.
        return `<span class="pi-media${grande ? ' pi-media--grande' : ''}"><i class="fa-solid ${icono}" aria-hidden="true"></i>${
            // Si el archivo no carga (el portal público también cae al logo cuando no lo encuentra), se prueba con el logo; si tampoco, se quita y queda el ícono.
            `<img src="${escaparHtml(ruta)}" alt="" loading="lazy" onerror="if(this.dataset.logo){this.remove()}else{this.dataset.logo='1';this.src='${escaparHtml(logo)}'}">`
        }</span>`;
    }

    function htmlTarjeta(seccion, item) {
        const fecha = formatearFecha(item.fecha);
        const subtitulo = seccion === 'convenios' && item.institucion && item.institucion !== item.titulo ? item.institucion : '';

        return `<article class="pi-card pi-card--${seccion}">
            ${htmlMiniatura(seccion, item, true)}
            <div class="pi-card__texto">
                ${fecha ? `<span class="pi-card__fecha">${escaparHtml(fecha)}</span>` : ''}
                <h4>${escaparHtml(tituloDe(seccion, item))}</h4>
                ${subtitulo ? `<span class="pi-card__sub">${escaparHtml(subtitulo)}</span>` : ''}
                ${item.resumen ? `<p>${escaparHtml(item.resumen)}</p>` : ''}
            </div>
        </article>`;
    }

    function pintarVistaPrevia(seccion) {
        const panel = panelDe(seccion);
        const datos = estado[seccion];
        const contenedor = panel && panel.querySelector('[data-pi-preview]');
        if (!contenedor || !datos) return;

        const items = itemsVisibles(seccion);
        const textos = TEXTOS[seccion];
        const aviso = datos.activo ? '' : '<p class="pi-oculta" role="status"><i class="fa-solid fa-eye-slash" aria-hidden="true"></i> Esta sección está oculta: no se verá en el portal.</p>';

        if (!items.length) {
            contenedor.innerHTML = `${aviso}<p class="pi-vacio">${escaparHtml(datos.modo === 'manual' ? textos.vacioManual : textos.vacioAuto)}</p>`;
            return;
        }

        contenedor.innerHTML = `${aviso}<div class="pi-cards__fila">${items.map((item) => htmlTarjeta(seccion, item)).join('')}</div>`;
    }

    function htmlFilaDisponible(seccion, item) {
        const fecha = formatearFecha(item.fecha);
        const sub = seccion === 'reconocimientos'
            ? [item.distincion, fecha].filter(Boolean).join(' · ')
            : [item.institucion, fecha].filter(Boolean).join(' · ');

        return `<div class="pi-fila">
            ${htmlMiniatura(seccion, item)}
            <div class="pi-fila__texto"><b title="${escaparHtml(tituloDe(seccion, item))}">${escaparHtml(tituloDe(seccion, item))}</b>${sub ? `<span>${escaparHtml(sub)}</span>` : ''}</div>
            ${PUEDE_EDITAR ? `<button type="button" class="pi-icono-btn" data-pi-agregar="${item.id}" aria-label="Agregar ${escaparHtml(tituloDe(seccion, item))}" title="Mostrar en el portal"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>` : ''}
        </div>`;
    }

    function htmlFilaSeleccion(seccion, item, indice, total) {
        const sub = seccion === 'reconocimientos' ? item.distincion : item.institucion;
        const lugar = total - indice;
        let opciones = '';
        for (let i = total; i >= 1; i--) {
            opciones += `<option value="${i}" ${i === lugar ? 'selected' : ''}>${i}</option>`;
        }

        return `<div class="pi-fila">
            ${PUEDE_EDITAR ? `<div class="orden-combo pi-lugar" title="Lugar en el portal: el número más alto se muestra primero">
                <select data-cs-select data-pi-lugar="${item.id}" aria-label="Lugar de ${escaparHtml(tituloDe(seccion, item))}">${opciones}</select>
            </div>` : `<span class="pi-lugar-fijo">${lugar}</span>`}
            ${htmlMiniatura(seccion, item)}
            <div class="pi-fila__texto"><b title="${escaparHtml(tituloDe(seccion, item))}">${escaparHtml(tituloDe(seccion, item))}</b>${sub ? `<span>${escaparHtml(sub)}</span>` : ''}</div>
            ${PUEDE_EDITAR ? `<button type="button" class="pi-icono-btn pi-icono-btn--quitar" data-pi-quitar="${item.id}" aria-label="Quitar ${escaparHtml(tituloDe(seccion, item))}" title="Quitar del portal"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>` : ''}
        </div>`;
    }

    function pintarListas(seccion) {
        const panel = panelDe(seccion);
        const datos = estado[seccion];
        if (!panel || !datos) return;

        const porId = new Map(datos.disponibles.map((item) => [item.id, item]));
        const elegidos = datos.seleccionados.map((id) => porId.get(id)).filter(Boolean);
        const idsElegidos = new Set(elegidos.map((item) => item.id));
        const busqueda = datos.busqueda.trim().toLowerCase();

        const libres = datos.disponibles.filter((item) => {
            if (idsElegidos.has(item.id)) return false;
            if (!busqueda) return true;
            return `${tituloDe(seccion, item)} ${item.institucion || ''} ${item.distincion || ''}`.toLowerCase().includes(busqueda);
        });

        const textos = TEXTOS[seccion];
        const contenedorLibres = panel.querySelector('[data-pi-disponibles]');
        const contenedorElegidos = panel.querySelector('[data-pi-seleccion]');

        if (contenedorLibres) {
            contenedorLibres.innerHTML = libres.length
                ? libres.map((item) => htmlFilaDisponible(seccion, item)).join('')
                : `<p class="pi-vacio">${escaparHtml(busqueda ? 'Ningún resultado con esa búsqueda.' : `No quedan ${textos.plural} por agregar.`)}</p>`;
        }

        if (contenedorElegidos) {
            contenedorElegidos.innerHTML = elegidos.length
                ? elegidos.map((item, indice) => htmlFilaSeleccion(seccion, item, indice, elegidos.length)).join('')
                : `<p class="pi-vacio">${escaparHtml(textos.vacioManual)}</p>`;
        }

        const totalLibres = panel.querySelector('[data-pi-total-disponibles]');
        const totalElegidos = panel.querySelector('[data-pi-total-seleccion]');
        if (totalLibres) totalLibres.textContent = String(libres.length);
        if (totalElegidos) totalElegidos.textContent = String(elegidos.length);

        // Los combos se vuelven a pintar: se les aplica el estilo estándar del sistema.
        if (window.CustomSelect && typeof window.CustomSelect.refrescar === 'function') {
            window.CustomSelect.refrescar();
        }
    }

    function pintarSeccion(seccion) {
        const panel = panelDe(seccion);
        const datos = estado[seccion];
        if (!panel || !datos) return;

        const carga = panel.querySelector('[data-pi-carga]');
        if (carga) carga.classList.add('hidden');

        panel.querySelectorAll('[data-pi-modo]').forEach((boton) => {
            const activo = boton.dataset.piModo === datos.modo;
            boton.setAttribute('aria-pressed', activo ? 'true' : 'false');
            boton.classList.toggle('is-on', activo);
        });

        const panelAuto = panel.querySelector('[data-pi-auto]');
        const panelManual = panel.querySelector('[data-pi-manual]');
        if (panelAuto) panelAuto.classList.toggle('hidden', datos.modo !== 'automatico');
        if (panelManual) panelManual.classList.toggle('hidden', datos.modo !== 'manual');

        const cantidad = panel.querySelector('[data-pi-cantidad]');
        if (cantidad) cantidad.textContent = String(datos.cantidad);

        const menos = panel.querySelector('[data-pi-menos]');
        const mas = panel.querySelector('[data-pi-mas]');
        if (menos) menos.disabled = !PUEDE_EDITAR || datos.cantidad <= 1;
        if (mas) mas.disabled = !PUEDE_EDITAR || datos.cantidad >= datos.maximo;

        pintarVisibilidad(seccion);
        pintarListas(seccion);
        pintarVistaPrevia(seccion);
    }

    /** Aplica el estado que devuelve el servidor, sin perder la búsqueda que se estaba escribiendo. */
    function aplicarEstado(seccion, datosServidor) {
        const busqueda = estado[seccion] ? estado[seccion].busqueda : '';
        estado[seccion] = {
            activo: !!datosServidor.activo,
            modo: datosServidor.modo === 'manual' ? 'manual' : 'automatico',
            cantidad: Number(datosServidor.cantidad) || 3,
            maximo: Number(datosServidor.maximo) || 10,
            disponibles: Array.isArray(datosServidor.disponibles) ? datosServidor.disponibles : [],
            seleccionados: Array.isArray(datosServidor.seleccionados) ? datosServidor.seleccionados.map(Number) : [],
            busqueda,
        };
    }

    async function cargarSeccion(seccion) {
        try {
            const respuesta = await fetch(`${API}?action=obtener_seccion&seccion=${encodeURIComponent(seccion)}`, { credentials: 'same-origin' });
            const cuerpo = await respuesta.json();
            if (!respuesta.ok || !cuerpo.success) throw new Error(cuerpo.message || 'No se pudo cargar la sección.');

            aplicarEstado(seccion, cuerpo.data);

            if (SECCIONES_PUBLICACION.includes(seccion)) pintarSeccion(seccion);
            else pintarVisibilidad(seccion);
        } catch (error) {
            const panel = panelDe(seccion);
            const carga = panel && panel.querySelector('[data-pi-carga]');
            if (carga) {
                carga.textContent = 'No se pudo cargar esta sección. Recarga la página.';
                carga.classList.remove('hidden');
            }
            avisar('error', '¡Error!', error.message);
        }
    }

    /** Guarda modo, cantidad y selección. Los cambios seguidos se juntan en un solo guardado. */
    function programarGuardado(seccion) {
        window.clearTimeout(temporizadores[seccion]);
        temporizadores[seccion] = window.setTimeout(() => guardarSeccion(seccion), 300);
    }

    async function guardarSeccion(seccion) {
        if (!estado[seccion]) return;

        // Un guardado a la vez por sección: si hay uno en curso, este espera su turno.
        const turno = (guardados[seccion] || Promise.resolve()).then(async () => {
            // Se lee el estado en este momento (no al programar), para enviar lo último que eligió el usuario.
            const datos = estado[seccion];
            if (!datos) return;

            try {
                await llamarApi('guardar_seccion', {
                    seccion,
                    modo: datos.modo,
                    cantidad: datos.cantidad,
                    seleccionados: datos.seleccionados,
                });
                avisar('success', 'Cambios guardados', 'La página de inicio ya usa esta configuración.');
            } catch (error) {
                avisar('error', '¡Error!', error.message);
                await cargarSeccion(seccion); // vuelve a lo que realmente quedó guardado
            }
        });

        guardados[seccion] = turno;
        await turno;
    }

    function cambiarModo(seccion, modo) {
        const datos = estado[seccion];
        if (!datos || datos.modo === modo) return;

        datos.modo = modo;

        // Al pasar a selección manual sin nada elegido, se marcan las que hoy se ven (las más
        // recientes) para que el portal no cambie de golpe; después se ajustan a gusto.
        if (modo === 'manual' && !datos.seleccionados.some((id) => datos.disponibles.some((item) => item.id === id))) {
            datos.seleccionados = datos.disponibles.slice(0, datos.cantidad).map((item) => item.id);
            if (datos.seleccionados.length) {
                avisar('warning', 'Selección manual', `Se marcaron los ${datos.seleccionados.length} más recientes para que el portal no cambie. Ajusta la lista a tu gusto.`);
            }
        }

        pintarSeccion(seccion);
        programarGuardado(seccion);
    }

    function cambiarCantidad(seccion, delta) {
        const datos = estado[seccion];
        if (!datos) return;

        const nueva = Math.min(datos.maximo, Math.max(1, datos.cantidad + delta));
        if (nueva === datos.cantidad) return;

        datos.cantidad = nueva;
        pintarSeccion(seccion);
        programarGuardado(seccion);
    }

    function agregar(seccion, id) {
        const datos = estado[seccion];
        if (!datos || datos.seleccionados.includes(id)) return;

        // Igual que al activar un banner: lo recién agregado toma el lugar más alto (sale primero).
        datos.seleccionados = [id, ...datos.seleccionados];
        pintarSeccion(seccion);
        programarGuardado(seccion);
    }

    function quitar(seccion, id) {
        const datos = estado[seccion];
        if (!datos) return;

        datos.seleccionados = datos.seleccionados.filter((otro) => otro !== id);
        pintarSeccion(seccion);
        programarGuardado(seccion);
    }

    function moverALugar(seccion, id, lugar) {
        const datos = estado[seccion];
        if (!datos) return;

        const sinEste = datos.seleccionados.filter((otro) => otro !== id);
        const total = sinEste.length + 1;
        // Lugar N (el más alto) es el primero de la lista; lugar 1, el último.
        const posicion = Math.max(0, Math.min(total - Number(lugar), sinEste.length));
        sinEste.splice(posicion, 0, id);

        datos.seleccionados = sinEste;
        pintarSeccion(seccion);
        programarGuardado(seccion);
    }

    function enlazarSeccionPublicaciones(panel, seccion) {
        panel.querySelectorAll('[data-pi-modo]').forEach((boton) => {
            boton.addEventListener('click', () => cambiarModo(seccion, boton.dataset.piModo));
        });

        const menos = panel.querySelector('[data-pi-menos]');
        const mas = panel.querySelector('[data-pi-mas]');
        if (menos) menos.addEventListener('click', () => cambiarCantidad(seccion, -1));
        if (mas) mas.addEventListener('click', () => cambiarCantidad(seccion, 1));

        const buscador = panel.querySelector('[data-pi-buscar]');
        if (buscador) {
            buscador.addEventListener('input', () => {
                if (!estado[seccion]) return;
                estado[seccion].busqueda = buscador.value;
                pintarListas(seccion);
            });
        }

        panel.addEventListener('click', (evento) => {
            const botonAgregar = evento.target.closest('[data-pi-agregar]');
            if (botonAgregar) {
                agregar(seccion, Number(botonAgregar.dataset.piAgregar));
                return;
            }

            const botonQuitar = evento.target.closest('[data-pi-quitar]');
            if (botonQuitar) {
                quitar(seccion, Number(botonQuitar.dataset.piQuitar));
            }
        });

        panel.addEventListener('change', (evento) => {
            const combo = evento.target.closest('select[data-pi-lugar]');
            if (combo) {
                moverALugar(seccion, Number(combo.dataset.piLugar), Number(combo.value));
            }
        });
    }

    /* ───────────────────────── Inicio ───────────────────────── */
    function iniciar() {
        iniciarPestanas();

        const accesos = document.querySelector('[data-pi-seccion="accesos_rapidos"]');
        if (accesos) {
            enlazarVisibilidad(accesos, 'accesos_rapidos');
            cargarSeccion('accesos_rapidos');
        }

        SECCIONES_PUBLICACION.forEach((seccion) => {
            const panel = panelDe(seccion);
            if (!panel) return;

            enlazarVisibilidad(panel, seccion);
            enlazarSeccionPublicaciones(panel, seccion);
            cargarSeccion(seccion);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
