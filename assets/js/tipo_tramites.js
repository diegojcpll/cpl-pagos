'use strict';

function abrirModalCrear() {
    const form = document.getElementById('tipoTramiteForm');

    if (!form) return;

    form.reset();

    document.getElementById('formAccion').value = 'crear';
    document.getElementById('titId').value = '';
    document.getElementById('titMonto').value = '0.00';
    document.getElementById('titActivo').checked = true;
    document.getElementById('titEstado').checked = true;
    document.getElementById('modalTitulo').textContent = 'Nuevo tipo de trámite';
    document.getElementById('submitBtn').textContent = 'Guardar';
    document.getElementById('tipoTramiteModal').hidden = false;
}

function abrirModalEditar(tipo) {
    if (!tipo) return;

    document.getElementById('formAccion').value = 'actualizar';
    document.getElementById('titId').value = tipo.tit_id || '';
    document.getElementById('titGrupo').value = tipo.tit_grupo || '';
    document.getElementById('titNombre').value = tipo.tit_nombre || '';
    document.getElementById('titMonto').value = tipo.tit_monto || '0.00';
    document.getElementById('titActivo').checked = Number(tipo.tit_activo) === 1;
    document.getElementById('titEstado').checked = Number(tipo.tit_estado) === 1;
    document.getElementById('modalTitulo').textContent = 'Editar tipo de trámite';
    document.getElementById('submitBtn').textContent = 'Actualizar';
    document.getElementById('tipoTramiteModal').hidden = false;
}

function cerrarModal() {
    const modal = document.getElementById('tipoTramiteModal');

    if (modal) {
        modal.hidden = true;
    }
}

function normalizarTexto(texto) {
    return String(texto || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();
}

function aplicarFiltros() {
    const buscarInput = document.getElementById('buscarTipoInput');
    const estadoSelect = document.getElementById('estadoTipoFilter');
    const contador = document.getElementById('tiposCount');

    const busqueda = normalizarTexto(buscarInput?.value || '');
    const estado = estadoSelect?.value || 'Todos';

    let visibles = 0;

    document.querySelectorAll('.tipo-row').forEach(row => {
        const texto = normalizarTexto(row.dataset.search || '');
        const estadoRow = row.dataset.estado || '';

        const visible =
            (busqueda === '' || texto.includes(busqueda)) &&
            (estado === 'Todos' || estado === estadoRow);

        row.style.display = visible ? '' : 'none';

        if (visible) {
            visibles++;
        }
    });

    if (contador) {
        contador.textContent = visibles;
    }
}

function limpiarFiltros() {
    const buscarInput = document.getElementById('buscarTipoInput');
    const estadoSelect = document.getElementById('estadoTipoFilter');

    if (buscarInput) buscarInput.value = '';
    if (estadoSelect) estadoSelect.value = 'Todos';

    aplicarFiltros();
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('buscarTipoInput')?.addEventListener('input', aplicarFiltros);
    document.getElementById('estadoTipoFilter')?.addEventListener('change', aplicarFiltros);

    document.getElementById('tipoTramiteModal')?.addEventListener('click', event => {
        if (event.target.id === 'tipoTramiteModal') {
            cerrarModal();
        }
    });

    aplicarFiltros();
});

window.abrirModalCrear = abrirModalCrear;
window.abrirModalEditar = abrirModalEditar;
window.cerrarModal = cerrarModal;
window.limpiarFiltros = limpiarFiltros;