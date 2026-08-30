<?php
$adminMenu = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'icon' => 'fa-solid fa-table-cells-large',
        'url' => $basePath . '/portal-admin/dashboard.php',
        'permission' => ['mod' => 'dashboard', 'perm' => 'view'],
    ],
    [
        'key' => 'contenido',
        'label' => 'Contenido',
        'icon' => 'fa-regular fa-file-lines',
        'children' => [
            /*[
                'key' => 'tipos_contenido',
                'label' => 'Tipos de contenido',
                'icon' => 'fa-regular fa-clone',
                'url' => $basePath . '/portal-admin/gestion_contenido/tipo.php',
                'permission' => ['mod' => 'tipos_contenido', 'perm' => 'view'],
            ],*/
            [
                'key' => 'etiquetas',
                'label' => 'Etiquetas',
                'icon' => 'fa-solid fa-tags',
                'url' => $basePath . '/portal-admin/gestion_contenido/etiquetas.php',
                'permission' => ['mod' => 'etiquetas', 'perm' => 'view'],
            ],
            [
                'key' => 'publicaciones',
                'label' => 'Publicaciones',
                'icon' => 'fa-regular fa-newspaper',
                'url' => $basePath . '/portal-admin/gestion_contenido/publicaciones.php',
                'permission' => ['mod' => 'publicaciones', 'perm' => 'view'],
            ],
            [
                'key' => 'multimedia',
                'label' => 'Multimedia',
                'icon' => 'fa-regular fa-image',
                'url' => $basePath . '/portal-admin/gestion_contenido/multimedia.php',
                'permission' => ['mod' => 'multimedia', 'perm' => 'view'],
            ],
            [
                'key' => 'documentos',
                'label' => 'Documentos',
                'icon' => 'fa-regular fa-folder',
                'url' => $basePath . '/portal-admin/gestion_contenido/documentos.php',
                'permission' => ['mod' => 'documentos', 'perm' => 'view'],
            ],
            [
                'key' => 'comisiones',
                'label' => 'Comisiones',
                'icon' => 'fa-regular fa-rectangle-list',
                'url' => $basePath . '/portal-admin/gestion_contenido/comisiones.php',
                'permission' => ['mod' => 'comisiones', 'perm' => 'view'],
            ],

        ]
    ],
    [
        'key' => 'estructura',
        'label' => 'Estructura',
        'icon' => 'fa-solid fa-sitemap',
        'children' => [
            /*[
                'key' => 'menu_portal',
                'label' => 'Menú del portal',
                'icon' => 'fa-solid fa-bars',
                'url' => $basePath . '/portal-admin/estructura/menu_portal.php',
                'permission' => ['mod' => 'menu_portal', 'perm' => 'view'],
            ],*/
            [
                'key' => 'pagina_inicio',
                'label' => 'Página de inicio',
                'icon' => 'fa-solid fa-house',
                'url' => $basePath . '/portal-admin/estructura/pagina_inicio.php',
                'permission' => ['mod' => 'pagina_inicio', 'perm' => 'view'],
            ],
            /*[
                'key' => 'paginas_institucionales',
                'label' => 'Páginas del portal',
                'icon' => 'fa-regular fa-file',
                'url' => $basePath . '/portal-admin/estructura/pagina_portal.php',
                'permission' => ['mod' => 'paginas_institucionales', 'perm' => 'view'],
            ],*/
            [
                'key' => 'identidad_visual',
                'label' => 'Identidad visual',
                'icon' => 'fa-solid fa-palette',
                'url' => $basePath . '/portal-admin/Sistema_Seguridad/configuracion.php',
                'permission' => ['mod' => 'identidad_visual', 'perm' => 'view'],
            ],
        ]
    ],
    [
        'key' => 'agenda',
        'label' => 'Agenda',
        'icon' => 'fa-regular fa-calendar',
        'url' => $basePath . '/portal-admin/agenda.php',
        'permission' => ['mod' => 'agenda', 'perm' => 'view'],
    ],
    [
        'key' => 'ambientes',
        'label' => 'Ambientes',
        'icon' => 'fa-solid fa-building',
        'url' => $basePath . '/portal-admin/ambiente/ambiente.php',
        'permission' => ['mod' => 'ambientes', 'perm' => 'view'],
    ],
    [
        'key' => 'bolsa_laboral',
        'label' => 'Bolsa laboral',
        'icon' => 'fa-solid fa-briefcase',
        'url' => $basePath . '/portal-admin/gestion_contenido/bolsa_laboral.php',
        'permission' => ['mod' => 'bolsa_laboral', 'perm' => 'view'],
    ],
    [
        'key' => 'gestion_operativa',
        'label' => 'Gestión operativa',
        'icon' => 'fa-solid fa-clipboard-list',
        'children' => [
            [
                'key' => 'tramites',
                'label' => 'Trámites',
                'icon' => 'fa-regular fa-rectangle-list',
                'url' => $basePath . '/portal-admin/tramites.php',
                'permission' => ['mod' => 'tramites', 'perm' => 'view'],
            ],
            [
                'key' => 'tipo_tramites',
                'label' => 'Tipo de Trámites',
                'icon' => 'fa-solid fa-list-check',
                'url' => $basePath . '/portal-admin/gestion_operativa/tipo_tramites.php',
                'permission' => ['mod' => 'tipo_tramites', 'perm' => 'view'],
            ],
            [
                'key' => 'mesa_partes',
                'label' => 'Mesa de Partes',
                'icon' => 'fa-solid fa-inbox',
                'url' => $basePath . '/portal-admin/gestion_operativa/mesa_partes.php',
                'permission' => ['mod' => 'mesa_partes', 'perm' => 'view'],
            ],
            [
                'key' => 'gestion_tickets',
                'label' => 'Tickets',
                'icon' => 'fa-solid fa-ticket',
                'url' => $basePath . '/portal-admin/gestion_operativa/tickets.php',
                'permission' => ['mod' => 'gestion_tickets', 'perm' => 'view'],
            ],
        ],
    ],
    [
        'key' => 'sistema',
        'label' => 'Sistema',
        'icon' => 'fa-solid fa-cogs',
        'children' => [
            [
                'key' => 'gestion_usuarios',
                'label' => 'Gestión de usuarios',
                'icon' => 'fa-solid fa-users',
                'url' => $basePath . '/portal-admin/Sistema_Seguridad/Usuarios.php',
                'permission' => ['mod' => 'gestion_usuarios', 'perm' => 'view'],
            ],
            [
                'key' => 'gestion_cargos',
                'label' => 'Gestión de cargos',
                'icon' => 'fa-solid fa-user-tag',
                'url' => $basePath . '/portal-admin/Sistema_Seguridad/Roles.php',
                'permission' => ['mod' => 'gestion_cargos', 'perm' => 'view'],
            ],
            [
                'key' => 'gestion_permisos',
                'label' => 'Permisos',
                'icon' => 'fa-solid fa-key',
                'url' => $basePath . '/portal-admin/Sistema_Seguridad/Permisos.php',
                'permission' => ['mod' => 'gestion_permisos', 'perm' => 'view'],
            ],
            [
                'key' => 'accesos_rapidos',
                'label' => 'Accesos rápidos',
                'icon' => 'fa-solid fa-bolt',
                'url' => $basePath . '/portal-admin/Sistema_Seguridad/Banners_AccesosRapidos.php',
                'permission' => ['mod' => 'accesos_rapidos', 'perm' => 'view'],
            ],

        ]
    ],
];
