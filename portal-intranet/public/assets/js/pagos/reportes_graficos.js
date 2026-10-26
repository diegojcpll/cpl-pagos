/*
|--------------------------------------------------------------------------
| Reportes gráficos de Pagos (portal-admin/pagos/reportes_graficos.php)
|--------------------------------------------------------------------------
|
| Cada pantalla tiene un reporte (gráfico arriba, tabla abajo). Los datos
| vienen de api/reportes_graficos.php: primero los catálogos de los filtros
| (cajeros, formas de pago, tipos de comprobante...) y luego las filas del
| año elegido. La agrupación por día / semana / mes y los filtros se
| resuelven aquí, sin volver a consultar al servidor mientras no cambie
| el año (o la fecha de corte, en Morosidad).
*/
(function () {
    'use strict';

    /* =====================================================================
       Constantes y utilidades
       ===================================================================== */
    var ROJO = '#B80201', ROJO_CLARO = '#F24B55', ROSA = '#F7A8AC', GRIS = '#686868', GRIS_CLARO = '#C9C9C9',
        AMARILLO = '#F2A900', VERDE = '#16A34A', AZUL = '#0E7490';
    var PALETA = [ROJO, ROJO_CLARO, GRIS, GRIS_CLARO, ROSA, AMARILLO, AZUL, VERDE, '#7A0100', '#A3A3A3'];
    var MESES_LARGO = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    var MESES_CORTO = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];
    var DIAS_CORTO = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    var API = (window.basePath || '') + '/api/pagos/reportes_graficos';

    /* Se completan con lo que devuelve la acción "catalogos". */
    var HOY = '', ANIO_INICIO = 0, ANIO_FIN = 0;
    var CAT = { cajeros: [], formas: [], conceptos: [], tipos_comprobante: [], estados_habilitacion: [], mora: {} };
    var nombreDe = function (lista, id) {
        for (var i = 0; i < lista.length; i++) if (lista[i].id === String(id)) return lista[i].nombre;
        return '';
    };
    var colorDe = function (i) { return PALETA[i % PALETA.length]; };

    var soles = function (n) {
        return 'S/ ' + Number(n).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    var badge = function (texto, tipo) { return '<span class="status-badge status-badge--' + tipo + '">' + texto + '</span>'; };
    var escapar = function (t) {
        return String(t === null || t === undefined ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    };
    var iso = function (f) {
        return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
    };
    var desdeIso = function (t) { var p = t.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); };
    var sumarDias = function (f, n) { var x = new Date(f); x.setDate(x.getDate() + n); return x; };
    var ddmm = function (f) { return String(f.getDate()).padStart(2, '0') + '/' + String(f.getMonth() + 1).padStart(2, '0'); };
    var ddmmaaaa = function (f) { return ddmm(f) + '/' + f.getFullYear(); };
    var diasEntre = function (a, b) { return Math.round((desdeIso(b) - desdeIso(a)) / 86400000); };
    var normalizar = function (t) { return String(t).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
    var lunesDe = function (fechaIso) { var f = desdeIso(fechaIso); return iso(sumarDias(f, -((f.getDay() + 6) % 7))); };
    var claveDe = function (fechaIso, tipo) {
        return tipo === 'dia' ? fechaIso : tipo === 'mes' ? fechaIso.slice(0, 7) : tipo === 'anio' ? fechaIso.slice(0, 4) : lunesDe(fechaIso);
    };
    var $ = function (id) { return document.getElementById(id); };

    if (window.Chart) {
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#4C4C4C';
        Chart.defaults.plugins.legend.labels.boxWidth = 12;
        Chart.defaults.plugins.legend.labels.boxHeight = 12;
        Chart.defaults.maintainAspectRatio = false;
    }

    /* =====================================================================
       Componentes comunes: formato, gráficos, tablas, scroll y exportación
       ===================================================================== */
    var num = function (n) { return Number(n).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var entero = function (n) { return Number(n).toLocaleString('es-PE'); };
    var graficos = {};
    var dibujar = function (id, config) {
        if (!window.Chart) return;
        if (graficos[id]) graficos[id].destroy();
        graficos[id] = new Chart($(id), config);
    };
    var borrarGrafico = function (id) { if (graficos[id]) { graficos[id].destroy(); delete graficos[id]; } };
    /* der: índices de las columnas numéricas (alineadas a la derecha). */
    var tabla = function (id, cabeceras, filas, pie, vacio, der) {
        der = der || [];
        var clase = function (i) { return der.indexOf(i) >= 0 ? ' class="rg-der"' : ''; };
        var html = '<thead><tr>' + cabeceras.map(function (h, i) { return '<th scope="col"' + clase(i) + '>' + h + '</th>'; }).join('') + '</tr></thead><tbody>';
        if (!filas.length) {
            html += '<tr><td colspan="' + cabeceras.length + '" class="maintenance-table-empty"><i class="fa-solid fa-inbox" aria-hidden="true"></i><span>' + (vacio || 'Sin datos para los filtros elegidos.') + '</span></td></tr>';
        }
        filas.forEach(function (f) { html += '<tr>' + f.map(function (c, i) { return '<td' + clase(i) + '>' + c + '</td>'; }).join('') + '</tr>'; });
        html += '</tbody>';
        if (pie && filas.length) html += '<tfoot><tr>' + pie.map(function (c, i) { return '<td' + clase(i) + '>' + c + '</td>'; }).join('') + '</tr></tfoot>';
        $(id).innerHTML = html;
    };
    var setTotal = function (n, texto) { $('t' + n).textContent = texto; };
    var vacio = function (t) { return '<span class="rg-vacio">' + t + '</span>'; };
    var ejeSoles = { ticks: { callback: function (v) { return 'S/ ' + v.toLocaleString('es-PE'); } }, grid: { color: '#EFEFEF' } };
    var EJE_X = { grid: { display: false }, ticks: { autoSkip: true, maxRotation: 0, maxTicksLimit: 12 } };

    var FILAS_VISIBLES = 7;
    var limitarFilas = function (n, total, unidad) {
        var wrap = $('wrap' + n), hint = $('hint' + n);
        wrap.scrollTop = 0;
        if (total <= FILAS_VISIBLES || $('det' + n).hidden) {
            wrap.style.maxHeight = '';
            wrap.classList.remove('rg-table--scroll');
            hint.hidden = true;
            return;
        }
        var t = $('tb' + n), filas = t.querySelectorAll('tbody tr');
        var alto = t.tHead.offsetHeight + (t.tFoot ? t.tFoot.offsetHeight : 0);
        for (var i = 0; i < FILAS_VISIBLES; i++) alto += filas[i].offsetHeight;
        wrap.style.maxHeight = (alto + 2) + 'px';
        wrap.classList.add('rg-table--scroll');
        hint.querySelector('span').textContent = 'Mostrando ' + FILAS_VISIBLES + ' de ' + total + ' ' + unidad + '. Desliza dentro de la tabla para ver los siguientes.';
        hint.hidden = false;
    };

    var filasCsv = function (card) {
        var filas = ['"' + card.querySelector('h2').textContent.trim() + '"'];
        var filtros = [];
        card.querySelectorAll('.rg-toolbar .maintenance-filter').forEach(function (f) {
            var etiqueta = f.querySelector('label'), campo = f.querySelector('select, input:not(.rg-fecha__nativo)');
            if (!etiqueta || !campo || campo.value === '') return;
            var valor = campo.tagName === 'SELECT' ? campo.options[campo.selectedIndex].text : campo.value;
            filtros.push(etiqueta.textContent.trim() + ': ' + valor);
        });
        card.querySelectorAll('.rg-check input:checked').forEach(function (c) { filtros.push(c.parentNode.textContent.trim()); });
        if (filtros.length) filas.push('"' + filtros.join(' | ').replace(/"/g, '""') + '"');
        card.querySelectorAll('table tr').forEach(function (tr) {
            filas.push(Array.prototype.map.call(tr.children, function (td) {
                return '"' + td.textContent.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"';
            }).join(';'));
        });
        return filas;
    };
    var descargarCsv = function (lineas, nombre) {
        var blob = new Blob(['﻿' + lineas.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = nombre;
        document.body.appendChild(a);
        a.click();
        a.remove();
    };

    /* Exportación a Excel (.xlsx): se envía lo que se ve en la tabla (ya filtrado) y el servidor arma el libro. */
    var exportarExcel = function (card, n) {
        var filtros = [];
        card.querySelectorAll('.rg-toolbar .maintenance-filter').forEach(function (f) {
            var etiqueta = f.querySelector('label'), campo = f.querySelector('select, input:not(.rg-fecha__nativo)');
            if (!etiqueta || !campo || campo.value === '') return;
            var valor = campo.tagName === 'SELECT' ? campo.options[campo.selectedIndex].text : campo.value;
            filtros.push(etiqueta.textContent.trim() + ': ' + valor);
        });
        card.querySelectorAll('.rg-check input:checked').forEach(function (c) { filtros.push(c.parentNode.textContent.trim()); });

        var filas = [];
        card.querySelectorAll('table tr').forEach(function (tr) {
            filas.push(Array.prototype.map.call(tr.children, function (td) { return td.textContent.replace(/\s+/g, ' ').trim(); }));
        });

        return fetch((window.basePath || '') + '/reportes_graficos/exportar', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/octet-stream' },
            body: JSON.stringify({ reporte: n, titulo: card.querySelector('h2').textContent.trim(), filtros: filtros.join(' | '), filas: filas })
        }).then(function (r) {
            if (!r.ok) throw new Error('No se pudo generar el archivo de Excel.');
            return r.blob();
        }).then(function (blob) {
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'reporte_' + n + '_pagos_cpl.xlsx';
            document.body.appendChild(a);
            a.click();
            a.remove();
        }).catch(function (e) {
            if (typeof window.cplAvisar === 'function') window.cplAvisar({ titulo: 'No se pudo exportar', mensaje: e.message });
            else window.alert(e.message);
        });
    };
    /* Casillas "Gráfico" y "Detalle": nunca pueden quedar las dos desmarcadas. */
    var iniciarVistas = function (n, render) {
        var g = $('v' + n + 'Grafico'), d = $('v' + n + 'Detalle');
        var aplicar = function () {
            $('graf' + n).hidden = !g.checked;
            $('det' + n).hidden = !d.checked;
            $('body' + n).classList.toggle('rg-body--una', !(g.checked && d.checked));
            g.disabled = g.checked && !d.checked;
            d.disabled = d.checked && !g.checked;
            g.parentNode.title = g.disabled ? 'Debe quedar al menos una opción marcada' : '';
            d.parentNode.title = d.disabled ? 'Debe quedar al menos una opción marcada' : '';
        };
        [g, d].forEach(function (c) {
            c.addEventListener('change', function () {
                if (!g.checked && !d.checked) c.checked = true;
                aplicar();
                render();
            });
        });
        aplicar();
        return function () { g.checked = true; d.checked = true; aplicar(); };
    };

    /* =====================================================================
       Selector de periodo: Año + "Ver por" + Desde + Hasta
       - Días: campo editable con calendario (se puede escribir 3/10).
       - Desde arranca en el periodo actual y Hasta en el mismo periodo.
       - Hasta nunca puede quedar antes que Desde.
       ===================================================================== */
    var lunesSemana1 = function (anio) { var e4 = new Date(anio, 0, 4); return sumarDias(e4, -((e4.getDay() + 6) % 7)); };
    var finDeAnio = function (anio, limite) { var f = anio + '-12-31'; return f > limite ? limite : f; };
    var opcionesDe = {
        semana: function (anio, limite) {
            var lista = [], lunes = lunesSemana1(anio), siguiente = lunesSemana1(anio + 1);
            for (var num = 1; lunes < siguiente && iso(lunes) <= limite; num++) {
                var dom = sumarDias(lunes, 6);
                lista.push({ valor: iso(lunes), numero: num, ini: iso(lunes), fin: iso(dom), etiqueta: 'Sem. ' + num + ' · ' + ddmm(lunes) + ' – ' + ddmm(dom) });
                lunes = sumarDias(lunes, 7);
            }
            return lista;
        },
        mes: function (anio, limite) {
            var lista = [];
            for (var m = 0; m < 12; m++) {
                var valor = anio + '-' + String(m + 1).padStart(2, '0');
                if (valor + '-01' > limite) break;
                lista.push({ valor: valor, etiqueta: MESES_LARGO[m] });
            }
            return lista;
        }
    };
    var UNIDAD = {
        dia: { nombre: 'Días', columna: 'Día', plural: 'días', singular: 'día' },
        semana: { nombre: 'Semanas', columna: 'Semana', plural: 'semanas', singular: 'semana' },
        mes: { nombre: 'Meses', columna: 'Mes', plural: 'meses', singular: 'mes' }
    };
    /* Fecha "de hoy" llevada al año elegido (mismo día y mes). */
    var hoyEn = function (anio, limite) {
        var f = anio + HOY.slice(4);
        if (f.slice(5) === '02-29' && new Date(anio, 1, 29).getMonth() !== 1) f = anio + '-02-28';
        var fin = finDeAnio(anio, limite);
        return f > fin ? fin : f;
    };
    /* Interpreta lo escrito: 3/10, 03/10, 3-10, 3.10, 3/10/26, 3/10/2026. */
    var interpretarFecha = function (texto, anio) {
        var m = String(texto).trim().match(/^(\d{1,2})\s*[\/\-.\s]\s*(\d{1,2})(?:\s*[\/\-.\s]\s*(\d{2}|\d{4}))?$/);
        if (!m) return { error: 'Escribe la fecha como día/mes, por ejemplo 3/10.' };
        var d = +m[1], mes = +m[2], y = m[3] ? (m[3].length === 2 ? 2000 + +m[3] : +m[3]) : anio;
        var f = new Date(y, mes - 1, d);
        if (f.getFullYear() !== y || f.getMonth() !== mes - 1 || f.getDate() !== d) return { error: 'La fecha ' + texto + ' no existe.' };
        if (y !== anio) return { error: 'La fecha debe ser del año ' + anio + '. Cambia el año en el combo "Año".' };
        return { iso: iso(f) };
    };

    var SelectorPeriodo = function (cfg) {
        var self = this, n = cfg.n;
        this.cfg = cfg;
        this.limite = cfg.limite || HOY;
        var anios = '';
        for (var y = +this.limite.slice(0, 4); y >= ANIO_INICIO; y--) {
            anios += '<option value="' + y + '">' + y + '</option>';
        }
        var html = '<div class="maintenance-filter"><label for="p' + n + 'Anio">Año</label><select id="p' + n + 'Anio" class="rg-sel-anio">' + anios + '</select></div>';
        if (cfg.tipos.length > 1) {
            html += '<div class="maintenance-filter"><label for="p' + n + 'Tipo">Ver por</label><select id="p' + n + 'Tipo" class="rg-sel-tipo">' +
                cfg.tipos.map(function (t) { return '<option value="' + t + '">' + UNIDAD[t].nombre + '</option>'; }).join('') + '</select></div>';
        }
        html += '<div class="maintenance-filter"><label for="p' + n + 'Desde">Desde</label><span id="p' + n + 'DesdeCaja"></span></div>' +
            '<div class="maintenance-filter"><label for="p' + n + 'Hasta">Hasta</label><span id="p' + n + 'HastaCaja"></span></div>';
        $('p' + n).innerHTML = html;
        $('p' + n + 'Anio').addEventListener('change', function () { self.cargar(); cfg.onChange(); });
        if (cfg.tipos.length > 1) $('p' + n + 'Tipo').addEventListener('change', function () { self.cargar(); cfg.onChange(); });
        this.reiniciar();
    };
    SelectorPeriodo.prototype.tipo = function () { var s = $('p' + this.cfg.n + 'Tipo'); return s ? s.value : this.cfg.tipos[0]; };
    SelectorPeriodo.prototype.anio = function () { return +$('p' + this.cfg.n + 'Anio').value; };
    SelectorPeriodo.prototype.reiniciar = function () {
        var n = this.cfg.n;
        $('p' + n + 'Anio').value = HOY.slice(0, 4) <= this.limite.slice(0, 4) ? HOY.slice(0, 4) : this.limite.slice(0, 4);
        if ($('p' + n + 'Tipo')) $('p' + n + 'Tipo').value = this.cfg.tipo;
        this.cargar();
    };
    /* Periodo actual del año elegido, como valor de opción. */
    SelectorPeriodo.prototype.actual = function (tipo, anio) {
        var f = hoyEn(anio, this.limite);
        if (tipo === 'dia') return f;
        if (tipo === 'mes') return f.slice(0, 7);
        var lista = opcionesDe.semana(anio, this.limite), elegido = lista[0].valor;
        lista.forEach(function (s) { if (s.ini <= f) elegido = s.valor; });
        return elegido;
    };
    SelectorPeriodo.prototype.cargar = function () {
        var n = this.cfg.n, tipo = this.tipo(), anio = this.anio(), self = this;
        var inicial = this.actual(tipo, anio);
        if (tipo === 'dia') {
            $('p' + n + 'DesdeCaja').innerHTML = this.campoFecha('p' + n + 'Desde');
            $('p' + n + 'HastaCaja').innerHTML = this.campoFecha('p' + n + 'Hasta');
            ['Desde', 'Hasta'].forEach(function (lado) { self.activarFecha('p' + n + lado); });
            this.ponerFecha('p' + n + 'Desde', inicial);
            this.ponerFecha('p' + n + 'Hasta', inicial);
            return;
        }
        var lista = opcionesDe[tipo](anio, this.limite);
        var opciones = function (desde) {
            return lista.filter(function (o) { return !desde || o.valor >= desde; })
                .map(function (o) { return '<option value="' + o.valor + '">' + o.etiqueta + '</option>'; }).join('');
        };
        $('p' + n + 'DesdeCaja').innerHTML = '<select id="p' + n + 'Desde" class="rg-sel-rango">' + opciones('') + '</select>';
        $('p' + n + 'HastaCaja').innerHTML = '<select id="p' + n + 'Hasta" class="rg-sel-rango"></select>';
        var desde = $('p' + n + 'Desde'), hasta = $('p' + n + 'Hasta');
        desde.value = inicial;
        var recargarHasta = function (valor) {
            hasta.innerHTML = opciones(desde.value);
            hasta.value = valor && valor >= desde.value ? valor : desde.value;
        };
        recargarHasta(inicial);
        /* Al cambiar "Desde", "Hasta" toma el mismo periodo (el usuario luego lo amplía). */
        desde.addEventListener('change', function () { recargarHasta(desde.value); self.cfg.onChange(); });
        hasta.addEventListener('change', this.cfg.onChange);
    };
    SelectorPeriodo.prototype.campoFecha = function (id) {
        return '<span class="rg-fecha"><input type="text" id="' + id + '" inputmode="numeric" placeholder="dd/mm" autocomplete="off" title="Escribe el día y el mes, por ejemplo 3/10, o elige en el calendario">' +
            '<button type="button" class="rg-fecha__btn" aria-label="Abrir calendario"><i class="fa-regular fa-calendar" aria-hidden="true"></i></button>' +
            '<input type="date" class="rg-fecha__nativo" tabindex="-1" aria-hidden="true"></span>';
    };
    SelectorPeriodo.prototype.ponerFecha = function (id, valorIso) {
        var campo = $(id);
        campo.dataset.iso = valorIso;
        campo.value = valorIso ? ddmm(desdeIso(valorIso)) : '';
        campo.classList.remove('rg-invalido');
        campo.dataset.error = '';
    };
    SelectorPeriodo.prototype.activarFecha = function (id) {
        var self = this, campo = $(id), caja = campo.parentNode;
        var nativo = caja.querySelector('.rg-fecha__nativo'), boton = caja.querySelector('.rg-fecha__btn');
        var esHasta = /Hasta$/.test(id), base = id.replace(/(Desde|Hasta)$/, '');
        var confirmar = function (valorIso) {
            self.ponerFecha(id, valorIso);
            /* Al cambiar "Desde", "Hasta" toma la misma fecha (el usuario luego la amplía). */
            if (!esHasta) self.ponerFecha(base + 'Hasta', valorIso);
            self.cfg.onChange();
        };
        boton.addEventListener('click', function () {
            var anio = self.anio();
            nativo.min = esHasta && $(base + 'Desde').dataset.iso ? $(base + 'Desde').dataset.iso : anio + '-01-01';
            nativo.max = finDeAnio(anio, self.limite);
            nativo.value = campo.dataset.iso || '';
            if (nativo.showPicker) { try { nativo.showPicker(); return; } catch (e) { /* sigue abajo */ } }
            nativo.focus();
            nativo.click();
        });
        nativo.addEventListener('change', function () { if (nativo.value) confirmar(nativo.value); });
        var escrito = function () {
            var r = interpretarFecha(campo.value, self.anio());
            if (!r.error && r.iso > finDeAnio(self.anio(), self.limite)) r = { error: 'La fecha no puede ser posterior al ' + ddmmaaaa(desdeIso(finDeAnio(self.anio(), self.limite))) + '.' };
            if (r.error) {
                campo.classList.add('rg-invalido');
                campo.dataset.iso = '';
                campo.dataset.error = r.error;
                self.cfg.onChange();
                return;
            }
            confirmar(r.iso);
        };
        campo.addEventListener('change', escrito);
        campo.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); escrito(); } });
    };
    /* Devuelve { valido, tipo, anio, periodos[], inicio, fin, unidad } y muestra el aviso si el rango no es válido. */
    SelectorPeriodo.prototype.leer = function () {
        var n = this.cfg.n, tipo = this.tipo(), anio = this.anio(), limite = this.limite;
        var cd = $('p' + n + 'Desde'), ch = $('p' + n + 'Hasta');
        var desde = tipo === 'dia' ? cd.dataset.iso : cd.value, hasta = tipo === 'dia' ? ch.dataset.iso : ch.value;
        var error = $('p' + n + 'Error'), mensaje = '';
        if (tipo === 'dia' && (cd.dataset.error || ch.dataset.error)) mensaje = (cd.dataset.error ? '"Desde": ' + cd.dataset.error : '"Hasta": ' + ch.dataset.error);
        else if (!desde || !hasta) mensaje = 'Elige el inicio y el fin del rango.';
        else if (desde > hasta) {
            mensaje = '"Hasta" no puede ser anterior a "Desde".';
            if (tipo === 'dia') ch.classList.add('rg-invalido');
        }
        if (mensaje) { error.textContent = mensaje; error.hidden = false; return { valido: false, tipo: tipo }; }
        error.hidden = true;
        var periodos = [];
        if (tipo === 'dia') {
            for (var f = desdeIso(desde); iso(f) <= hasta; f = sumarDias(f, 1)) {
                periodos.push({ clave: iso(f), ini: iso(f), fin: iso(f), etiqueta: DIAS_CORTO[f.getDay()] + ' ' + ddmm(f), sub: '', corta: ddmm(f) });
            }
        } else {
            opcionesDe[tipo](anio, limite).forEach(function (o) {
                if (o.valor < desde || o.valor > hasta) return;
                if (tipo === 'semana') {
                    periodos.push({ clave: o.valor, ini: o.ini, fin: o.fin > limite ? limite : o.fin, etiqueta: 'Semana ' + o.numero, sub: ddmm(desdeIso(o.ini)) + ' – ' + ddmm(desdeIso(o.fin)), corta: 'S' + o.numero });
                } else {
                    var p = o.valor.split('-'), ultimo = iso(new Date(+p[0], +p[1], 0));
                    periodos.push({ clave: o.valor, ini: o.valor + '-01', fin: ultimo > limite ? limite : ultimo, etiqueta: o.etiqueta, sub: '', corta: MESES_CORTO[+p[1] - 1] });
                }
            });
        }
        return { valido: true, tipo: tipo, anio: anio, periodos: periodos, inicio: periodos[0].ini, fin: periodos[periodos.length - 1].fin, unidad: UNIDAD[tipo] };
    };

    /* Cajero y forma de pago del propio reporte (si los tiene): se comparan por id (tra_id / fp_codigo). */
    var generales = function (n) {
        return { cajero: $('f' + n + 'Cajero') ? $('f' + n + 'Cajero').value : '', forma: $('f' + n + 'Forma') ? $('f' + n + 'Forma').value : '' };
    };

    var sel = {};

    /* =====================================================================
       Datos del servidor: se piden una vez por año (o por fecha de corte)
       ===================================================================== */
    var cache = {}, pendiente = {};
    var claveDatos = function (n) {
        if (n === 4) return '4|' + ($('f4Corte').value || HOY);
        if (n === 5 || n === 9) return String(n);
        return n + '|' + sel[n].anio();
    };
    var urlDatos = function (n) {
        var url = API + '?action=datos&reporte=' + n;
        if (n === 4) return url + '&corte=' + encodeURIComponent($('f4Corte').value || HOY);
        if (n === 5 || n === 9) return url;
        return url + '&anio=' + sel[n].anio();
    };
    var pedirJson = function (url) {
        return fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                return r.json().catch(function () { return { ok: false, msg: 'Respuesta no válida del servidor.' }; }).then(function (j) {
                    if (!r.ok || !j.ok) throw new Error(j.msg || 'No se pudo consultar la información.');
                    return j.data;
                });
            });
    };
    var mostrarFallo = function (n, mensaje) {
        var error = $('p' + n + 'Error');
        error.textContent = mensaje;
        error.hidden = false;
    };
    var datosDe = function (n) { return cache[claveDatos(n)] || []; };

    /* Pinta el reporte; si faltan los datos del año elegido, los pide primero. */
    var actualizar = function (n) {
        var clave = claveDatos(n);
        if (cache[clave]) { CONFIG[n].pintar(); return; }
        if (pendiente[clave]) return;
        pendiente[clave] = true;
        $('t' + n).textContent = 'Cargando…';
        pedirJson(urlDatos(n)).then(function (data) {
            cache[clave] = data;
        }).catch(function (e) {
            cache[clave] = [];
            mostrarFallo(n, e.message);
        }).then(function () {
            delete pendiente[clave];
            if (claveDatos(n) === clave) CONFIG[n].pintar();
            else actualizar(n);
        });
    };

    /* =====================================================================
       1. Recaudación de caja por periodo
       Filas: [pago_id, fecha, tra_id, fp_codigo, conc_id, monto]
       ===================================================================== */
    var render1 = function () {
        var r = sel[1].leer(), formas = CAT.formas;
        var cab = [r.valido ? r.unidad.columna : 'Periodo'].concat(formas.map(function (f) { return escapar(f.nombre) + ' (S/)'; }), ['Pagos', 'Total (S/)']);
        var der = cab.map(function (_, i) { return i; }).slice(1);
        if (!r.valido) { borrarGrafico('c1'); tabla('tb1', cab, [], null, null, der); setTotal(1, soles(0)); limitarFilas(1, 0, ''); return; }
        var g = generales(1), grupos = {};
        r.periodos.forEach(function (p) { grupos[p.clave] = { pagos: {}, n: 0, total: 0, dias: {}, forma: {} }; });
        datosDe(1).forEach(function (l) {
            if (l[1] < r.inicio || l[1] > r.fin || (g.cajero && l[2] !== g.cajero) || (g.forma && l[3] !== g.forma)) return;
            var x = grupos[claveDe(l[1], r.tipo)];
            if (!x) return;
            x.forma[l[3]] = (x.forma[l[3]] || 0) + l[5];
            x.total += l[5]; x.dias[l[1]] = true;
            if (!x.pagos[l[0]]) { x.pagos[l[0]] = true; x.n++; }
        });
        if (!$('graf1').hidden) dibujar('c1', {
            type: 'bar',
            data: {
                labels: r.periodos.map(function (p) { return p.corta; }),
                datasets: formas.map(function (f, i) {
                    return { label: f.nombre, data: r.periodos.map(function (p) { return grupos[p.clave].forma[f.id] || 0; }), backgroundColor: colorDe(i), borderRadius: 3, stack: 's', maxBarThickness: 46 };
                })
            },
            options: {
                scales: { x: Object.assign({ stacked: true }, EJE_X), y: Object.assign({ stacked: true }, ejeSoles) },
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: {
                    title: function (it) { var p = r.periodos[it[0].dataIndex]; return p.etiqueta + (p.sub ? ' (' + p.sub + ')' : ''); },
                    label: function (c) { return c.dataset.label + ': ' + soles(c.raw); }
                } } }
            }
        });
        var tot = { n: 0, total: 0, forma: {} }, maximo = 0;
        r.periodos.forEach(function (p) { maximo = Math.max(maximo, grupos[p.clave].total); });
        var filas = r.periodos.map(function (p) {
            var x = grupos[p.clave];
            formas.forEach(function (f) { tot.forma[f.id] = (tot.forma[f.id] || 0) + (x.forma[f.id] || 0); });
            tot.n += x.n; tot.total += x.total;
            var nd = Object.keys(x.dias).length, sub = [];
            if (p.sub) sub.push(p.sub);
            if (r.tipo !== 'dia' && x.n) sub.push(nd + (nd === 1 ? ' día' : ' días') + ' con cobros');
            var titulo = '<strong>' + p.etiqueta + '</strong>' + (sub.length ? '<small class="rg-sub">' + sub.join(' · ') + '</small>' : '');
            if (!x.n) return [titulo].concat(formas.map(function () { return vacio('—'); }), [vacio('0'), vacio('Sin cobros')]);
            return [titulo].concat(formas.map(function (f) { return num(x.forma[f.id] || 0); }), [entero(x.n),
                '<div class="rg-barra"><span style="width:' + (maximo ? Math.round(x.total / maximo * 100) : 0) + '%"></span></div><strong>' + num(x.total) + '</strong>']);
        });
        tabla('tb1', cab, filas, ['<strong>Total</strong><small class="rg-sub">Promedio por ' + r.unidad.singular + ': ' + num(tot.total / r.periodos.length) + '</small>']
            .concat(formas.map(function (f) { return num(tot.forma[f.id] || 0); }), [entero(tot.n), '<strong>' + num(tot.total) + '</strong>']), null, der);
        setTotal(1, soles(tot.total));
        limitarFilas(1, r.periodos.length, r.unidad.plural);
    };

    /* =====================================================================
       2. Ingresos por concepto
       ===================================================================== */
    var render2 = function () {
        var r = sel[2].leer();
        var cab = ['Concepto', 'N.° pagos', 'Monto recaudado (S/)', '%'], der = [1, 2, 3];
        if (!r.valido) { borrarGrafico('c2'); tabla('tb2', cab, [], null, null, der); setTotal(2, soles(0)); limitarFilas(2, 0, ''); return; }
        var g = generales(2), por = {};
        datosDe(2).forEach(function (l) {
            if (l[1] < r.inicio || l[1] > r.fin || (g.cajero && l[2] !== g.cajero) || (g.forma && l[3] !== g.forma)) return;
            var x = por[l[4]] = por[l[4]] || { n: 0, m: 0, pagos: {} };
            if (!x.pagos[l[0]]) { x.pagos[l[0]] = true; x.n++; }
            x.m += l[5];
        });
        var orden = CAT.conceptos.map(function (c) { return c.id; });
        var lista = Object.keys(por).map(function (k) { return [nombreDe(CAT.conceptos, k) || 'Concepto #' + k, por[k].n, por[k].m, k]; })
            .sort(function (a, b) { return b[2] - a[2]; });
        var total = lista.reduce(function (a, x) { return a + x[2]; }, 0);
        /* El color de cada concepto es fijo (por su posición en el catálogo), no cambia al filtrar. */
        var colores = lista.map(function (x) { return colorDe(orden.indexOf(x[3]) < 0 ? 0 : orden.indexOf(x[3])); });
        if (!lista.length || $('graf2').hidden) borrarGrafico('c2');
        else if ($('f2Grafico').value === 'bar') {
            dibujar('c2', {
                type: 'bar',
                data: { labels: lista.map(function (x) { return x[0].length > 26 ? x[0].slice(0, 24) + '…' : x[0]; }), datasets: [{ label: 'Monto recaudado', data: lista.map(function (x) { return x[2]; }), backgroundColor: colores, borderRadius: 4 }] },
                options: { indexAxis: 'y', scales: { x: ejeSoles, y: { grid: { display: false } } }, plugins: { legend: { display: false }, tooltip: { callbacks: { title: function (it) { return lista[it[0].dataIndex][0]; }, label: function (c) { return soles(c.raw); } } } } }
            });
        } else {
            dibujar('c2', {
                type: 'doughnut',
                data: { labels: lista.map(function (x) { return x[0]; }), datasets: [{ data: lista.map(function (x) { return x[2]; }), backgroundColor: colores, borderWidth: 2, borderColor: '#fff' }] },
                options: { cutout: '58%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { return c.label + ': ' + soles(c.raw) + ' (' + (c.raw / total * 100).toFixed(1) + ' %)'; } } } } }
            });
        }
        tabla('tb2', cab, lista.map(function (x, i) {
            return ['<span class="rg-dot" style="background:' + colores[i] + '"></span>' + escapar(x[0]), entero(x[1]), num(x[2]), (x[2] / total * 100).toFixed(1) + ' %'];
        }), ['<strong>Total</strong>', entero(lista.reduce(function (a, x) { return a + x[1]; }, 0)), '<strong>' + num(total) + '</strong>', '100 %'], null, der);
        setTotal(2, soles(total));
        limitarFilas(2, lista.length, 'conceptos');
    };

    /* =====================================================================
       3. Devengado contra recaudado (toda la institución)
       Filas: [fecha de vencimiento, generado, cobrado]
       ===================================================================== */
    var render3 = function () {
        var r = sel[3].leer();
        var cab = [r.valido ? r.unidad.columna : 'Periodo', 'Generado (S/)', 'Cobrado (S/)', 'Saldo (S/)', '% cobrado'], der = [1, 2, 3, 4];
        if (!r.valido) { borrarGrafico('c3'); tabla('tb3', cab, [], null, null, der); setTotal(3, '0 % cobrado'); limitarFilas(3, 0, ''); return; }
        var grupos = {};
        r.periodos.forEach(function (p) { grupos[p.clave] = { gen: 0, cob: 0 }; });
        datosDe(3).forEach(function (l) {
            if (l[0] < r.inicio || l[0] > r.fin) return;
            var x = grupos[claveDe(l[0], r.tipo)];
            if (!x) return;
            x.gen += l[1]; x.cob += l[2];
        });
        var datos = r.periodos.map(function (p) {
            var x = grupos[p.clave];
            return { p: p, gen: x.gen, cob: x.cob, pct: x.gen ? Math.round(x.cob / x.gen * 100) : 0 };
        });
        if (!$('graf3').hidden) dibujar('c3', {
            type: 'bar',
            data: {
                labels: datos.map(function (d) { return d.p.corta; }),
                datasets: [
                    { label: 'Generado (devengado)', data: datos.map(function (d) { return d.gen; }), backgroundColor: GRIS_CLARO, borderRadius: 3, yAxisID: 'y', order: 1, maxBarThickness: 46 },
                    { label: 'Cobrado (recaudado)', data: datos.map(function (d) { return d.cob; }), backgroundColor: ROJO, borderRadius: 3, yAxisID: 'y', order: 1, maxBarThickness: 46 },
                    { label: '% de cobranza', data: datos.map(function (d) { return d.pct; }), type: 'line', borderColor: VERDE, backgroundColor: VERDE, tension: 0.3, yAxisID: 'y2', pointRadius: 3, order: 0 }
                ]
            },
            options: {
                scales: { x: EJE_X, y: ejeSoles, y2: { position: 'right', min: 0, max: 100, grid: { display: false }, ticks: { callback: function (v) { return v + ' %'; } } } },
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { title: function (it) { return datos[it[0].dataIndex].p.etiqueta; } } } }
            }
        });
        var tg = 0, tc = 0;
        var filas = datos.map(function (d) {
            tg += d.gen; tc += d.cob;
            var titulo = '<strong>' + d.p.etiqueta + '</strong>' + (d.p.sub ? '<small class="rg-sub">' + d.p.sub + '</small>' : '');
            if (!d.gen) return [titulo, vacio('—'), vacio('—'), vacio('—'), vacio('Sin deudas')];
            return [titulo, num(d.gen), num(d.cob), num(d.gen - d.cob), badge(d.pct + ' %', d.pct >= 90 ? 'active' : d.pct >= 70 ? 'info' : 'inactive')];
        });
        var pct = tg ? Math.round(tc / tg * 100) : 0;
        tabla('tb3', cab, filas, ['<strong>Total</strong>', num(tg), num(tc), num(tg - tc), '<strong>' + pct + ' %</strong>'], null, der);
        setTotal(3, pct + ' % cobrado');
        limitarFilas(3, datos.length, r.unidad.plural);
    };

    /* =====================================================================
       4. Morosidad a una fecha de corte
       ===================================================================== */
    var TRAMOS = [['0–30 días', 0, 30], ['31–60 días', 31, 60], ['61–90 días', 61, 90], ['91–180 días', 91, 180], ['Más de 180 días', 181, 99999]];
    var render4 = function () {
        var corte = $('f4Corte').value || HOY, nivel = $('f4Nivel').value, q = normalizar($('f4Buscar').value.trim());
        var lista = datosDe(4).map(function (m) {
            return { m: m, dias: Math.max(0, diasEntre(m.desde, corte)) };
        }).filter(function (x) {
            return (!nivel || x.m.nivel === nivel) && (!q || normalizar(x.m.num + ' ' + x.m.nombre).indexOf(q) >= 0);
        });
        lista.sort(function (a, b) { return b.dias - a.dias; });
        var tramos = TRAMOS.map(function (t) { return { t: t, saldo: 0, n: 0 }; });
        lista.forEach(function (x) {
            tramos.forEach(function (tr) { if (x.dias >= tr.t[1] && x.dias <= tr.t[2]) { tr.saldo += x.m.saldo; tr.n++; } });
        });
        if (!$('graf4').hidden) dibujar('c4', {
            type: 'bar',
            data: { labels: tramos.map(function (t) { return t.t[0]; }), datasets: [{ label: 'Saldo vencido', data: tramos.map(function (t) { return t.saldo; }), backgroundColor: [GRIS_CLARO, AMARILLO, ROJO_CLARO, ROJO, '#7A0100'], borderRadius: 4, maxBarThickness: 70 }] },
            options: { scales: { x: { grid: { display: false } }, y: ejeSoles }, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return soles(c.raw); }, afterLabel: function (c) { return tramos[c.dataIndex].n + ' colegiado(s)'; } } } } }
        });
        var tipo = { 'Suspensión': 'inactive', 'Inhabilitación': 'info', 'Leve': 'neutral' };
        var total = lista.reduce(function (a, x) { return a + x.m.saldo; }, 0);
        tabla('tb4', ['N.° coleg.', 'Colegiado', 'Cuotas venc.', 'Días de atraso', 'Saldo vencido (S/)', 'Nivel'],
            lista.map(function (x) {
                var sub = [x.m.categoria, 'debe desde ' + ddmmaaaa(desdeIso(x.m.desde))].filter(Boolean).join(' · ');
                return [escapar(x.m.num), escapar(x.m.nombre) + '<small class="rg-sub">' + escapar(sub) + '</small>', x.m.cuotas, x.dias, num(x.m.saldo), badge(x.m.nivel, tipo[x.m.nivel])];
            }),
            ['', '<strong>Total</strong>', lista.reduce(function (a, x) { return a + x.m.cuotas; }, 0), '', '<strong>' + num(total) + '</strong>', ''],
            'No hay colegiados con deuda vencida para los filtros elegidos.', [2, 3, 4]);
        setTotal(4, soles(total) + ' vencido');
        limitarFilas(4, lista.length, 'colegiados');
    };

    /* =====================================================================
       5. Estado de habilitación (mismo cálculo que "Recalcular habilitación")
       ===================================================================== */
    var tipoEstado = function (nombre) {
        var t = normalizar(nombre);
        if (t.indexOf('inhabil') === 0) return 'info';
        if (t.indexOf('habil') === 0) return 'active';
        if (t.indexOf('suspend') === 0) return 'inactive';
        return 'neutral';
    };
    var render5 = function () {
        var estado = $('f5Estado').value, soloDesact = $('f5Desact').checked, q = normalizar($('f5Buscar').value.trim());
        var lista = datosDe(5).filter(function (x) {
            return (!estado || x.estado_id === estado) && (!soloDesact || x.desactualizado) && (!q || normalizar(x.num + ' ' + x.nombre).indexOf(q) >= 0);
        });
        var estados = CAT.estados_habilitacion;
        var conteo = estados.map(function (e) { return lista.filter(function (x) { return x.estado_id === e.id; }).length; });
        var colores = estados.map(function (e, i) {
            var t = tipoEstado(e.nombre);
            return t === 'active' ? VERDE : t === 'info' ? AMARILLO : t === 'inactive' ? ROJO : [GRIS, GRIS_CLARO, ROSA, AZUL][i % 4];
        });
        if (!lista.length || $('graf5').hidden) borrarGrafico('c5');
        else dibujar('c5', {
            type: 'doughnut',
            data: { labels: estados.map(function (e) { return e.nombre; }), datasets: [{ data: conteo, backgroundColor: colores, borderWidth: 2, borderColor: '#fff' }] },
            options: { cutout: '58%', plugins: { legend: { position: 'bottom' } } }
        });
        tabla('tb5', ['N.° coleg.', 'Colegiado', 'Estado actual', 'Estado correcto', 'Cuotas venc.', 'Alerta'],
            lista.map(function (x) {
                return [escapar(x.num), escapar(x.nombre), badge(escapar(x.estado), tipoEstado(x.estado)), badge(escapar(x.correcto), x.correcto === 'No aplica' ? 'neutral' : tipoEstado(x.correcto)), x.cuotas,
                    x.desactualizado ? '<span class="rg-alerta"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Desactualizado</span>' : '<span class="rg-ok"><i class="fa-solid fa-check" aria-hidden="true"></i> Correcto</span>'];
            }), null, 'Ningún colegiado coincide con los filtros elegidos.', [4]);
        var habilitados = 0;
        lista.forEach(function (x) { if (tipoEstado(x.estado) === 'active') habilitados++; });
        setTotal(5, habilitados + ' de ' + lista.length + ' habilitados');
        limitarFilas(5, lista.length, 'colegiados');
    };

    /* =====================================================================
       6. Comprobantes emitidos
       Filas: [fecha, tcp_id, tra_id, fp_codigo, igv, total, anulado]
       ===================================================================== */
    var render6 = function () {
        var r = sel[6].leer(), tipos = CAT.tipos_comprobante;
        var cab = [r.valido ? r.unidad.columna : 'Periodo'].concat(tipos.map(function (t) { return escapar(t.nombre); }), ['Anulados', 'IGV (S/)', 'Total vendido (S/)']);
        var der = cab.map(function (_, i) { return i; }).slice(1);
        if (!r.valido) { borrarGrafico('c6'); tabla('tb6', cab, [], null, null, der); setTotal(6, '0 comprobantes'); limitarFilas(6, 0, ''); return; }
        var g = generales(6), tipoF = $('f6Tipo').value, estadoF = $('f6Estado').value, grupos = {};
        var nuevo = function () { return { tipo: {}, cant: 0, anulados: 0, igv: 0, total: 0 }; };
        r.periodos.forEach(function (p) { grupos[p.clave] = nuevo(); });
        datosDe(6).forEach(function (c) {
            if (c[0] < r.inicio || c[0] > r.fin || (g.cajero && c[2] !== g.cajero) || (g.forma && c[3] !== g.forma) || (tipoF && c[1] !== tipoF)) return;
            if (estadoF && (estadoF === 'Anulado') !== c[6]) return;
            var x = grupos[claveDe(c[0], r.tipo)];
            if (!x) return;
            x.tipo[c[1]] = (x.tipo[c[1]] || 0) + 1; x.cant++;
            if (c[6]) { x.anulados++; return; }
            x.igv += c[4]; x.total += c[5];
        });
        if (!$('graf6').hidden) dibujar('c6', {
            type: 'bar',
            data: {
                labels: r.periodos.map(function (p) { return p.corta; }),
                datasets: tipos.map(function (t, i) {
                    return { label: t.nombre, data: r.periodos.map(function (p) { return grupos[p.clave].tipo[t.id] || 0; }), backgroundColor: [ROJO, GRIS, GRIS_CLARO, ROSA, AZUL][i % 5], borderRadius: 3, stack: 'c', yAxisID: 'y', order: 1, maxBarThickness: 46 };
                }).concat([
                    { label: 'IGV generado (S/)', data: r.periodos.map(function (p) { return Math.round(grupos[p.clave].igv * 100) / 100; }), type: 'line', borderColor: AMARILLO, backgroundColor: AMARILLO, tension: 0.3, yAxisID: 'y2', pointRadius: 3, order: 0 }
                ])
            },
            options: {
                scales: { x: Object.assign({ stacked: true }, EJE_X), y: { stacked: true, title: { display: true, text: 'Comprobantes' }, grid: { color: '#EFEFEF' }, ticks: { precision: 0 } },
                    y2: { position: 'right', grid: { display: false }, ticks: { callback: function (v) { return 'S/ ' + v; } } } },
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { title: function (it) { return r.periodos[it[0].dataIndex].etiqueta; } } } }
            }
        });
        var tot = nuevo();
        var filas = r.periodos.map(function (p) {
            var x = grupos[p.clave];
            tipos.forEach(function (t) { tot.tipo[t.id] = (tot.tipo[t.id] || 0) + (x.tipo[t.id] || 0); });
            tot.cant += x.cant; tot.anulados += x.anulados; tot.igv += x.igv; tot.total += x.total;
            var sub = [p.sub, x.cant ? x.cant + ' comprobantes' : ''].filter(Boolean).join(' · ');
            var titulo = '<strong>' + p.etiqueta + '</strong>' + (sub ? '<small class="rg-sub">' + sub + '</small>' : '');
            if (!x.cant) return [titulo].concat(tipos.map(function () { return vacio('0'); }), [vacio('0'), vacio('—'), vacio('Sin comprobantes')]);
            return [titulo].concat(tipos.map(function (t) { return entero(x.tipo[t.id] || 0); }),
                [x.anulados ? '<span class="rg-alerta">' + x.anulados + '</span>' : '0', num(x.igv), '<strong>' + num(x.total) + '</strong>']);
        });
        tabla('tb6', cab, filas, ['<strong>Total</strong>'].concat(tipos.map(function (t) { return entero(tot.tipo[t.id] || 0); }),
            [entero(tot.anulados), num(tot.igv), '<strong>' + num(tot.total) + '</strong>']), null, der);
        setTotal(6, entero(tot.cant) + ' comprobantes');
        limitarFilas(6, r.periodos.length, r.unidad.plural);
    };

    /* =====================================================================
       7. Cierres de caja
       Con una forma de pago elegida se usan los montos de esa forma
       (CIERRE_CAJA_DETALLE); sin ella, los totales del cierre.
       ===================================================================== */
    var render7 = function () {
        var r = sel[7].leer();
        var cab = ['Fecha', 'Cajero', 'Sistema (S/)', 'Declarado (S/)', 'Diferencia (S/)', 'Estado'], der = [2, 3, 4];
        if (!r.valido) { borrarGrafico('c7'); tabla('tb7', cab, [], null, null, der); setTotal(7, 'Faltante: ' + soles(0)); limitarFilas(7, 0, ''); return; }
        var g = generales(7), estadoF = $('f7Estado').value;
        var datos = [];
        datosDe(7).forEach(function (c) {
            if (c.fecha < r.inicio || c.fecha > r.fin || (g.cajero && c.cajero_id !== g.cajero)) return;
            var sistema = c.sistema, declarado = c.declarado;
            if (g.forma) {
                if (!c.formas[g.forma]) return;
                sistema = c.formas[g.forma][0]; declarado = c.formas[g.forma][1];
            }
            var dif = Math.round((declarado - sistema) * 100) / 100;
            var estado = dif === 0 ? 'Cuadrado' : dif > 0 ? 'Sobrante' : 'Faltante';
            if (estadoF && estado !== estadoF) return;
            datos.push({ fecha: c.fecha, cajero: c.cajero || '—', sistema: sistema, declarado: declarado, dif: dif, estado: estado });
        });
        if (!datos.length || $('graf7').hidden) borrarGrafico('c7');
        else dibujar('c7', {
            type: 'line',
            data: {
                labels: datos.map(function (x) { return ddmm(desdeIso(x.fecha)); }),
                datasets: [{
                    label: 'Diferencia (declarado − sistema)', data: datos.map(function (x) { return x.dif; }), borderColor: GRIS_CLARO, tension: 0.2, pointRadius: 5,
                    pointBackgroundColor: datos.map(function (x) { return x.dif < 0 ? ROJO : x.dif > 0 ? VERDE : GRIS_CLARO; }), pointBorderColor: '#fff'
                }]
            },
            options: { scales: { x: EJE_X, y: ejeSoles },
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { title: function (it) { var x = datos[it[0].dataIndex]; return ddmmaaaa(desdeIso(x.fecha)) + ' · ' + x.estado; }, label: function (c) { return soles(c.raw); } } } } }
        });
        var faltante = 0, sobrante = 0;
        var tipo = { Cuadrado: 'active', Sobrante: 'info', Faltante: 'inactive' };
        var filas = datos.map(function (x) {
            if (x.dif < 0) faltante -= x.dif; else sobrante += x.dif;
            return [ddmmaaaa(desdeIso(x.fecha)), escapar(x.cajero), num(x.sistema), num(x.declarado), '<strong>' + num(x.dif) + '</strong>', badge(x.estado, tipo[x.estado])];
        });
        tabla('tb7', cab, filas, ['<strong>Total</strong>', datos.length + ' cierre(s)', num(datos.reduce(function (a, x) { return a + x.sistema; }, 0)),
            num(datos.reduce(function (a, x) { return a + x.declarado; }, 0)), '<strong>' + num(sobrante - faltante) + '</strong>', ''], 'No hay cierres para los filtros elegidos.', der);
        setTotal(7, 'Faltante: ' + soles(faltante) + ' · Sobrante: ' + soles(sobrante));
        limitarFilas(7, datos.length, 'cierres');
    };

    /* =====================================================================
       8. Pagos de cursos y eventos
       ===================================================================== */
    var render8 = function () {
        var r = sel[8].leer();
        var cab = ['Evento', 'Fecha', 'Inscritos', 'Pagados', 'Recaudado (S/)', 'Saldo (S/)'], der = [2, 3, 4, 5];
        if (!r.valido) { borrarGrafico('c8'); tabla('tb8', cab, [], null, null, der); setTotal(8, soles(0) + ' recaudado'); limitarFilas(8, 0, ''); return; }
        var situacion = $('f8Situacion').value, q = normalizar($('f8Buscar').value.trim());
        var lista = datosDe(8).map(function (e) {
            return { nombre: e.nombre, fecha: e.fecha, inscritos: e.inscritos, pagados: e.pagados, generado: e.generado, recaudado: e.recaudado, saldo: Math.max(0, Math.round((e.generado - e.recaudado) * 100) / 100) };
        }).filter(function (x) {
            return x.fecha >= r.inicio && x.fecha <= r.fin && (!q || normalizar(x.nombre).indexOf(q) >= 0) &&
                (!situacion || (situacion === 'pendiente' ? x.saldo > 0 : x.saldo === 0));
        }).sort(function (a, b) { return a.fecha < b.fecha ? 1 : -1; });
        if (!lista.length || $('graf8').hidden) borrarGrafico('c8');
        else dibujar('c8', {
            type: 'bar',
            data: {
                labels: lista.map(function (e) { return e.nombre.length > 24 ? e.nombre.slice(0, 22) + '…' : e.nombre; }),
                datasets: [
                    { label: 'Recaudado', data: lista.map(function (e) { return e.recaudado; }), backgroundColor: ROJO, borderRadius: 3, stack: 'e', maxBarThickness: 40 },
                    { label: 'Pendiente', data: lista.map(function (e) { return e.saldo; }), backgroundColor: GRIS_CLARO, borderRadius: 3, stack: 'e', maxBarThickness: 40 }
                ]
            },
            options: { indexAxis: 'y', scales: { x: Object.assign({ stacked: true }, ejeSoles), y: { stacked: true, grid: { display: false } } },
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { title: function (it) { return lista[it[0].dataIndex].nombre; }, label: function (c) { return c.dataset.label + ': ' + soles(c.raw); } } } } }
        });
        var ts = 0, tr = 0, ti = 0;
        tabla('tb8', cab, lista.map(function (e) {
            ts += e.saldo; tr += e.recaudado; ti += e.inscritos;
            return [escapar(e.nombre), ddmmaaaa(desdeIso(e.fecha)) + (e.fecha > HOY ? '<small class="rg-sub">Próximo</small>' : ''), e.inscritos, e.pagados + ' / ' + e.inscritos,
                num(e.recaudado), e.saldo > 0 ? '<span class="rg-alerta">' + num(e.saldo) + '</span>' : num(0)];
        }), ['<strong>Total</strong>', '', ti, '', '<strong>' + num(tr) + '</strong>', '<strong>' + num(ts) + '</strong>'], 'No hay eventos para los filtros elegidos.', der);
        setTotal(8, soles(tr) + ' recaudado');
        limitarFilas(8, lista.length, 'eventos');
    };

    /* =====================================================================
       9. Moras y multas (solo lectura: la multa por mora no se genera a mano aquí)
       Filas: {num, nombre, cuotas, saldo, nivel OK|INH|SUS, estado, multa_pendiente, multa_monto, multas_generadas}
       ===================================================================== */
    var NIVELES_MORA = { OK: ['Leve', 'neutral'], INH: ['Inhabilitación', 'info'], SUS: ['Suspensión', 'inactive'] };
    var render9 = function () {
        var nivel = $('f9Nivel').value, soloMulta = $('f9Multa').checked, q = normalizar($('f9Buscar').value.trim());
        var lista = datosDe(9).filter(function (x) {
            return (!nivel || x.nivel === nivel) && (!soloMulta || x.multa_pendiente) && (!q || normalizar(x.num + ' ' + x.nombre).indexOf(q) >= 0);
        });
        lista.sort(function (a, b) { return (b.cuotas - a.cuotas) || (b.saldo - a.saldo); });
        var claves = ['OK', 'INH', 'SUS'];
        var conteo = claves.map(function (k) { return lista.filter(function (x) { return x.nivel === k; }).length; });
        if (!lista.length || $('graf9').hidden) borrarGrafico('c9');
        else dibujar('c9', {
            type: 'doughnut',
            data: { labels: claves.map(function (k) { return NIVELES_MORA[k][0]; }), datasets: [{ data: conteo, backgroundColor: [GRIS_CLARO, AMARILLO, ROJO], borderWidth: 2, borderColor: '#fff' }] },
            options: { cutout: '58%', plugins: { legend: { position: 'bottom' } } }
        });
        var saldo = 0, multas = 0;
        tabla('tb9', ['N.° coleg.', 'Colegiado', 'Cuotas venc.', 'Saldo vencido (S/)', 'Nivel', 'Estado actual', 'Multa por mora (S/)'],
            lista.map(function (x) {
                saldo += x.saldo;
                if (x.multa_pendiente) multas += x.multa_monto;
                var multa = x.multa_pendiente ? '<span class="rg-alerta">Pendiente · ' + num(x.multa_monto) + '</span>'
                    : (x.multas_generadas ? vacio('Sin pendientes (' + x.multas_generadas + ' anteriores)') : vacio('—'));
                return [escapar(x.num), escapar(x.nombre), x.cuotas, num(x.saldo), badge(NIVELES_MORA[x.nivel][0], NIVELES_MORA[x.nivel][1]), escapar(x.estado || '—'), multa];
            }),
            ['', '<strong>Total</strong>', lista.reduce(function (a, x) { return a + x.cuotas; }, 0), '<strong>' + num(saldo) + '</strong>', '', '', multas ? '<strong>S/ ' + num(multas) + '</strong>' : ''],
            'Ningún colegiado está en mora con los filtros elegidos.', [2, 3]);
        setTotal(9, soles(saldo) + ' vencido');
        limitarFilas(9, lista.length, 'colegiados');
    };

    /* =====================================================================
       Inicio: la pantalla arranca solo el reporte que contiene
       ===================================================================== */
    var CONFIG = {
        1: { pintar: render1, periodo: { tipos: ['dia', 'semana', 'mes'], tipo: 'mes' }, filtros: ['f1Cajero', 'f1Forma'] },
        2: { pintar: render2, periodo: { tipos: ['dia', 'semana', 'mes'], tipo: 'mes' }, filtros: ['f2Cajero', 'f2Forma', 'f2Grafico'], inicial: { f2Grafico: 'doughnut' } },
        3: { pintar: render3, periodo: { tipos: ['mes'], tipo: 'mes' }, filtros: [] },
        4: { pintar: render4, filtros: ['f4Corte', 'f4Nivel', 'f4Buscar'] },
        5: { pintar: render5, filtros: ['f5Estado', 'f5Buscar', 'f5Desact'] },
        6: { pintar: render6, periodo: { tipos: ['semana', 'mes'], tipo: 'mes' }, filtros: ['f6Cajero', 'f6Forma', 'f6Tipo', 'f6Estado'] },
        7: { pintar: render7, periodo: { tipos: ['dia'], tipo: 'dia' }, filtros: ['f7Cajero', 'f7Forma', 'f7Estado'] },
        8: { pintar: render8, periodo: { tipos: ['mes'], tipo: 'mes', eventos: true }, filtros: ['f8Situacion', 'f8Buscar'] },
        9: { pintar: render9, filtros: ['f9Nivel', 'f9Buscar', 'f9Multa'] }
    };

    var llenarCombos = function () {
        document.querySelectorAll('select[data-catalogo]').forEach(function (s) {
            (CAT[s.dataset.catalogo] || []).forEach(function (o) {
                var op = document.createElement('option');
                op.value = o.id;
                op.textContent = o.nombre;
                s.appendChild(op);
            });
        });
    };

    var iniciar = function (n) {
        var c = CONFIG[n], render = function () { actualizar(n); };
        if (c.periodo) {
            sel[n] = new SelectorPeriodo({ n: n, tipos: c.periodo.tipos, tipo: c.periodo.tipo, limite: c.periodo.eventos ? ANIO_FIN + '-12-31' : HOY, onChange: render });
        }
        var inicial = c.inicial || {};
        if (n === 4) { inicial.f4Corte = HOY; $('f4Corte').max = HOY; $('f4Corte').min = ANIO_INICIO + '-01-01'; }
        var valoresIniciales = function () {
            c.filtros.forEach(function (id) {
                var el = $(id);
                if (el.type === 'checkbox') el.checked = false;
                else el.value = inicial[id] || '';
            });
        };
        valoresIniciales();
        c.filtros.forEach(function (id) {
            var el = $(id);
            el.addEventListener(el.type === 'search' ? 'input' : 'change', render);
        });
        var reiniciarVistas = iniciarVistas(n, render);
        $('btnRestablecer' + n).addEventListener('click', function () {
            valoresIniciales();
            if (sel[n]) sel[n].reiniciar();
            reiniciarVistas();
            render();
        });
        document.querySelector('[data-exportar="' + n + '"]').addEventListener('click', function () {
            exportarExcel($('r' + n), n);
        });
        render();
    };

    var arrancar = function () {
        var tarjeta = document.querySelector('.rg-card');
        if (!tarjeta) return;
        var n = +tarjeta.id.replace('r', '');
        if (!CONFIG[n]) return;
        $('t' + n).textContent = 'Cargando…';
        pedirJson(API + '?action=catalogos').then(function (data) {
            CAT = data;
            HOY = data.hoy;
            ANIO_INICIO = +data.anio_inicio;
            ANIO_FIN = +data.anio_fin_eventos;
            llenarCombos();
            iniciar(n);
        }).catch(function (e) {
            $('t' + n).textContent = '';
            mostrarFallo(n, e.message);
        });
    };

    // Con carga completa llega DOMContentLoaded; al navegar entre reportes por AJAX la página ya está cargada.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', arrancar);
    } else {
        arrancar();
    }
})();
