/**
 * Monitor de Permisos
 * Verifica periódicamente si los permisos del usuario han cambiado
 * y recarga la página si es necesario
 */

(function () {
    'use strict';

    const REFRESH_INTERVAL = 30000; // 30 segundos
    // const BASE_PATH = window.basePath || '/portal_cpl_1';
    const BASE_PATH = window.basePath;
    const API_ENDPOINT = BASE_PATH + '/api/permisos.php?action=refrescar';

    // Almacenar un hash de los permisos actuales
    let permissionsHash = null;

    /**
     * Generar un hash simple de los permisos
     */
    function hashPermissions(permisos) {
        try {
            const str = JSON.stringify(permisos);
            let hash = 0;
            for (let i = 0; i < str.length; i++) {
                const char = str.charCodeAt(i);
                hash = ((hash << 5) - hash) + char;
                hash = hash & hash; // Convert to 32bit integer
            }
            return hash.toString();
        } catch (e) {
            return null;
        }
    }

    /**
     * Verificar si los permisos han cambiado
     */
    async function checkPermissions() {
        try {
            const url = API_ENDPOINT;
            console.log('[PermissionsMonitor] Verificando permisos desde:', url);

            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });

            console.log('[PermissionsMonitor] Respuesta HTTP:', response.status, response.statusText);

            if (!response.ok) {
                // Si no está autenticado, probablemente sesión expirada
                if (response.status === 401 || response.status === 403) {
                    console.warn('[PermissionsMonitor] Sesión expirada. Redirigiendo a login...');
                    window.location.href = BASE_PATH + '/login_admin.php';
                }
                return;
            }

            const data = await response.json();
            console.log('[PermissionsMonitor] Datos recibidos:', data);

            if (data.success && data.data) {
                const newHash = hashPermissions(data.data);
                console.log('[PermissionsMonitor] Hash anterior:', permissionsHash, '| Hash nuevo:', newHash);

                // Si es la primera ejecución, solo guardar el hash
                if (permissionsHash === null) {
                    permissionsHash = newHash;
                    console.log('[PermissionsMonitor] Primera ejecución - hash registrado');
                    return;
                }

                // Si el hash cambió, mostrar notificación y ofrecer recargar
                if (permissionsHash !== newHash) {
                    permissionsHash = newHash;
                    console.log('[PermissionsMonitor] ¡Permisos han cambiado!');
                    notifyPermissionsChanged();
                } else {
                    console.log('[PermissionsMonitor] Sin cambios en permisos');
                }
            } else {
                console.warn('[PermissionsMonitor] Respuesta sin datos válidos:', data);
            }
        } catch (e) {
            console.error('[PermissionsMonitor] Error verificando permisos:', e);
        }
    }

    /**
     * Notificar al usuario que sus permisos han cambiado
     */
    function notifyPermissionsChanged() {
        // Opción 1: Mostrar una notificación flotante
        showNotification();

        // Opción 2: Recargar automáticamente después de 5 segundos
        // setTimeout(() => {
        //     window.location.reload();
        // }, 5000);
    }

    /**
     * Mostrar una notificación flotante
     */
    function showNotification() {
        if (!document.getElementById('permissions-toast-styles')) {
            const style = document.createElement('style');
            style.id = 'permissions-toast-styles';

            style.textContent = `
                    .toast {
                        position: fixed;
                        top: 22px;
                        right: 22px;
                        z-index: 1200;

                        min-width: 420px;
                        max-width: 500px;

                        display: flex;
                        align-items: center;
                        gap: 16px;

                        padding: 18px 20px;
                        border-radius: 22px;

                        background: #ffffff;
                        border: 2px solid transparent;

                        box-shadow: 0 10px 30px rgba(0,0,0,.06);

                        opacity: 0;
                        transform: translateY(-10px);
                        pointer-events: none;
                        transition: all .25s ease;
                    }

                    .toast.is-visible {
                        opacity: 1;
                        transform: translateY(0);
                        pointer-events: auto;
                    }

                    .toast i {
                        font-size: 38px;
                        flex-shrink: 0;
                        color: #EA580C;
                    }

                    .toast span {
                        display: flex;
                        flex-direction: column;
                        line-height: 1.2;
                        font-size: 15px;
                        font-weight: 500;
                        color: #EA580C;
                    }

                    .toast span strong {
                        font-size: 18px;
                        font-weight: 700;
                        margin-bottom: 4px;
                    }

                    .toast--warning {
                        background: #FFF7ED;
                        border-color: #FDBA74;
                    }
                `;

            document.head.appendChild(style);
        }
        // Evitar duplicados
        const existing = document.getElementById('permissions-notification');
        if (existing) existing.remove();

        const notification = document.createElement('div');
        notification.id = 'permissions-notification';
        notification.className = 'toast toast--warning is-visible';

        notification.innerHTML = `
            <i class="fa-solid fa-triangle-exclamation"></i>

            <span>
                <strong>¡Aviso!</strong>
                Tus permisos se han actualizado.
            </span>

            <button id="reload-btn" style="
                margin-left:auto;
                background:#EA580C;
                color:white;
                border:none;
                padding:8px 14px;
                border-radius:999px;
                font-size:13px;
                font-weight:600;
                cursor:pointer;
                transition:0.2s;
            ">
                Recargar
            </button>
        `;

        document.body.appendChild(notification);

        document.getElementById('reload-btn').addEventListener('click', () => {
            window.location.reload();
        });

        // Auto cerrar
        setTimeout(() => {
            notification.classList.remove('is-visible');

            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 250);
        }, 30000);
    }

    /**
     * Iniciar el monitor
     */
    function init() {
        console.log('[PermissionsMonitor] Inicializando...');
        console.log('[PermissionsMonitor] basePath:', BASE_PATH);
        console.log('[PermissionsMonitor] endpoint:', API_ENDPOINT);

        // Hacer una verificación inicial
        checkPermissions();

        // Luego verificar cada X segundos
        setInterval(checkPermissions, REFRESH_INTERVAL);

        console.log('[PermissionsMonitor] Iniciado - verificando cada ' + (REFRESH_INTERVAL / 1000) + ' segundos');
    }

    // Iniciar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
