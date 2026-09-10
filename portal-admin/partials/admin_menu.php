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
| Módulo Colegiatura: Colegiado / Colegiatura
|--------------------------------------------------------------------------
|
| Reordenado según "Reoordenar Intranet.docx" (pedido del docente): lo que
| antes era un solo submenú plano ("Gestión de colegiado") se separa en 2
| ramas — datos/perfil del colegiado (key 'colegiado') vs. el proceso de
| colegiatura en sí (key 'colegiatura') — cada una con sus propios
| subgrupos (Administrar / Información del colegiado / Requisitos / etc.),
| vía la clave 'groups' (en vez de 'children' plano). Los ítems con
| 'disabled' => true son funcionalidad que pide el documento pero que
| todavía no tiene página construida (Sanciones, Expediente, Constancias,
| etc.) — se muestran deshabilitados ("Próximamente") para reflejar la
| estructura completa que pidió el docente sin enlazar a nada roto.
| Ubigeo/Aseguradora no aparecen en el documento — se conservan en un
| grupo aparte ("Otros catálogos") para no perder acceso a ellas.
*/

    [
        'area' => 'colegiatura',
        'key' => 'colegiado',
        'label' => 'Colegiado',
        'icon' => 'fa-solid fa-address-card',
        'groups' => [
            [
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'grados_academicos', 'label' => 'Tipo de grado académico', 'icon' => 'fa-solid fa-graduation-cap', 'url' => $basePath . '/portal-admin/gestion_colegiado/grados_academicos.php'],
                    ['key' => 'vinculo_familiar', 'label' => 'Tipo de vínculo familiar', 'icon' => 'fa-solid fa-link', 'url' => $basePath . '/portal-admin/gestion_colegiado/vinculo_familiar.php'],
                    ['key' => 'situaciones_laborales', 'label' => 'Tipo de situación laboral', 'icon' => 'fa-solid fa-briefcase', 'url' => $basePath . '/portal-admin/gestion_colegiado/situaciones_laborales.php'],
                ],
            ],
            [
                'label' => 'Información del colegiado',
                'items' => [
                    ['key' => 'datos_generales', 'label' => 'Datos del colegiado', 'icon' => 'fa-solid fa-user-gear', 'url' => $basePath . '/portal-admin/gestion_colegiado/datos_generales.php'],
                    ['key' => 'formaciones_profesionales', 'label' => 'Formación profesional', 'icon' => 'fa-solid fa-user-graduate', 'url' => $basePath . '/portal-admin/gestion_colegiado/formaciones_profesionales.php'],
                    ['key' => 'centros_estudio', 'label' => 'Centros de estudios', 'icon' => 'fa-solid fa-school', 'url' => $basePath . '/portal-admin/gestion_colegiado/centros_estudio.php'],
                    ['key' => 'familiar', 'label' => 'Familiares', 'icon' => 'fa-solid fa-people-roof', 'url' => $basePath . '/portal-admin/gestion_colegiado/familiar.php'],
                    ['key' => 'centro_laboral', 'label' => 'Centro laboral', 'icon' => 'fa-solid fa-building', 'disabled' => true],
                    ['key' => 'informacion_laboral', 'label' => 'Información laboral', 'icon' => 'fa-solid fa-building-user', 'url' => $basePath . '/portal-admin/gestion_colegiado/informacion_laboral.php'],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    ['key' => 'sanciones', 'label' => 'Sanciones', 'icon' => 'fa-solid fa-gavel', 'disabled' => true],
                    [
                        'key' => 'miembros_vitalicios',
                        'label' => 'Miembros vitalicios',
                        'icon' => 'fa-solid fa-user-clock',
                        'url' => $basePath . '/portal-admin/gestion_colegiado/miembros_vitalicios.php',
                        'permission' => [
                            'mod' => 'miembros_vitalicios',
                            'perm' => 'view',
                        ],
                    ],
                    ['key' => 'reportes_colegiado', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
                ],
            ],
        ],
    ],

    [
        'area' => 'colegiatura',
        'key' => 'colegiatura',
        'label' => 'Colegiatura',
        'icon' => 'fa-solid fa-id-card-clip',
        'groups' => [
            [
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'requisitos', 'label' => 'Requisitos', 'icon' => 'fa-solid fa-clipboard-check', 'url' => $basePath . '/portal-admin/gestion_colegiado/requisitos.php'],
                    ['key' => 'categorias', 'label' => 'Categorías', 'icon' => 'fa-solid fa-tags', 'url' => $basePath . '/portal-admin/gestion_colegiado/categorias.php'],
                    ['key' => 'estados_habilitacion', 'label' => 'Estado de habilitación', 'icon' => 'fa-solid fa-user-check', 'url' => $basePath . '/portal-admin/gestion_colegiado/estados_habilitacion.php'],
                    ['key' => 'nacionalidades', 'label' => 'Nacionalidades', 'icon' => 'fa-solid fa-flag', 'url' => $basePath . '/portal-admin/gestion_colegiado/nacionalidades.php'],
                    ['key' => 'config_constancias', 'label' => 'Configuración de constancias', 'icon' => 'fa-solid fa-file-signature', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Requisitos',
                'items' => [
                    ['key' => 'establecer_requisitos', 'label' => 'Establecer requisitos', 'icon' => 'fa-solid fa-square-check', 'disabled' => true],
                    ['key' => 'ver_requisitos', 'label' => 'Ver requisitos', 'icon' => 'fa-solid fa-eye', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Expediente del colegiado',
                'items' => [
                    ['key' => 'expediente', 'label' => 'Expediente', 'icon' => 'fa-solid fa-folder-open', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Incorporación',
                'items' => [
                    ['key' => 'incorporar_colegiados', 'label' => 'Incorporar colegiados', 'icon' => 'fa-solid fa-user-plus', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Constancias',
                'items' => [
                    ['key' => 'generar_constancias', 'label' => 'Generar constancias', 'icon' => 'fa-solid fa-file-invoice', 'disabled' => true],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    ['key' => 'reportes_colegiatura', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Otros catálogos',
                'items' => [
                    ['key' => 'ubigeo', 'label' => 'Ubigeo', 'icon' => 'fa-solid fa-location-dot', 'url' => $basePath . '/portal-admin/colegiatura/ubigeo.php'],
                    ['key' => 'aseguradora', 'label' => 'Aseguradora', 'icon' => 'fa-solid fa-shield-halved', 'url' => $basePath . '/portal-admin/colegiatura/aseguradora.php'],
                ],
            ],
        ],
    ],

    /*
|--------------------------------------------------------------------------
| Módulo Eventos
|--------------------------------------------------------------------------
*/

    /*
    | Reordenado según "Reoordenar Intranet.docx" (pedido del docente,
    | misma técnica ya usada en Colegiatura: 'groups' en vez de
    | 'children' plano, para el subgrupo "Eventos"/"Asamblea General").
    | Ningún ítem del documento tiene página construida todavía — se
    | marcan 'disabled' => true (badge "Pronto" en el sidebar) en vez de
    | enlazar a algo roto. Tipo de Evento/Regiones no están en el
    | documento — se conservan en "Otros catálogos" para no perder acceso.
    */
    [
        'area' => 'eventos',
        'key' => 'eventos',
        'label' => 'Eventos',
        'icon' => 'fa-solid fa-calendar-days',
        'groups' => [
            [
                'label' => 'Eventos',
                'items' => [
                    ['key' => 'gestionar_eventos', 'label' => 'Gestionar eventos', 'icon' => 'fa-solid fa-calendar-check', 'disabled' => true],
                    ['key' => 'inscripcion_eventos', 'label' => 'Inscripción', 'icon' => 'fa-solid fa-user-plus', 'disabled' => true],
                    ['key' => 'reportes_eventos', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Asamblea General',
                'items' => [
                    ['key' => 'convocatoria_asamblea', 'label' => 'Convocatoria', 'icon' => 'fa-solid fa-bullhorn', 'disabled' => true],
                    ['key' => 'asistencias_asamblea', 'label' => 'Asistencias', 'icon' => 'fa-solid fa-clipboard-check', 'disabled' => true],
                    ['key' => 'reportes_asamblea', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    ['key' => 'reportes_estadisticas_eventos', 'label' => 'Reportes y estadísticas', 'icon' => 'fa-solid fa-chart-line', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Otros catálogos',
                'items' => [
                    ['key' => 'tipo_evento', 'label' => 'Tipo de Evento', 'icon' => 'fa-solid fa-list', 'url' => $basePath . '/portal-admin/eventos/tipo_evento.php'],
                    ['key' => 'regiones', 'label' => 'Regiones', 'icon' => 'fa-solid fa-map-location-dot', 'url' => $basePath . '/portal-admin/eventos/regiones.php'],
                ],
            ],
        ],
    ],

    /*
|--------------------------------------------------------------------------
| Módulo Pagos
|--------------------------------------------------------------------------
*/

    /*
    | Reordenado según "Reoordenar Intranet.docx" (mismo criterio ya
    | usado en Colegiatura/Eventos: 'groups' en vez de 'children' plano).
    | 3 de los 7 ítems del documento ("Gestionar pagos del colegiado",
    | "Gestionar medio de pagos", "Gestionar concepto de cobro") ya
    | tienen página — son, por nombre y propósito, las mismas páginas
    | "Colegiado"/"Forma de Pago"/"Concepto de Cobro" que ya existían
    | (todas siguen siendo placeholders "Módulo pendiente de
    | implementación", igual que Tipo de Evento en Eventos — se enlazan
    | igual, no se marcan 'disabled'). El resto ("Reportes" x2,
    | "Contabilidad", "Gestionar pagos de eventos") no tiene página
    | todavía. Persona/Cliente/Tipo de Comprobante de Pago/Tipo de
    | Documento de Identidad no están en el documento — se conservan en
    | "Otros catálogos" para no perder acceso.
    */
    [
        'area' => 'pagos',
        'key' => 'pagos',
        'label' => 'Pagos',
        'icon' => 'fa-solid fa-money-check-dollar',
        'groups' => [
            [
                'label' => 'Colegiado',
                'items' => [
                    ['key' => 'colegiado_pago', 'label' => 'Gestionar pagos del colegiado', 'icon' => 'fa-solid fa-address-card', 'url' => $basePath . '/portal-admin/pagos/colegiados.php'],
                    ['key' => 'reportes_pagos_colegiado', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Eventos',
                'items' => [
                    ['key' => 'gestionar_pagos_eventos', 'label' => 'Gestionar pagos de eventos', 'icon' => 'fa-solid fa-calendar-days', 'disabled' => true],
                    ['key' => 'reportes_pagos_eventos', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    ['key' => 'contabilidad', 'label' => 'Contabilidad', 'icon' => 'fa-solid fa-calculator', 'disabled' => true],
                    ['key' => 'forma_pago', 'label' => 'Gestionar medio de pagos', 'icon' => 'fa-solid fa-credit-card', 'url' => $basePath . '/portal-admin/pagos/formas_pago.php'],
                    ['key' => 'concepto_cobro', 'label' => 'Gestionar concepto de cobro', 'icon' => 'fa-solid fa-file-invoice-dollar', 'url' => $basePath . '/portal-admin/pagos/conceptos_cobro.php'],
                ],
            ],
            [
                'label' => 'Otros catálogos',
                'items' => [
                    ['key' => 'persona', 'label' => 'Persona', 'icon' => 'fa-solid fa-user', 'url' => $basePath . '/portal-admin/pagos/personas.php'],
                    ['key' => 'cliente', 'label' => 'Cliente', 'icon' => 'fa-solid fa-user-tie', 'url' => $basePath . '/portal-admin/pagos/clientes.php'],
                    ['key' => 'tipo_comprobante_pago', 'label' => 'Tipo de Comprobante de Pago', 'icon' => 'fa-solid fa-receipt', 'url' => $basePath . '/portal-admin/pagos/tipos_comprobante.php'],
                    ['key' => 'tipo_documento_identidad', 'label' => 'Tipo de Documento de Identidad', 'icon' => 'fa-solid fa-id-badge', 'url' => $basePath . '/portal-admin/pagos/tipos_documento_identidad.php'],
                ],
            ],
        ],
    ],











];
