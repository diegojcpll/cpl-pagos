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
            trigger.setAttribute('aria-expanded', 'false');
        }

        // Decide si el menú se abre hacia abajo (por defecto) o hacia
        // arriba: si no entra completo debajo del trigger pero sí hay
        // más espacio arriba, se voltea. Antes siempre abría hacia
        // abajo sin importar la posición, así que un <select> cerca
        // del final del formulario/modal empujaba scroll extra solo
        // para poder ver sus propias opciones.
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

            wrapper.classList.toggle(
                'cs-select--up',
                !entraAbajo && espacioArriba > espacioAbajo
            );
        }

        function abrir() {
            if (wrapper.classList.contains('is-disabled')) return;
            posicionar();
            wrapper.classList.add('is-open');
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
            if (!wrapper.contains(evento.target)) cerrar();
        });

        document.addEventListener('keydown', (evento) => {
            if (evento.key === 'Escape') cerrar();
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
        new MutationObserver(sincronizarOpciones).observe(select, { childList: true });

        select.insertAdjacentElement('afterend', wrapper);
        wrapper.append(trigger, menu);
        select.classList.add('cs-select__native');

        sincronizarOpciones();
    }

    function inicializar() {
        document.querySelectorAll('select[data-cs-select]').forEach(crearCombo);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializar);
    } else {
        inicializar();
    }
})();
