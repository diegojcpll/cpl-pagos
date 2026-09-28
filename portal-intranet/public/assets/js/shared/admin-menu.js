document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('adminSidebar');
    const layout = document.getElementById('adminLayout');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const menuButtons = document.querySelectorAll('[data-toggle-menu]');

    const sidebarBody = sidebar?.querySelector(
        '.admin-sidebar__body'
    );

    const sidebarScrollKey =
        'cpl-admin-sidebar-scroll-top';

    if (sidebarBody) {
        /*
         * La restauración de scroll ya no ocurre aquí (DOMContentLoaded llega
         * tarde y se veía como un salto visible) -- ahora es un script inline
         * en admin_sidebar.php que corre apenas existe .admin-sidebar__body,
         * antes del primer pintado. Este bloque solo guarda la posición.
         */

        /*
         * Guardar la posición mientras el usuario desplaza
         * el cuerpo del menú lateral.
         */
        sidebarBody.addEventListener(
            'scroll',
            function () {
                sessionStorage.setItem(
                    sidebarScrollKey,
                    String(sidebarBody.scrollTop)
                );
            },
            {
                passive: true
            }
        );

        /*
         * Guardar inmediatamente antes de navegar.
         */
        sidebarBody.addEventListener(
            'click',
            function (event) {
                const link = event.target.closest('a[href]');

                if (!link) {
                    return;
                }

                sessionStorage.setItem(
                    sidebarScrollKey,
                    String(sidebarBody.scrollTop)
                );
            },
            true
        );

        /*
         * Respaldo para recargas, historial y cierre
         * de la página actual.
         */
        window.addEventListener(
            'pagehide',
            function () {
                sessionStorage.setItem(
                    sidebarScrollKey,
                    String(sidebarBody.scrollTop)
                );
            }
        );
    }

    menuButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (!sidebar || sidebar.classList.contains('is-collapsed')) {
                return;
            }

            const group = button.closest('.admin-sidebar__group');

            if (!group) {
                return;
            }

            const isOpen = group.classList.contains('is-open');

            /*
             * Menú de 3 niveles (colegiado/Colegiatura > Administrar/etc. >
             * ítem, ver admin_sidebar.php): solo se cierran los grupos
             * "hermanos" (mismo contenedor padre) — nunca los ancestros, o un
             * subgrupo se cerraría a sí mismo (y a su padre) justo al abrirse.
             * El padre de un grupo de nivel superior es <nav>; el de un
             * subgrupo es el <div class="admin-sidebar__submenu"> del grupo
             * que lo contiene — en ambos casos, "hermanos" son los
             * .admin-sidebar__group que son hijos directos de ese mismo padre.
             */
            Array.from(group.parentElement.children)
                .filter(function (item) {
                    return item !== group && item.classList.contains('admin-sidebar__group');
                })
                .forEach(function (item) {
                    item.classList.remove('is-open');

                    const otherButton = item.querySelector(':scope > [data-toggle-menu]');
                    if (otherButton) {
                        otherButton.setAttribute('aria-expanded', 'false');
                    }
                });

            if (isOpen) {
                group.classList.remove('is-open');
                button.setAttribute('aria-expanded', 'false');
            } else {
                group.classList.add('is-open');
                button.setAttribute('aria-expanded', 'true');
            }
        });
    });

    if (sidebar && layout && sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('is-collapsed');
            layout.classList.toggle('sidebar-collapsed');

            if (sidebar.classList.contains('is-collapsed')) {
                document.querySelectorAll('.admin-sidebar__group').forEach(function (group) {
                    group.classList.remove('is-open');

                    const button = group.querySelector(':scope > [data-toggle-menu]');
                    if (button) {
                        button.setAttribute('aria-expanded', 'false');
                    }
                });
            } else {
                // Con 3 niveles puede haber un grupo activo Y un subgrupo activo
                // dentro de él (ver admin_sidebar.php) — se reabren todos, no
                // solo el primero que aparece en el documento.
                document.querySelectorAll('.admin-sidebar__group.has-active').forEach(function (activeGroup) {
                    activeGroup.classList.add('is-open');

                    const activeButton = activeGroup.querySelector(':scope > [data-toggle-menu]');
                    if (activeButton) {
                        activeButton.setAttribute('aria-expanded', 'true');
                    }
                });
            }
        });
    }

    const userDropdownToggle = document.querySelector('.admin-topbar__user-toggle');
    const userDropdown = userDropdownToggle ? userDropdownToggle.closest('.admin-topbar__user-dropdown') : null;

    if (userDropdownToggle && userDropdown) {
        userDropdownToggle.addEventListener('click', function (event) {
            event.stopPropagation();
            const isOpen = userDropdown.classList.toggle('open');
            userDropdownToggle.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('.admin-topbar__user-dropdown')) {
                userDropdown.classList.remove('open');
                userDropdownToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
});