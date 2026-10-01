<!-- Diálogo de confirmación/alerta del portal colegiado -->
<!-- Reemplaza confirm()/alert() nativos del navegador (feos, sin marca) por un -->
<!-- modal propio, reutilizando .modal-overlay/.modal-content ya definidos en -->
<!-- colegiado_head.php. window.cplConfirm()/cplAlert() devuelven una Promise, -->
<!-- así que se usan igual que confirm()/alert() pero con await. -->
<div id="cplDialogOverlay" class="modal-overlay">
    <div class="modal-content !p-7 max-w-[420px] w-[min(100%,420px)] text-center">
        <div id="cplDialogIcon" class="w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-4 text-[22px]">
            <i class="fa-solid"></i>
        </div>
        <h3 id="cplDialogTitulo" class="text-[18px] font-[800] text-slate-900 mb-2"></h3>
        <p id="cplDialogMensaje" class="text-[14px] text-slate-600 leading-relaxed whitespace-pre-line mb-6"></p>
        <div id="cplDialogAcciones" class="flex gap-2 justify-center"></div>
    </div>
</div>
<script>
(function () {
    const TIPOS = {
        info:    { icon: 'fa-circle-info',       box: 'bg-sky-50 text-sky-500' },
        success: { icon: 'fa-circle-check',      box: 'bg-green-50 text-green-500' },
        error:   { icon: 'fa-circle-exclamation', box: 'bg-red-50 text-[#ED1925]' },
        warning: { icon: 'fa-triangle-exclamation', box: 'bg-amber-50 text-amber-500' },
    };

    function render(mensaje, { titulo = '', tipo = 'info' } = {}) {
        const overlay = document.getElementById('cplDialogOverlay');
        const iconBox = document.getElementById('cplDialogIcon');
        const iconEl = iconBox.querySelector('i');
        const tituloEl = document.getElementById('cplDialogTitulo');
        const mensajeEl = document.getElementById('cplDialogMensaje');
        const cfg = TIPOS[tipo] || TIPOS.info;

        iconBox.className = 'w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-4 text-[22px] ' + cfg.box;
        iconEl.className = 'fa-solid ' + cfg.icon;
        tituloEl.textContent = titulo;
        tituloEl.classList.toggle('hidden', !titulo);
        mensajeEl.textContent = mensaje;

        overlay.style.display = 'grid';
        return overlay;
    }

    function cerrar() {
        document.getElementById('cplDialogOverlay').style.display = 'none';
    }

    window.cplAlert = function (mensaje, opciones = {}) {
        return new Promise((resolve) => {
            render(mensaje, opciones);
            const acciones = document.getElementById('cplDialogAcciones');
            acciones.innerHTML = '';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn-primario w-full';
            btn.textContent = opciones.textoAceptar || 'Entendido';
            btn.onclick = () => { cerrar(); resolve(); };
            acciones.appendChild(btn);
            btn.focus();
        });
    };

    window.cplConfirm = function (mensaje, opciones = {}) {
        return new Promise((resolve) => {
            render(mensaje, { tipo: 'warning', ...opciones });
            const acciones = document.getElementById('cplDialogAcciones');
            acciones.innerHTML = '';

            const btnCancelar = document.createElement('button');
            btnCancelar.type = 'button';
            btnCancelar.className = 'btn-secundario flex-1';
            btnCancelar.textContent = opciones.textoCancelar || 'Cancelar';
            btnCancelar.onclick = () => { cerrar(); resolve(false); };

            const btnAceptar = document.createElement('button');
            btnAceptar.type = 'button';
            btnAceptar.className = 'btn-primario flex-1';
            btnAceptar.textContent = opciones.textoAceptar || 'Aceptar';
            btnAceptar.onclick = () => { cerrar(); resolve(true); };

            acciones.appendChild(btnCancelar);
            acciones.appendChild(btnAceptar);
            btnAceptar.focus();
        });
    };
})();
</script>
