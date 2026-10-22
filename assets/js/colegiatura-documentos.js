/* Un campo de archivo por requisito en el formulario público de colegiatura (y en la página de reenvío
   de un documento observado). Cada requisito es un bloque .doc-slot con su <input type="file">.

   Qué hace:
   - Elegir o arrastrar archivos a cada requisito, con vista previa de las imágenes y botón «Quitar».
   - Revisa en pantalla tipo (PDF/JPG/PNG), peso y cantidad. El servidor vuelve a revisarlo todo.
   - Oculta los requisitos que no aplican según la nacionalidad (DNI y Certificado Único Laboral solo
     para peruanos; los de transitorios solo para extranjeros) y los deja fuera del envío.
   - Envía el formulario por fetch para no perder lo ya llenado cuando el servidor rechaza algo.

   El servidor es quien decide de verdad: aquí solo se ayuda a quien llena el formulario. */
(function () {
    'use strict';

    var MAX_BYTES = 10 * 1024 * 1024;
    var EXTENSIONES = ['pdf', 'jpg', 'jpeg', 'png'];
    var slots = [];

    function extension(nombre) {
        var i = nombre.lastIndexOf('.');
        return i < 0 ? '' : nombre.slice(i + 1).toLowerCase();
    }

    function peso(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function crear(tag, clases, texto) {
        var el = document.createElement(tag);
        if (clases) el.className = clases;
        if (texto !== undefined) el.textContent = texto;
        return el;
    }

    function Slot(el) {
        this.el = el;
        this.input = el.querySelector('.doc-input');
        this.lista = el.querySelector('.doc-lista');
        this.error = el.querySelector('.doc-error');
        this.pick = el.querySelector('.doc-pick');
        this.pickTexto = el.querySelector('.doc-pick-texto');
        this.max = parseInt(el.dataset.max, 10) || 1;
        this.soloImagen = el.dataset.soloImagen === '1';
        this.soloPeruanos = el.dataset.soloPeruanos === '1';
        this.transitorio = el.dataset.transitorio === '1';
        this.archivos = [];
        this.vistas = [];

        var self = this;
        this.pick.addEventListener('click', function () { self.input.click(); });
        this.input.addEventListener('change', function () { self.agregar(self.input.files); });

        ['dragenter', 'dragover'].forEach(function (nombre) {
            el.addEventListener(nombre, function (e) { e.preventDefault(); el.classList.add('bg-blue-50'); });
        });
        ['dragleave', 'drop'].forEach(function (nombre) {
            el.addEventListener(nombre, function (e) { e.preventDefault(); el.classList.remove('bg-blue-50'); });
        });
        el.addEventListener('drop', function (e) { self.agregar(e.dataTransfer.files); });
        this.lista.addEventListener('click', function (e) {
            var boton = e.target.closest('.doc-quitar');
            if (boton) self.quitar(parseInt(boton.dataset.i, 10));
        });
    }

    Slot.prototype.oculto = function () {
        return this.el.classList.contains('hidden');
    };

    Slot.prototype.mostrarError = function (texto) {
        this.error.textContent = texto;
        this.error.classList.remove('hidden');
        this.el.classList.remove('border-gray-300', 'border-green-500');
        this.el.classList.add('border-red-500');
    };

    Slot.prototype.limpiarError = function () {
        this.error.textContent = '';
        this.error.classList.add('hidden');
        this.el.classList.remove('border-red-500');
        this.el.classList.toggle('border-green-500', this.archivos.length > 0);
        this.el.classList.toggle('border-gray-300', this.archivos.length === 0);
    };

    Slot.prototype.agregar = function (lista) {
        var self = this;
        var rechazos = [];

        Array.prototype.forEach.call(lista, function (archivo) {
            var ext = extension(archivo.name);

            if (EXTENSIONES.indexOf(ext) === -1 || (self.soloImagen && ext === 'pdf')) {
                rechazos.push('«' + archivo.name + '»: ' + (self.soloImagen ? 'solo imágenes JPG o PNG.' : 'solo PDF, JPG o PNG.'));
                return;
            }
            if (archivo.size > MAX_BYTES) {
                rechazos.push('«' + archivo.name + '»: pesa más de ' + peso(MAX_BYTES) + '.');
                return;
            }
            if (self.archivos.some(function (a) { return a.name === archivo.name && a.size === archivo.size; })) {
                return;
            }
            if (self.max === 1) {
                self.archivos = [archivo];
            } else if (self.archivos.length >= self.max) {
                rechazos.push('Ya adjuntaste el máximo de ' + self.max + ' archivos.');
            } else {
                self.archivos.push(archivo);
            }
        });

        this.sincronizar();
        this.pintar();

        if (rechazos.length) {
            this.mostrarError(rechazos.join(' '));
        } else {
            this.limpiarError();
        }
    };

    Slot.prototype.quitar = function (i) {
        this.archivos.splice(i, 1);
        this.sincronizar();
        this.pintar();
        this.limpiarError();
    };

    /** Deja en el <input> solo los archivos aceptados, para que viajen con el formulario. */
    Slot.prototype.sincronizar = function () {
        var transferencia = new DataTransfer();
        this.archivos.forEach(function (a) { transferencia.items.add(a); });
        this.input.files = transferencia.files;
    };

    Slot.prototype.pintar = function () {
        var self = this;

        this.vistas.forEach(function (url) { URL.revokeObjectURL(url); });
        this.vistas = [];
        this.lista.textContent = '';

        this.archivos.forEach(function (archivo, i) {
            var fila = crear('li', 'flex items-center gap-3 rounded-[10px] border border-gray-200 bg-gray-50 px-3 py-2');
            var ext = extension(archivo.name);

            if (ext !== 'pdf') {
                var url = URL.createObjectURL(archivo);
                self.vistas.push(url);
                var img = crear('img', 'w-10 h-10 rounded-[6px] object-cover shrink-0');
                img.src = url;
                img.alt = '';
                fila.appendChild(img);
            } else {
                fila.appendChild(crear('span', 'w-10 h-10 rounded-[6px] bg-[#DCE36F] text-black text-[10px] font-bold flex items-center justify-center shrink-0', 'PDF'));
            }

            var texto = crear('div', 'min-w-0 flex-1');
            var nombre = crear('p', 'truncate text-[12px] font-medium text-black', archivo.name);
            nombre.title = archivo.name;
            texto.appendChild(nombre);
            texto.appendChild(crear('p', 'text-[11px] text-gray-500', peso(archivo.size)));
            fila.appendChild(texto);

            var quitar = crear('button', 'doc-quitar text-[12px] font-semibold text-red-600 hover:underline cursor-pointer', 'Quitar');
            quitar.type = 'button';
            quitar.dataset.i = String(i);
            fila.appendChild(quitar);

            self.lista.appendChild(fila);
        });

        if (this.pickTexto) {
            this.pickTexto.textContent = this.archivos.length
                ? (this.max === 1 ? 'Cambiar' : 'Agregar')
                : (this.max === 1 ? 'Seleccionar' : 'Agregar');
        }
    };

    function iniciar(raiz) {
        slots = [];
        Array.prototype.forEach.call((raiz || document).querySelectorAll('.doc-slot'), function (el) {
            slots.push(new Slot(el));
        });

        var nacionalidad = document.querySelector('select[name="nacionalidad"]');
        if (nacionalidad) {
            nacionalidad.addEventListener('change', aplicarNacionalidad);
        }
        aplicarNacionalidad();
    }

    /** Muestra u oculta los requisitos según la nacionalidad elegida. Los ocultos no se envían. */
    function aplicarNacionalidad() {
        var select = document.querySelector('select[name="nacionalidad"]');
        if (!select) return;

        var valor = (select.value || '').trim();
        var extranjero = valor !== '' && valor !== (window.CPL_NAC_PERU || 'Perú');

        slots.forEach(function (s) {
            var oculto = (s.soloPeruanos && extranjero) || (s.transitorio && !extranjero);
            s.el.classList.toggle('hidden', oculto);
            s.input.disabled = oculto;
        });
    }

    /** true si todos los requisitos visibles tienen archivo; si no, marca los que faltan. */
    function validar() {
        var primero = null;

        slots.forEach(function (s) {
            if (s.oculto() || s.archivos.length > 0) return;
            s.mostrarError('Adjunta este documento.');
            if (!primero) primero = s.el;
        });

        if (primero) {
            primero.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        return primero === null;
    }

    function mostrarModal(id, visible) {
        var modal = document.getElementById(id);
        if (modal) modal.classList.toggle('hidden', !visible);
    }

    function avisoPorDefecto(titulo, mensaje) {
        var t = document.getElementById('tituloModalLimite');
        var m = document.getElementById('textoModalLimite');
        if (!t || !m) {
            window.alert(mensaje);
            return;
        }
        t.textContent = titulo;
        m.textContent = mensaje;
        m.classList.add('whitespace-pre-line');
        mostrarModal('modalLimiteTamano', true);
    }

    window.cerrarModalLimite = function () { mostrarModal('modalLimiteTamano', false); };

    /**
     * Envía el formulario por fetch. opciones (todas opcionales):
     *   cargando(bool), alExito(json), alError(mensaje).
     */
    function enviar(formulario, opciones) {
        var op = opciones || {};
        var cargando = op.cargando || function (si) { mostrarModal('loading-modal', si); };
        var alError = op.alError || function (mensaje) { avisoPorDefecto('No se pudo enviar', mensaje); };
        var alExito = op.alExito || function (json) {
            var texto = document.querySelector('#success-modal p');
            if (texto) {
                texto.textContent = 'Tu solicitud fue registrada' + (json.expediente ? ' con el N.° de expediente ' + json.expediente : '') + '. Te enviamos un correo de confirmación.';
            }
            var aceptar = document.getElementById('btn-success');
            if (aceptar) {
                aceptar.onclick = function () { window.location.href = window.location.pathname; };
            }
            mostrarModal('success-modal', true);
        };

        cargando(true);

        return fetch(formulario.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: new FormData(formulario),
            headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' },
            credentials: 'same-origin'
        }).then(function (respuesta) {
            return respuesta.text().then(function (texto) {
                var json = null;
                try { json = JSON.parse(texto); } catch (e) { /* respuesta que no es JSON */ }
                return { http: respuesta.status, json: json };
            });
        }).then(function (r) {
            cargando(false);
            if (r.json && r.json.ok) {
                alExito(r.json);
            } else if (r.json && r.json.error) {
                alError(r.json.error);
            } else if (r.http === 413) {
                alError('Lo que intentas subir pesa demasiado para el servidor. Reduce el tamaño de los archivos e inténtalo de nuevo.');
            } else {
                alError('No se pudo enviar. Revisa tu conexión e inténtalo de nuevo.');
            }
        }).catch(function () {
            cargando(false);
            alError('No se pudo enviar. Revisa tu conexión e inténtalo de nuevo.');
        });
    }

    window.cplDocumentos = { iniciar: iniciar, validar: validar, enviar: enviar, aplicarNacionalidad: aplicarNacionalidad };

    document.addEventListener('DOMContentLoaded', function () {
        if (document.querySelector('.doc-slot')) iniciar(document);
    });
})();
