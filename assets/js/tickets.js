'use strict';

function cerrarMenus() {
    document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
        menu.classList.remove('is-open');
    });
}

function toggleTicketMenu(event, id) {
    event.stopPropagation();

    document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
        if (menu.id !== 'ticketMenu' + id) {
            menu.classList.remove('is-open');
        }
    });

    const menu = document.getElementById('ticketMenu' + id);
    if (menu) menu.classList.toggle('is-open');
}

function abrirModalDetalle(id) {
    const item = window.ticketsData.find(row => Number(row.id) === Number(id));
    if (!item) return;

    document.getElementById('detalleId').textContent = item.id || '-';
    document.getElementById('detalleCodigo').textContent = item.codigo || '-';
    document.getElementById('detalleUsuario').textContent = item.usuario ? `Usuario #${item.usuario}` : '-';
    document.getElementById('detalleCategoria').textContent = item.categoria || '-';
    document.getElementById('detalleAsunto').textContent = item.asunto || '-';
    document.getElementById('detalleEstado').textContent = item.estado || '-';
    document.getElementById('detalleFecha').textContent = item.fecha || '-';
    document.getElementById('detalleDescripcion').textContent = item.descripcion || 'Sin descripción.';
    document.getElementById('detalleArchivo').textContent = item.archivo || 'Sin archivo';

    document.getElementById('detalleTicketModal').hidden = false;
}

function cerrarModalDetalle() {
    document.getElementById('detalleTicketModal').hidden = true;
}

function abrirModalAccion(accion, id) {
    cerrarMenus();

    const modal = document.getElementById('accionTicketModal');
    const inputId = document.getElementById('accionTicketId');
    const inputAccion = document.getElementById('accionTicketTipo');
    const titulo = document.getElementById('accionTicketTitulo');
    const subtitulo = document.getElementById('accionTicketSubtitulo');
    const submit = document.getElementById('accionTicketSubmit');
    const observacion = document.getElementById('accionObservacion');
    const campoArea = document.getElementById('campoAreaDestino');

    inputId.value = id;
    inputAccion.value = accion;
    observacion.value = '';

    const textos = {
        aceptar: ['Aceptar ticket', 'El ticket pasará al estado Aceptado.', 'Aceptar'],
        observar: ['Observar ticket', 'El ticket pasará al estado Observado.', 'Guardar observación'],
        rechazar: ['Rechazar ticket', 'El ticket pasará al estado Rechazado.', 'Rechazar'],
        derivar: ['Derivar ticket', 'El ticket pasará al estado Derivado.', 'Derivar']
    };

    const data = textos[accion] || ['Gestionar ticket', 'Confirma la acción seleccionada.', 'Confirmar'];

    titulo.textContent = data[0];
    subtitulo.textContent = data[1];
    submit.textContent = data[2];

    campoArea.style.display = accion === 'derivar' ? 'block' : 'none';

    modal.hidden = false;
}

function cerrarModalAccion() {
    document.getElementById('accionTicketModal').hidden = true;
}

function confirmarEliminarTicketBtn(btn) {
    if (!btn) return;
    const id = btn.dataset.id;
    const codigo = btn.dataset.codigo || 'Ticket';
    confirmarEliminarTicket(id, codigo);
}

function confirmarEliminarTicket(id, codigo) {
    cerrarMenus();
    const modal = document.getElementById('eliminarTicketModal');
    const inputId = document.getElementById('eliminarTicId');
    const codigoEl = document.getElementById('eliminarCodigoTicket');

    if (!modal || !inputId || !codigoEl) return;

    inputId.value = id;
    codigoEl.textContent = '"' + codigo + '" (ID: ' + id + ')';
    modal.hidden = false;
}

function cerrarModalEliminarTicket() {
    const modal = document.getElementById('eliminarTicketModal');
    if (modal) modal.hidden = true;
}

function filtrarTickets() {
    const searchInput = document.getElementById('ticketsSearchInput');
    const estadoFilter = document.getElementById('estadoFilter');
    const categoriaFilter = document.getElementById('categoriaFilter');
    const count = document.getElementById('ticketsCount');

    const search = String(searchInput?.value || '').toLowerCase().trim();
    const estado = String(estadoFilter?.value || 'Todos').toLowerCase();
    const categoria = String(categoriaFilter?.value || 'Todas').toLowerCase();

    let visibles = 0;

    document.querySelectorAll('.ticket-row').forEach(row => {
        const rowSearch = String(row.dataset.search || '').toLowerCase();
        const rowEstado = String(row.dataset.estado || '').toLowerCase();
        const rowCategoria = String(row.dataset.categoria || '').toLowerCase();

        const matchSearch = search === '' || rowSearch.includes(search);
        const matchEstado = estado === 'todos' || rowEstado === estado;
        const matchCategoria = categoria === 'todas' || rowCategoria === categoria;

        const mostrar = matchSearch && matchEstado && matchCategoria;

        row.style.display = mostrar ? '' : 'none';

        if (mostrar) visibles++;
    });

    if (count) count.textContent = visibles;
}

document.getElementById('ticketsSearchInput')?.addEventListener('input', filtrarTickets);
document.getElementById('estadoFilter')?.addEventListener('change', filtrarTickets);
document.getElementById('categoriaFilter')?.addEventListener('change', filtrarTickets);

document.getElementById('limpiarFiltrosBtn')?.addEventListener('click', () => {
    document.getElementById('ticketsSearchInput').value = '';
    document.getElementById('estadoFilter').value = 'Todos';
    document.getElementById('categoriaFilter').value = 'Todas';
    filtrarTickets();
});

document.querySelectorAll('.ticket-stat-card').forEach(card => {
    card.addEventListener('click', () => {
        document.querySelectorAll('.ticket-stat-card').forEach(item => {
            item.classList.remove('is-active');
        });

        card.classList.add('is-active');

        const estado = card.dataset.estado || 'Todos';
        document.getElementById('estadoFilter').value = estado;
        filtrarTickets();
    });
});

document.addEventListener('click', cerrarMenus);

document.querySelectorAll('.modal-backdrop').forEach(modal => {
    modal.addEventListener('click', event => {
        if (event.target === modal) {
            modal.hidden = true;
        }
    });
});