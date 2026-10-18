/*
|--------------------------------------------------------------------------
| Regla del número de documento por tipo (DNI 8 dígitos, RUC 11, CE, pasaporte...)
|--------------------------------------------------------------------------
| Los largos y el «solo números» salen del mantenimiento «Tipo de documento de identidad»; este ayudante los
| aplica en cualquier formulario que tenga un selector de tipo y un campo de número.
|
|   window.cplDocumento.vincular(selectTipo, inputNumero)   -> limita largo/caracteres mientras se escribe
|   window.cplDocumento.validar(tipo, numero)               -> texto del error, o null si está bien
|   window.cplDocumento.reglas()                            -> Promise con la lista de reglas
|
| «tipo» puede ser el id («1») o la abreviatura («DNI»), según lo que use el selector del formulario.
| En el portal público las reglas las imprime PHP en window.CPL_REGLAS_DOCUMENTO (copia de este mismo archivo:
| portal-intranet/public/assets/js/shared/documento-identidad.js; si se cambia uno, cambiar el otro).
*/
(function () {
    'use strict';

    if (window.cplDocumento) {
        return;
    }

    let reglasCache = Array.isArray(window.CPL_REGLAS_DOCUMENTO) ? window.CPL_REGLAS_DOCUMENTO : null;
    let promesa = null;

    function urlReglas() {
        const base = window.basePath || '';

        return window.CPL_URL_REGLAS_DOCUMENTO || `${base}/tipos_documento_identidad/reglas`;
    }

    function reglas() {
        if (reglasCache) {
            return Promise.resolve(reglasCache);
        }

        if (!promesa) {
            promesa = fetch(urlReglas(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then((r) => r.json())
                .then((r) => { reglasCache = (r && r.ok && Array.isArray(r.data)) ? r.data : []; return reglasCache; })
                .catch(() => { reglasCache = []; return reglasCache; });
        }

        return promesa;
    }

    function buscar(lista, tipo) {
        const t = String(tipo ?? '').trim().toLowerCase();

        if (t === '') {
            return null;
        }

        return lista.find((r) => String(r.id).toLowerCase() === t || String(r.abreviatura).toLowerCase() === t)
            || lista.find((r) => String(r.nombre).toLowerCase() === t)
            || null;
    }

    function mensaje(regla, numero) {
        const etiqueta = regla.abreviatura || regla.nombre;
        const valor = String(numero ?? '').trim();

        if (valor === '') {
            return `Ingresa el número de ${etiqueta}.`;
        }

        if (regla.soloNumeros && !/^\d+$/.test(valor)) {
            return `El ${etiqueta} solo admite números.`;
        }

        if (!regla.soloNumeros && !/^[A-Za-z0-9]+$/.test(valor)) {
            return `El ${etiqueta} solo admite letras y números, sin espacios ni símbolos.`;
        }

        if (valor.length < regla.min || valor.length > regla.max) {
            const esperado = regla.min === regla.max ? `${regla.min}` : `${regla.min} a ${regla.max}`;

            return `El ${etiqueta} debe tener ${esperado} ${regla.soloNumeros ? 'dígitos' : 'caracteres'}.`;
        }

        return null;
    }

    /** Validación inmediata con las reglas ya cargadas (llama antes a reglas() si aún no hay). */
    function validar(tipo, numero) {
        if (!reglasCache) {
            return null;
        }

        const regla = buscar(reglasCache, tipo);

        return regla ? mensaje(regla, numero) : null;
    }

    /** Valor del selector de tipo: admite <select> o un <input> cualquiera. */
    function valorTipo(selector) {
        return selector ? selector.value : '';
    }

    function vincular(selectTipo, inputNumero) {
        if (!inputNumero) {
            return;
        }

        const aplicar = () => {
            const regla = reglasCache ? buscar(reglasCache, valorTipo(selectTipo)) : null;

            if (!regla) {
                inputNumero.removeAttribute('maxlength');
                inputNumero.removeAttribute('inputmode');
                inputNumero.removeAttribute('pattern');

                return;
            }

            inputNumero.maxLength = regla.max;
            inputNumero.setAttribute('inputmode', regla.soloNumeros ? 'numeric' : 'text');
            inputNumero.setAttribute('pattern', regla.soloNumeros ? `\\d{${regla.min},${regla.max}}` : `[A-Za-z0-9]{${regla.min},${regla.max}}`);
            inputNumero.title = mensajeAyuda(regla);

            // Quita lo que ya no cabe con el tipo nuevo.
            const limpio = limpiar(regla, inputNumero.value);
            if (limpio !== inputNumero.value) {
                inputNumero.value = limpio;
            }
        };

        const filtrar = () => {
            const regla = reglasCache ? buscar(reglasCache, valorTipo(selectTipo)) : null;

            if (!regla) {
                return;
            }

            const limpio = limpiar(regla, inputNumero.value);
            if (limpio !== inputNumero.value) {
                inputNumero.value = limpio;
            }
        };

        selectTipo?.addEventListener('change', aplicar);
        inputNumero.addEventListener('input', filtrar);

        reglas().then(aplicar);
    }

    function limpiar(regla, valor) {
        const limpio = regla.soloNumeros ? String(valor).replace(/\D/g, '') : String(valor).replace(/[^A-Za-z0-9]/g, '');

        return limpio.slice(0, regla.max);
    }

    function mensajeAyuda(regla) {
        const esperado = regla.min === regla.max ? `${regla.min}` : `${regla.min} a ${regla.max}`;

        return `${regla.abreviatura || regla.nombre}: ${esperado} ${regla.soloNumeros ? 'dígitos' : 'caracteres (letras y números)'}`;
    }

    window.cplDocumento = { reglas, validar, vincular, ayuda: (tipo) => { const r = reglasCache ? buscar(reglasCache, tipo) : null; return r ? mensajeAyuda(r) : ''; } };

    // Precarga para que validar() ya tenga las reglas cuando el usuario envíe el formulario.
    reglas();
})();
