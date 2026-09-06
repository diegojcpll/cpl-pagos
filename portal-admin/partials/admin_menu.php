<?php

/** @var string $basePath */

$adminMenu = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'icon' => 'fa-solid fa-table-cells-large',
        'url' => $basePath . '/portal-admin/dashboard.php',
        'permission' => ['mod' => 'dashboard', 'perm' => 'view'],
        'area' => 'portal_web',
    ],
    [
        'area' => 'portal_web',
        'key' => 'contenido',
        'label' => 'Contenido',
        'icon' => 'fa-regular fa-file-lines',
        'children' => [
            [
                'key' => 'agenda',
                'label' => 'Agenda',
                'icon' => 'fa-regular fa-calendar',
                'url' => $basePath
                    . '/portal-admin/agenda.php',
                'permission' => [
                    'mod' => 'agenda',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'bolsa_laboral',
                'label' => 'Bolsa laboral',
                'icon' => 'fa-solid fa-briefcase',
                'url' => $basePath
                    . '/portal-admin/gestion_contenido/'
                    . 'bolsa_laboral.php',
                'permission' => [
                    'mod' => 'bolsa_laboral',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'comisiones',
                'label' => 'Comisiones',
                'icon' => 'fa-regular fa-rectangle-list',
                'url' => $basePath
                    . '/portal-admin/gestion_contenido/'
                    . 'comisiones.php',
                'permission' => [
                    'mod' => 'comisiones',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'documentos',
                'label' => 'Documentos institucionales',
                'icon' => 'fa-regular fa-folder',
                'url' => $basePath
                    . '/portal-admin/gestion_contenido/'
                    . 'documentos.php',
                'permission' => [
                    'mod' => 'documentos',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'multimedia',
                'label' => 'Multimedia',
                'icon' => 'fa-regular fa-image',
                'url' => $basePath
                    . '/portal-admin/gestion_contenido/'
                    . 'multimedia.php',
                'permission' => [
                    'mod' => 'multimedia',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'publicaciones',
                'label' => 'Publicaciones',
                'icon' => 'fa-regular fa-newspaper',
                'url' => $basePath
                    . '/portal-admin/gestion_contenido/'
                    . 'publicaciones.php',
                'permission' => [
                    'mod' => 'publicaciones',
                    'perm' => 'view',
                ],
            ],


        ],

    ],

    [
        'area' => 'portal_web',
        'key' => 'gestion_operativa',
        'label' => 'Gestión operativa',
        'icon' => 'fa-solid fa-clipboard-list',
        'children' => [

            [
                'key' => 'mesa_partes',
                'label' => 'Mesa de partes',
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

            [
                'key' => 'tramites',
                'label' => 'Trámites',
                'icon' => 'fa-regular fa-rectangle-list',
                'url' => $basePath . '/portal-admin/tramites.php',
                'permission' => ['mod' => 'tramites', 'perm' => 'view'],
            ],

        ],
    ],

    [
        'area' => 'portal_web',
        'key' => 'configuracion',
        'label' => 'Configuración',
        'icon' => 'fa-solid fa-sliders',
        'children' => [
            [
                'key' => 'accesos_rapidos',
                'label' => 'Banners y accesos rápidos',
                'icon' => 'fa-solid fa-images',
                'url' => $basePath
                    . '/portal-admin/Sistema_Seguridad/'
                    . 'Banners_AccesosRapidos.php',
                'permission' => [
                    'mod' => 'accesos_rapidos',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'pagina_inicio',
                'label' => 'Página de Inicio',
                'icon' => 'fa-solid fa-house',
                'url' => $basePath
                    . '/portal-admin/estructura/'
                    . 'pagina_inicio.php',
                'permission' => [
                    'mod' => 'pagina_inicio',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'identidad_visual',
                'label' => 'Identidad visual',
                'icon' => 'fa-solid fa-palette',
                'url' => $basePath
                    . '/portal-admin/Sistema_Seguridad/'
                    . 'configuracion.php',
                'permission' => [
                    'mod' => 'identidad_visual',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'ambientes',
                'label' => 'Ambientes',
                'icon' => 'fa-solid fa-building',
                'url' => $basePath
                    . '/portal-admin/ambiente/'
                    . 'ambiente.php',
                'permission' => [
                    'mod' => 'ambientes',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'gestion_cargos',
                'label' => 'Cargos',
                'icon' => 'fa-solid fa-user-tag',
                'url' => $basePath
                    . '/portal-admin/Sistema_Seguridad/'
                    . 'Roles.php',
                'permission' => [
                    'mod' => 'gestion_cargos',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'etiquetas',
                'label' => 'Etiquetas',
                'icon' => 'fa-solid fa-tags',
                'url' => $basePath
                    . '/portal-admin/gestion_contenido/'
                    . 'etiquetas.php',
                'permission' => [
                    'mod' => 'etiquetas',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'tipo_tramites',
                'label' => 'Tipo de trámites',
                'icon' => 'fa-solid fa-list-check',
                'url' => $basePath
                    . '/portal-admin/gestion_operativa/'
                    . 'tipo_tramites.php',
                'permission' => [
                    'mod' => 'tipo_tramites',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'gestion_usuarios',
                'label' => 'Usuarios',
                'icon' => 'fa-solid fa-users',
                'url' => $basePath
                    . '/portal-admin/Sistema_Seguridad/'
                    . 'Usuarios.php',
                'permission' => [
                    'mod' => 'gestion_usuarios',
                    'perm' => 'view',
                ],
            ],
            [
                'key' => 'gestion_permisos',
                'label' => 'Asignar permisos',
                'icon' => 'fa-solid fa-key',
                'url' => $basePath
                    . '/portal-admin/Sistema_Seguridad/'
                    . 'Permisos.php',
                'permission' => [
                    'mod' => 'gestion_permisos',
                    'perm' => 'view',
                ],
            ],
        ],
    ],






    /*
|--------------------------------------------------------------------------
| Módulo Colegiatura
|--------------------------------------------------------------------------
*/

    [
        'area' => 'colegiatura',
        'key' => 'colegiatura',
        'label' => 'Colegiatura',
        'icon' => 'fa-solid fa-id-card-clip',
        'children' => [
            [
                'key' => 'ubigeo',
                'label' => 'Ubigeo',
                'icon' => 'fa-solid fa-location-dot',
                'url' => $basePath
                    . '/portal-admin/colegiatura/'
                    . 'ubigeo.php',
            ],
            [
                'key' => 'aseguradora',
                'label' => 'Aseguradora',
                'icon' => 'fa-solid fa-shield-halved',
                'url' => $basePath
                    . '/portal-admin/colegiatura/'
                    . 'aseguradora.php',
            ],
        ],
    ],

    /*
|--------------------------------------------------------------------------
| Módulo Eventos
|--------------------------------------------------------------------------
*/

    [
        'area' => 'eventos',
        'key' => 'eventos',
        'label' => 'Eventos',
        'icon' => 'fa-solid fa-calendar-days',
        'children' => [
            [
                'key' => 'tipo_evento',
                'label' => 'Tipo de Evento',
                'icon' => 'fa-solid fa-list',
                'url' => $basePath
                    . '/portal-admin/eventos/'
                    . 'tipo_evento.php',
            ],
            [
                'key' => 'regiones',
                'label' => 'Regiones',
                'icon' => 'fa-solid fa-map-location-dot',
                'url' => $basePath
                    . '/portal-admin/eventos/'
                    . 'regiones.php',
            ],
        ],
    ],

    /*
|--------------------------------------------------------------------------
| Módulo Pagos
|--------------------------------------------------------------------------
*/

    [
        'area' => 'pagos',
        'key' => 'pagos',
        'label' => 'Pagos',
        'icon' => 'fa-solid fa-money-check-dollar',
        'children' => [
            [
                'key' => 'persona',
                'label' => 'Persona',
                'icon' => 'fa-solid fa-user',
                'url' => $basePath
                    . '/portal-admin/pagos/'
                    . 'personas.php',
            ],
            [
                'key' => 'cliente',
                'label' => 'Cliente',
                'icon' => 'fa-solid fa-user-tie',
                'url' => $basePath
                    . '/portal-admin/pagos/'
                    . 'clientes.php',
            ],
            [
                'key' => 'colegiado_pago',
                'label' => 'Colegiado',
                'icon' => 'fa-solid fa-address-card',
                'url' => $basePath
                    . '/portal-admin/pagos/'
                    . 'colegiados.php',
            ],
            [
                'key' => 'concepto_cobro',
                'label' => 'Concepto de Cobro',
                'icon' => 'fa-solid fa-file-invoice-dollar',
                'url' => $basePath
                    . '/portal-admin/pagos/'
                    . 'conceptos_cobro.php',
            ],
            [
                'key' => 'forma_pago',
                'label' => 'Forma de Pago',
                'icon' => 'fa-solid fa-credit-card',
                'url' => $basePath
                    . '/portal-admin/pagos/'
                    . 'formas_pago.php',
            ],
            [
                'key' => 'tipo_comprobante_pago',
                'label' => 'Tipo de Comprobante de Pago',
                'icon' => 'fa-solid fa-receipt',
                'url' => $basePath
                    . '/portal-admin/pagos/'
                    . 'tipos_comprobante.php',
            ],
            [
                'key' => 'tipo_documento_identidad',
                'label' => 'Tipo de Documento de Identidad',
                'icon' => 'fa-solid fa-id-badge',
                'url' => $basePath
                    . '/portal-admin/pagos/'
                    . 'tipos_documento_identidad.php',
            ],
        ],
    ],



    /*
|--------------------------------------------------------------------------
| Módulo Gestión de Colegiado
|--------------------------------------------------------------------------
*/

    [
        'area' => 'colegiatura',
        'key' => 'gestion_colegiado',
        'label' => 'Gestión de colegiado',
        'icon' => 'fa-solid fa-address-card',
        'children' => [
            [
                'key' => 'categorias',
                'label' => 'Categorías',
                'icon' => 'fa-solid fa-tags',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/categorias.php',
            ],

            [
                'key' => 'estados_habilitacion',
                'label' => 'Estados de habilitación',
                'icon' => 'fa-solid fa-user-check',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'estados_habilitacion.php',
            ],

            [
                'key' => 'grados_academicos',
                'label' => 'Grados académicos',
                'icon' => 'fa-solid fa-graduation-cap',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'grados_academicos.php',
            ],

            [
                'key' => 'situaciones_laborales',
                'label' => 'Situaciones laborales',
                'icon' => 'fa-solid fa-briefcase',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'situaciones_laborales.php',
            ],

            [
                'key' => 'datos_generales',
                'label' => 'Datos generales',
                'icon' => 'fa-solid fa-user-gear',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'datos_generales.php',
            ],

            [
                'key' => 'familiar',
                'label' => 'Familiar',
                'icon' => 'fa-solid fa-people-roof',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'familiar.php',
            ],

            [
                'key' => 'vinculo_familiar',
                'label' => 'Vínculo familiar',
                'icon' => 'fa-solid fa-link',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'vinculo_familiar.php',
            ],

            [
                'key' => 'informacion_laboral',
                'label' => 'Información laboral',
                'icon' => 'fa-solid fa-building-user',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'informacion_laboral.php',
            ],

            [
                'key' => 'nacionalidades',
                'label' => 'Nacionalidades',
                'icon' => 'fa-solid fa-flag',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'nacionalidades.php',
            ],

            [
                'key' => 'centros_estudio',
                'label' => 'Centros de estudio',
                'icon' => 'fa-solid fa-school',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'centros_estudio.php',
            ],

            [
                'key' => 'formaciones_profesionales',
                'label' => 'Formación profesional',
                'icon' => 'fa-solid fa-user-graduate',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'formaciones_profesionales.php',
            ],

            [
                'key' => 'requisitos',
                'label' => 'Requisitos',
                'icon' => 'fa-solid fa-clipboard-check',
                'url' => $basePath
                    . '/portal-admin/gestion_colegiado/'
                    . 'requisitos.php',
            ],
        ],
    ],










];
