'use strict';

/*
|--------------------------------------------------------------------------
| Paginación de listados de mantenimiento
|--------------------------------------------------------------------------
| Mismo comportamiento y marcado que las tablas de Colegiatura:
|   - "Mostrar [5|10|15] por página" (5 por defecto), arriba y abajo,
|     siempre sincronizados;
|   - paginador  < 1 2 3 ... N >  con la página actual resaltada;
|   - resumen "Mostrando X a Y de Z registros".
| Reutilizable por cualquier página nueva que use maintenance-list-card.
|
| Uso:
|   const paginacion = MaintenancePagination.crear({
|       barraSuperiorId: 'paginacionXSuperior',
|       barraInferiorId: 'paginacionXInferior',
|       tamanoSuperiorId: 'registrosPorPaginaX',
|       tamanoInferiorId: 'registrosPorPaginaXInferior',
|       resumenId: 'resumenX',            // "Mostrando 1 a 5 de 12 registros"
|       totalId: 'totalX',                // "Se encontraron 12 asambleas."
|       singular: 'asamblea', plural: 'asambleas',
|       alRenderizar: (registrosDeLaPagina) => { ...pintar filas... }
|   });
|   paginacion.mostrar(listaFiltrada, totalSinFiltrar);
*/

(function () {
    const TAMANOS = [5, 10, 15];

    function crear(config) {
        const estado = {
            items: [],
            total: 0,
            pagina: 1,
            tamano: config.tamanoInicial || TAMANOS[0]
        };

        const barras = [config.barraSuperiorId, config.barraInferiorId]
            .map((id) => (id ? document.getElementById(id) : null))
            .filter(Boolean);

        const selectores = [config.tamanoSuperiorId, config.tamanoInferiorId]
            .map((id) => (id ? document.getElementById(id) : null))
            .filter(Boolean);

        const resumen = config.resumenId ? document.getElementById(config.resumenId) : null;
        const totalTexto = config.totalId ? document.getElementById(config.totalId) : null;

        function totalPaginas() {
            return Math.max(1, Math.ceil(estado.items.length / estado.tamano));
        }

        function paginasVisibles(total) {
            if (total <= 5) {
                return Array.from({ length: total }, (_, i) => i + 1);
            }

            if (estado.pagina <= 3) {
                return [1, 2, 3, '...', total];
            }

            if (estado.pagina >= total - 2) {
                return [1, '...', total - 2, total - 1, total];
            }

            return [1, '...', estado.pagina, '...', total];
        }

        function htmlPaginador(total) {
            const botones = paginasVisibles(total).map((pagina) => {
                if (pagina === '...') {
                    return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
                }

                const activa = pagina === estado.pagina;

                return `<button type="button" class="maintenance-pagination__button${activa ? ' is-active' : ''}"`
                    + ` data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}"`
                    + `${activa ? ' aria-current="page"' : ''}>${pagina}</button>`;
            }).join('');

            return `<button type="button" class="maintenance-pagination__button" data-pagination-page="${estado.pagina - 1}"`
                + ` aria-label="Página anterior" title="Página anterior"${estado.pagina <= 1 ? ' disabled' : ''}>`
                + '<i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>'
                + botones
                + `<button type="button" class="maintenance-pagination__button" data-pagination-page="${estado.pagina + 1}"`
                + ` aria-label="Página siguiente" title="Página siguiente"${estado.pagina >= total ? ' disabled' : ''}>`
                + '<i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>';
        }

        function actualizarTextos() {
            const filtrados = estado.items.length;

            if (totalTexto) {
                totalTexto.textContent = filtrados === 1
                    ? `Se encontró 1 ${config.singular}.`
                    : `Se encontraron ${filtrados} ${config.plural}.`;
            }

            if (!resumen) {
                return;
            }

            if (filtrados === 0) {
                resumen.textContent = `Mostrando 0 de ${estado.total} registros`;
                return;
            }

            const inicio = (estado.pagina - 1) * estado.tamano + 1;
            const fin = Math.min(estado.pagina * estado.tamano, filtrados);

            resumen.textContent = `Mostrando ${inicio} a ${fin} de ${filtrados} registros`;
        }

        function renderizar() {
            const paginas = totalPaginas();

            if (estado.pagina > paginas) {
                estado.pagina = paginas;
            }

            const inicio = (estado.pagina - 1) * estado.tamano;

            config.alRenderizar(estado.items.slice(inicio, inicio + estado.tamano));
            actualizarTextos();

            const html = htmlPaginador(paginas);

            barras.forEach((barra) => {
                barra.innerHTML = html;
                barra.style.display = 'flex';
            });
        }

        function cambiarTamano(evento) {
            const valor = Number(evento.target.value);

            if (!TAMANOS.includes(valor) || valor === estado.tamano) {
                return;
            }

            estado.tamano = valor;
            estado.pagina = 1;

            // Mantiene sincronizados el selector de arriba y el de abajo.
            selectores.forEach((selector) => {
                if (selector !== evento.target && Number(selector.value) !== valor) {
                    selector.value = String(valor); // custom-select.js refresca el combo visual
                }
            });

            renderizar();
        }

        selectores.forEach((selector) => {
            selector.value = String(estado.tamano);
            selector.addEventListener('change', cambiarTamano);
        });

        document.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-pagination-page]');

            if (!boton || boton.disabled || !barras.some((barra) => barra.contains(boton))) {
                return;
            }

            const pagina = Number(boton.dataset.paginationPage);

            if (pagina < 1 || pagina > totalPaginas() || pagina === estado.pagina) {
                return;
            }

            estado.pagina = pagina;
            renderizar();

            document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        return {
            /** Muestra una lista ya filtrada; con reiniciar=true vuelve a la página 1. */
            mostrar(items, totalSinFiltrar, reiniciar = false) {
                estado.items = items;
                estado.total = totalSinFiltrar ?? items.length;

                if (reiniciar) {
                    estado.pagina = 1;
                }

                renderizar();
            }
        };
    }

    window.MaintenancePagination = { crear };
})();
