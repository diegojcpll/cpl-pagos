/**
 * Envuelve cada <select data-cs-select> en un combo box visual propio
 * (ver assets/css/custom-select.css), para no depender del estilo
 * nativo del navegador/sistema operativo al desplegar las opciones.
 *
 * El <select> original NUNCA se quita del DOM: se oculta visualmente
 * (clase .cs-select__native) pero sigue siendo el que manda — se le
 * actualiza .value y se le dispara 'change' al elegir una opción, así
 * que el JS de filtrado/paginación de cada página (que ya escucha ese
 * evento) sigue funcionando exactamente igual, sin tocarlo.
 *
 * Opcional: <select data-cs-select data-cs-searchable> agrega arriba del
 * menú un buscador (por texto, sin importar mayúsculas ni tildes) para
 * listas largas como personas o cursos.
 */
(function () {
    function crearCombo(select) {
        if (select.dataset.csListo === '1') return;
        select.dataset.csListo = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'cs-select';

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'cs-select__trigger';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const texto = document.createElement('span');
        const flecha = document.createElement('i');
        flecha.className = 'fa-solid fa-chevron-down';
        flecha.setAttribute('aria-hidden', 'true');
        trigger.append(texto, flecha);

        const menu = document.createElement('div');
        menu.className = 'cs-select__menu';
        menu.setAttribute('role', 'listbox');
        // Referencia al <select> dueño: permite limpiar el menú si el <select> se elimina del DOM.
        menu._csSelect = select;

        // Buscador opcional (data-cs-searchable).
        const buscable = select.hasAttribute('data-cs-searchable');
        let cajaBuscar = null;
        let campoBuscar = null;
        let sinResultados = null;

        if (buscable) {
            cajaBuscar = document.createElement('div');
            cajaBuscar.className = 'cs-select__buscar';

            campoBuscar = document.createElement('input');
            campoBuscar.type = 'search';
            campoBuscar.placeholder = 'Escribe para buscar...';
            campoBuscar.setAttribute('aria-label', 'Buscar en la lista');
            campoBuscar.autocomplete = 'off';
            cajaBuscar.appendChild(campoBuscar);

            sinResultados = document.createElement('div');
            sinResultados.className = 'cs-select__vacio';
            sinResultados.textContent = 'Sin resultados';
            sinResultados.hidden = true;
        }

        const normalizar = (valor) => String(valor || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[̀-ͯ]/g, '');

        function filtrarOpciones() {
            if (!buscable) return;

            const consulta = normalizar(campoBuscar.value.trim());
            let visibles = 0;

            menu.querySelectorAll('.cs-select__option').forEach((item) => {
                const coincide = consulta === '' || normalizar(item.textContent).includes(consulta);
                item.hidden = !coincide;
                if (coincide) visibles += 1;
            });

            sinResultados.hidden = visibles !== 0;
        }

        function cerrar() {
            wrapper.classList.remove('is-open');
            // menu ya no es descendiente de wrapper (ver reparentado más
            // abajo): necesita su propia clase para mostrarse/ocultarse.
            menu.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
        }

        // Decide si el menú se abre hacia abajo (por defecto) o hacia
        // arriba: si no entra completo debajo del trigger pero sí hay
        // más espacio arriba, se voltea. Antes siempre abría hacia
        // abajo sin importar la posición, así que un <select> cerca
        // del final del formulario/modal empujaba scroll extra solo
        // para poder ver sus propias opciones.
        //
        // El menú vive en document.body (ver más abajo) con
        // position:fixed, así que aquí también se calculan sus
        // top/left/width en píxeles de viewport a partir del trigger --
        // un <select> dentro de un modal (cuyo cuerpo hace scroll con
        // overflow-y:auto) ya no queda recortado por ese overflow ni
        // tapado por el pie del modal.
        function posicionar() {
            const rectTrigger = trigger.getBoundingClientRect();
            const espacioAbajo = window.innerHeight - rectTrigger.bottom;
            const espacioArriba = rectTrigger.top;

            // El menú está en display:none mientras está cerrado, así
            // que no se puede medir su alto real todavía (scrollHeight
            // da 0). Se usa 260px -- su max-height en CSS, o sea lo más
            // que puede llegar a ocupar -- como referencia: es una
            // estimación a favor de la seguridad, nunca deja un menú
            // recortado por quedarse abajo por error.
            const ALTO_MAXIMO_MENU = 260;
            const entraAbajo = espacioAbajo >= ALTO_MAXIMO_MENU;
            const abrirHaciaArriba = !entraAbajo && espacioArriba > espacioAbajo;

            wrapper.classList.toggle('cs-select--up', abrirHaciaArriba);

            menu.style.left = `${rectTrigger.left}px`;
            menu.style.width = `${rectTrigger.width}px`;

            if (abrirHaciaArriba) {
                menu.style.top = 'auto';
                menu.style.bottom = `${window.innerHeight - rectTrigger.top + 6}px`;
            } else {
                menu.style.bottom = 'auto';
                menu.style.top = `${rectTrigger.bottom + 6}px`;
            }
        }

        function abrir() {
            if (wrapper.classList.contains('is-disabled')) return;
            wrapper.classList.add('is-open');
            menu.classList.add('is-open');
            posicionar();
            trigger.setAttribute('aria-expanded', 'true');

            if (buscable) {
                campoBuscar.value = '';
                filtrarOpciones();
                window.setTimeout(() => campoBuscar.focus(), 0);
            }
        }

        // Reconstruye las opciones visuales a partir de las <option>
        // reales. Se vuelve a llamar cada vez que el <select> cambia
        // (ver el MutationObserver más abajo) — algunas páginas, como
        // publicaciones.php, llenan sus <option> por AJAX después de
        // cargar la página.
        function sincronizarOpciones() {
            menu.innerHTML = '';
            if (buscable) menu.appendChild(cajaBuscar);
            Array.from(select.options).forEach((opcion) => {
                // Una opción con el atributo hidden no se ofrece (ej. Página de Inicio oculta el
                // acceso que ya eligió otro combo para no repetirlo).
                if (opcion.hidden) return;
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'cs-select__option';
                // .trim(): algunas páginas escriben las <option> en
                // varias líneas con sangría, y eso queda dentro de
                // textContent tal cual.
                item.textContent = opcion.textContent.trim();
                item.setAttribute('role', 'option');
                if (opcion.value === select.value) {
                    item.classList.add('is-active');
                }
                item.addEventListener('click', () => {
                    select.value = opcion.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    cerrar();
                    trigger.focus();
                });
                menu.appendChild(item);
            });
            if (buscable) {
                menu.appendChild(sinResultados);
                filtrarOpciones();
            }
            sincronizarTextoYEstado();
        }

        // Refleja en el trigger visual el valor/estado actual del
        // <select> real, sin importar quién lo haya cambiado (un click
        // en una opción del combo, o código de la página como
        // "Limpiar filtros" que hace select.value = '').
        function sincronizarTextoYEstado() {
            const opcionActual = select.options[select.selectedIndex];
            texto.textContent = opcionActual ? opcionActual.textContent.trim() : '';
            menu.querySelectorAll('.cs-select__option').forEach((item, indice) => {
                item.classList.toggle('is-active', select.options[indice] === opcionActual);
            });
            wrapper.classList.toggle('is-disabled', select.disabled);
        }

        trigger.addEventListener('click', () => {
            wrapper.classList.contains('is-open') ? cerrar() : abrir();
        });

        if (buscable) {
            campoBuscar.addEventListener('input', filtrarOpciones);
        }

        document.addEventListener('click', (evento) => {
            // menu vive en document.body (reparentado más abajo), no
            // dentro de wrapper -- hay que revisarlo aparte o un click
            // en una opción cerraría el combo antes de tiempo.
            if (!wrapper.contains(evento.target) && !menu.contains(evento.target)) cerrar();
        });

        document.addEventListener('keydown', (evento) => {
            if (evento.key === 'Escape') cerrar();
        });

        // El menú es position:fixed anclado en píxeles de viewport: si
        // el usuario hace scroll (de la página o de un contenedor
        // interno, como el cuerpo de un modal) o cambia el tamaño de la
        // ventana mientras está abierto, hay que recalcular su posición
        // para que siga pegado al trigger. { capture: true } es
        // necesario para enterarse también del scroll de contenedores
        // internos (no burbujea hasta document/window).
        document.addEventListener('scroll', () => {
            if (wrapper.classList.contains('is-open')) posicionar();
        }, true);

        window.addEventListener('resize', () => {
            if (wrapper.classList.contains('is-open')) posicionar();
        });

        // El <select> sigue siendo la fuente de verdad: si algo externo
        // lo cambia (no solo un click en el combo), el trigger visual
        // se actualiza igual.
        select.addEventListener('change', sincronizarTextoYEstado);

        // Ojo: asignar select.value = '' en JS (como hacen los botones
        // "Limpiar" de cada página) NO dispara 'change' por sí solo —
        // es el comportamiento normal del DOM, no un descuido de esas
        // páginas. Para no tener que tocar el JS de cada una,
        // interceptamos aquí el setter nativo de .value: así cualquier
        // asignación directa (presente o futura, en cualquier página)
        // sincroniza el combo visual sin que nadie tenga que acordarse.
        const descriptorNativo = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        Object.defineProperty(select, 'value', {
            configurable: true,
            get() {
                return descriptorNativo.get.call(select);
            },
            set(nuevoValor) {
                descriptorNativo.set.call(select, nuevoValor);
                sincronizarTextoYEstado();
            },
        });

        // Cubre el caso de opciones cargadas por AJAX después del load.
        new MutationObserver(sincronizarOpciones).observe(select, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['hidden'],
        });

        select.insertAdjacentElement('afterend', wrapper);
        wrapper.append(trigger);
        // menu se reparenta a document.body (no queda dentro de wrapper):
        // así, con position:fixed, nunca lo recorta el overflow de un
        // ancestro (ej. el cuerpo de un modal) ni queda tapado por algo
        // con más z-index que el propio wrapper.
        document.body.appendChild(menu);
        select.classList.add('cs-select__native');

        sincronizarOpciones();
    }

    function inicializar() {
        document.querySelectorAll('select[data-cs-select]').forEach(crearCombo);
    }

    // Para páginas que pintan sus <select data-cs-select> por JS (ej. las tarjetas de
    // Banners y accesos rápidos, que se vuelven a dibujar en cada cambio): después de
    // asignar el innerHTML se llama window.CustomSelect.refrescar() para estilizar los
    // nuevos y quitar los menús de los <select> que ya no existen.
    window.CustomSelect = {
        refrescar: function () {
            document.querySelectorAll('.cs-select__menu').forEach(function (menu) {
                if (menu._csSelect && !menu._csSelect.isConnected) {
                    menu.remove();
                }
            });
            inicializar();
        },
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializar);
    } else {
        inicializar();
    }

    // Navegación AJAX del sidebar (ver admin-ajax-nav.js): cada <select
    // data-cs-select> que trae la página nueva es un elemento recién creado
    // por el innerHTML de .admin-content, así que nunca tiene
    // dataset.csListo -- inicializar() de arriba solo corrió una vez, al
    // cargar la página real, y no vuelve a escanear por su cuenta. Sin
    // esto, los <select> de una página a la que se llega por AJAX se ven
    // como <select> nativos en vez del combo estilizado.
    //
    // Todo <select data-cs-select> del proyecto vive dentro de
    // .admin-content (nunca en el sidebar/topbar, que no se reemplazan), así
    // que su .cs-select__menu (reparentado a document.body, ver
    // crearCombo()) queda huérfano en cada navegación -- se limpian antes
    // de re-escanear para no acumular menús ocultos sin dueño.
    document.addEventListener('ajaxnav:contentswapped', function () {
        document.querySelectorAll('.cs-select__menu').forEach(function (menu) {
            menu.remove();
        });
        inicializar();
    });
})();
