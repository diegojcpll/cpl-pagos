<?php

/** @var string $basePath */

/*
|--------------------------------------------------------------------------
| Menú administrativo -- reordenado según "Arquitectura del software
| CPL.docx" (versión final confirmada por el docente)
|--------------------------------------------------------------------------
|
| Los 4 módulos de nivel superior (tarjetas de inicio.php) ahora son:
| Administración / Colegiatura / eventos / Pagos. Antes "Portal web" ERA
| el módulo de nivel superior (area 'portal_web', con Dashboard/
| Contenido/Gestión operativa/Configuración como ítems planos); ahora
| "Administración" es el módulo, y "Portal web" pasa a ser un ítem con
| 'groups' DENTRO de él (mismo patrón ya usado en colegiado/Colegiatura),
| agrupando exactamente esos mismos 4 bloques. Ver admin_sidebar.php:
| $adminAreaPorSeccion ahora mapea esas mismas secciones a 'administracion'
| en vez de 'portal_web'.
|
| Reubicaciones que pide el documento (mismos ítems, nuevo lugar):
| - Aseguradora y Ubigeo: antes en Colegiatura > "Otros catálogos" ahora
|   en colegiado > Administrar (currentSection de aseguradora.php/
|   ubigeo.php actualizado de 'colegiatura' a 'colegiado').
| - Tipo de Evento: antes en eventos > "Otros catálogos" (junto con
|   Regiones), ahora en su propio grupo eventos > Administrar.
| - Regiones: antes en eventos > "Otros catálogos", ahora en
|   Pagos > Administrar (currentSection de regiones.php actualizado de
|   'eventos' a 'Pagos').
| - Persona ("Datos generales de personas" en el documento), Concepto de
|   cobro y Forma de pago: antes sueltos/en otro grupo de Pagos, ahora
|   los 3 junto con Regiones/Tipo de comprobante/Tipo de documento de
|   identidad en Pagos > Administrar.
|
| Ítems nuevos que pide el documento pero que todavía no tienen la
| información/campos definitivos (el docente los pasará después): se
| crean las páginas YA, pero solo como "cascarón" -- sidebar + encabezado,
| igual que categorias.php, sin tabla/formulario todavía:
| - Estado civil (colegiado > Administrar).
| - Gestionar datos generales del colegio (Portal web > Configuración).
|
| "Cliente" no aparece en el documento (tampoco aparecía en la versión
| anterior) -- se conserva en un grupo aparte dentro de Pagos para no
| perder acceso a una página que ya existe y funciona.
|
| Los ítems con 'disabled' => true siguen siendo funcionalidad que pide
| el documento pero que aún no tiene página construida -- se muestran
| deshabilitados ("Próximamente").
*/

$adminMenu = [

    /*
    |----------------------------------------------------------------
    | Módulo Administración (antes "Portal web" a secas)
    |----------------------------------------------------------------
    */

    /*para sacar el dashboard fuera */

    [

        'area' => 'administracion',
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'icon' => 'fa-solid fa-table-cells-large',
        'url' => $basePath . '/dashboard',
        'permission' => [
            'mod' => 'dashboard',
            'perm' => 'view'
        ],

    ],

    [
        'area' => 'administracion',
        'key' => 'portal_web',
        'label' => 'Portal web',
        'icon' => 'fa-solid fa-globe',
        'groups' => [
            [
                'label' => 'Contenido',
                'items' => [
                    ['key' => 'agenda', 'label' => 'Agenda', 'icon' => 'fa-regular fa-calendar', 'url' => $basePath . '/agenda', 'permission' => ['mod' => 'agenda', 'perm' => 'view']],
                    ['key' => 'bolsa_laboral', 'label' => 'Bolsa laboral', 'icon' => 'fa-solid fa-briefcase', 'url' => $basePath . '/bolsa_laboral', 'permission' => ['mod' => 'bolsa_laboral', 'perm' => 'view']],
                    ['key' => 'comisiones', 'label' => 'Comisiones', 'icon' => 'fa-regular fa-rectangle-list', 'url' => $basePath . '/comisiones', 'permission' => ['mod' => 'comisiones', 'perm' => 'view']],
                    ['key' => 'documentos', 'label' => 'Documentos institucionales', 'icon' => 'fa-regular fa-folder', 'url' => $basePath . '/documentos', 'permission' => ['mod' => 'documentos', 'perm' => 'view']],
                    ['key' => 'multimedia', 'label' => 'Multimedia', 'icon' => 'fa-regular fa-image', 'url' => $basePath . '/multimedia', 'permission' => ['mod' => 'multimedia', 'perm' => 'view']],
                    // «Página de inicio» reúne 4 pestañas: Banners principales y Accesos rápidos
                    // (permiso accesos_rapidos) y Reconocimientos y Convenios (permiso pagina_inicio).
                    // Se conservan los 2 módulos de permisos para que ningún cargo gane ni pierda
                    // acceso: 'accesos_rapidos' no sale en el menú lateral ('sidebar' => false), pero
                    // sigue en Asignar permisos; y la entrada visible se muestra con cualquiera de los dos.
                    ['key' => 'accesos_rapidos', 'label' => 'Página de inicio · Banners y accesos rápidos', 'sidebar' => false, 'icon' => 'fa-solid fa-images', 'url' => $basePath . '/pagina_inicio', 'permission' => ['mod' => 'accesos_rapidos', 'perm' => 'view']],
                    ['key' => 'pagina_inicio', 'label' => 'Página de inicio', 'label_permisos' => 'Página de inicio · Reconocimientos y convenios', 'icon' => 'fa-solid fa-house', 'url' => $basePath . '/pagina_inicio', 'permission' => ['mod' => 'pagina_inicio', 'perm' => 'view'], 'permission_any' => [['mod' => 'accesos_rapidos', 'perm' => 'view'], ['mod' => 'pagina_inicio', 'perm' => 'view']]],
                    ['key' => 'publicaciones', 'label' => 'Publicaciones', 'icon' => 'fa-regular fa-newspaper', 'url' => $basePath . '/publicaciones', 'permission' => ['mod' => 'publicaciones', 'perm' => 'view']],
                ],
            ],
            [
                'label' => 'Gestión operativa',
                'items' => [
                    ['key' => 'mesa_partes', 'label' => 'Mesa de partes', 'icon' => 'fa-solid fa-inbox', 'url' => $basePath . '/mesa_partes', 'permission' => ['mod' => 'mesa_partes', 'perm' => 'view']],
                    ['key' => 'gestion_tickets', 'label' => 'Tickets', 'icon' => 'fa-solid fa-ticket', 'url' => $basePath . '/tickets', 'permission' => ['mod' => 'gestion_tickets', 'perm' => 'view']],
                    ['key' => 'tramites', 'label' => 'Trámites', 'icon' => 'fa-regular fa-rectangle-list', 'url' => $basePath . '/tramites', 'permission' => ['mod' => 'tramites', 'perm' => 'view']],
                ],
            ],
            [
                // Orden alfabético, tal como lo lista "Arquitectura del
                // software CPL.docx" para este grupo.
                'label' => 'Configuración',
                'items' => [
                    ['key' => 'ambientes', 'label' => 'Ambientes', 'icon' => 'fa-solid fa-building', 'url' => $basePath . '/ambiente', 'permission' => ['mod' => 'ambientes', 'perm' => 'view']],
                    ['key' => 'gestion_permisos', 'label' => 'Asignar permisos', 'icon' => 'fa-solid fa-key', 'url' => $basePath . '/permisos', 'permission' => ['mod' => 'gestion_permisos', 'perm' => 'view']],
                    ['key' => 'gestion_cargos', 'label' => 'Cargos', 'icon' => 'fa-solid fa-user-tag', 'url' => $basePath . '/cargos', 'permission' => ['mod' => 'gestion_cargos', 'perm' => 'view']],
                    ['key' => 'datos_generales_colegio', 'label' => 'Datos generales del colegio', 'icon' => 'fa-solid fa-landmark', 'url' => $basePath . '/datos_generales_colegio', 'permission' => ['mod' => 'datos_generales_colegio', 'perm' => 'view']],
                    ['key' => 'etiquetas', 'label' => 'Etiquetas', 'icon' => 'fa-solid fa-tags', 'url' => $basePath . '/etiquetas', 'permission' => ['mod' => 'etiquetas', 'perm' => 'view']],
                    ['key' => 'identidad_visual', 'label' => 'Identidad visual', 'icon' => 'fa-solid fa-palette', 'url' => $basePath . '/identidad_visual', 'permission' => ['mod' => 'identidad_visual', 'perm' => 'view']],
                    ['key' => 'tipo_tramites', 'label' => 'Tipo de trámites', 'icon' => 'fa-solid fa-list-check', 'url' => $basePath . '/tipo_tramites', 'permission' => ['mod' => 'tipo_tramites', 'perm' => 'view']],
                    ['key' => 'gestion_usuarios', 'label' => 'Usuarios', 'icon' => 'fa-solid fa-users', 'url' => $basePath . '/usuarios', 'permission' => ['mod' => 'gestion_usuarios', 'perm' => 'view']],
                ],
            ],
        ],
    ],

    /*
    |----------------------------------------------------------------
    | Módulo Colegiatura: colegiado / Colegiatura
    |----------------------------------------------------------------
    */

    /*para sacar el colegiatura_dashboard fuera */
    [
        'area' => 'colegiatura',
        'key' => 'colegiatura_dashboard',
        'label' => 'Dashboard',
        'icon' => 'fa-solid fa-chart-line',
        'url' => $basePath . '/colegiatura_dashboard',
    ],

    [
        'area' => 'colegiatura',
        'key' => 'colegiado',
        'label' => 'Colegiado',
        'icon' => 'fa-solid fa-address-card',
        'groups' => [
            [
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'aseguradora', 'label' => 'Aseguradora', 'icon' => 'fa-solid fa-shield-halved', 'url' => $basePath . '/aseguradora'],
                    ['key' => 'centro_laboral', 'label' => 'Centro laboral', 'icon' => 'fa-solid fa-building', 'url' => $basePath . '/centro_laboral'],
                    // Nuevo: solo cascarón hasta que el docente pase los
                    // campos definitivos.
                    ['key' => 'estado_civil', 'label' => 'Estado civil', 'icon' => 'fa-solid fa-people-arrows', 'url' => $basePath . '/estado_civil'],
                    ['key' => 'grados_academicos', 'label' => 'Tipo de grado académico', 'icon' => 'fa-solid fa-graduation-cap', 'url' => $basePath . '/grados_academicos'],
                    ['key' => 'vinculo_familiar', 'label' => 'Tipo de vínculo familiar', 'icon' => 'fa-solid fa-link', 'url' => $basePath . '/vinculo_familiar'],
                    ['key' => 'situaciones_laborales', 'label' => 'Tipo de situación laboral', 'icon' => 'fa-solid fa-briefcase', 'url' => $basePath . '/situaciones_laborales'],
                    ['key' => 'ubigeo', 'label' => 'Ubigeo', 'icon' => 'fa-solid fa-location-dot', 'url' => $basePath . '/ubigeo'],
                ],
            ],
            [
                'label' => 'Información del colegiado',
                'items' => [
                    // Orden tal como lo lista el Word doc: Datos del
                    // colegiado, Centros de estudios, Familiares,
                    // Formación profesional, Información laboral.
                    //
                    // 'cdl_redes_sociales' (Redes sociales del colegio) NO
                    // aparece en el documento -- se quitó del menú a
                    // pedido de Junior (100% alineado al Word). Ya migrado
                    // a CdlRedSocialController (Colegiatura/Colegiado/
                    // Administrar), accesible por URL directa
                    // (/portal-intranet/cdl_redes_sociales) hasta que el
                    // docente indique en qué menú debe mostrarse.
                    ['key' => 'datos_generales', 'label' => 'Datos del colegiado', 'icon' => 'fa-solid fa-user-gear', 'url' => $basePath . '/datos_generales'],
                    ['key' => 'centros_estudio', 'label' => 'Centros de estudios', 'icon' => 'fa-solid fa-school', 'url' => $basePath . '/centros_estudio'],
                    ['key' => 'familiar', 'label' => 'Familiares', 'icon' => 'fa-solid fa-people-roof', 'url' => $basePath . '/familiar'],
                    ['key' => 'formaciones_profesionales', 'label' => 'Formación profesional', 'icon' => 'fa-solid fa-user-graduate', 'url' => $basePath . '/formaciones_profesionales'],
                    // Se crea el catálogo real CENTRO_LABORAL (ver
                    // extra_sql/adicional10_centro_laboral.sql), mismo
                    // patrón que CENTRO_EST_UNIV ("Centros de estudio"):
                    // antes, Información laboral guardaba el nombre del
                    // empleador como texto libre sin normalizar.
                    ['key' => 'informacion_laboral', 'label' => 'Información laboral', 'icon' => 'fa-solid fa-building-user', 'url' => $basePath . '/informacion_laboral'],
                    // Ficha de solo lectura que consolida en una sola
                    // pantalla lo que ya vive repartido en los módulos de
                    // arriba (Datos generales, Formación profesional,
                    // Información laboral, Familiares) más Sanciones y
                    // Requisitos -- no existe ninguna tabla propia, es
                    // agregación pura: la API no expone ninguna acción de
                    // escritura. Antes vivía en Colegiatura > "Expediente
                    // del colegiado"; se movió aquí a pedido de Junior.
                    ['key' => 'expediente', 'label' => 'Expediente', 'icon' => 'fa-solid fa-folder-open', 'url' => $basePath . '/expediente'],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    // Nuevo: no existía ninguna tabla de sanciones en el
                    // esquema (ver extra_sql/adicional11_sanciones.sql).
                    // Basado en el Título VI "Faltas y Sanciones" (Art.
                    // 86-94) del ESTATUTO-2024: Suspensión/Expulsión
                    // sincronizan automáticamente el catálogo ya existente
                    // ESTADO_HABILITACION del colegiado.
                    [
                        'key' => 'sanciones',
                        'label' => 'Sanciones',
                        'icon' => 'fa-solid fa-gavel',
                        'url' => $basePath . '/sanciones',
                        'permission' => ['mod' => 'sanciones', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'miembros_vitalicios',
                        'label' => 'Miembros vitalicios',
                        'icon' => 'fa-solid fa-user-clock',
                        'url' => $basePath . '/miembros_vitalicios',
                        'permission' => [
                            'mod' => 'miembros_vitalicios',
                            'perm' => 'view',
                        ],
                    ],
                    [
                        'key' => 'exoneraciones_cuotas',
                        'label' => 'Exoneración de cuotas',
                        'icon' => 'fa-solid fa-hand-holding-dollar',
                        'url' => $basePath . '/exoneraciones_cuotas',
                        'permission' => ['mod' => 'exoneraciones_cuotas', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'renuncias_orden',
                        'label' => 'Renuncias a la Orden',
                        'icon' => 'fa-solid fa-person-walking-arrow-right',
                        'url' => $basePath . '/renuncias_orden',
                        'permission' => ['mod' => 'renuncias_orden', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_colegiado',
                        'label' => 'Reportes',
                        'icon' => 'fa-solid fa-chart-column',
                        'url' => $basePath . '/reportes_colegiado',
                        'permission' => ['mod' => 'reportes_colegiado', 'perm' => 'view'],
                    ],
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
                // Orden alfabético, tal como lo lista el Word doc.
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'categorias', 'label' => 'Categorías', 'icon' => 'fa-solid fa-tags', 'url' => $basePath . '/categorias'],
                    // Nuevo: TIPO_TRAMITE ya existe y ya se administra en
                    // Portal web > Configuración > "Tipo de trámites"
                    // (nombre/grupo/monto). Pero tit_numero_descargas --el
                    // maximo de descargas de una constancia ya emitida, que
                    // usan portal-colegiado/habilidad/ambiente.php y
                    // constancia_pdf.php-- no tenia ninguna pantalla que lo
                    // edite. Esta pagina cubre solo eso, sin duplicar los
                    // campos que "Tipo de tramites" ya administra.
                    ['key' => 'config_constancias', 'label' => 'Configuración de constancias', 'icon' => 'fa-solid fa-file-signature', 'url' => $basePath . '/config_constancias'],
                    ['key' => 'estados_habilitacion', 'label' => 'Estado de habilitación', 'icon' => 'fa-solid fa-user-check', 'url' => $basePath . '/estados_habilitacion'],
                    ['key' => 'nacionalidades', 'label' => 'Nacionalidades', 'icon' => 'fa-solid fa-flag', 'url' => $basePath . '/nacionalidades'],
                    ['key' => 'requisitos', 'label' => 'Requisitos', 'icon' => 'fa-solid fa-clipboard-check', 'url' => $basePath . '/requisitos'],
                ],
            ],
            [
                'label' => 'Incorporación',
                'items' => [
                    // Nuevo: TRAMITE_COLEGIATURA ya se llena desde el
                    // formulario publico (colegiatura_formulario.php),
                    // pero ningun codigo convertia esa solicitud en un
                    // COLEGIADO real. Segun el Estatuto (Art. 8, 19, 20)
                    // la incorporacion oficial y el numero de colegiatura
                    // los da el Consejo Directivo Nacional/padron
                    // nacional -- por eso este formulario no autogenera
                    // el numero, se ingresa el ya asignado. Se agrego
                    // TRAMITE_COLEGIATURA.col_id (ver
                    // extra_sql/adicional12_incorporar_colegiados.sql)
                    // para saber que postulantes ya fueron incorporados.
                    ['key' => 'incorporar_colegiados', 'label' => 'Incorporar colegiados', 'icon' => 'fa-solid fa-user-plus', 'url' => $basePath . '/incorporar_colegiados'],
                    // Nuevo: el "expediente" es TRAMITE_COLEGIATURA (no se
                    // crea ninguna tabla EXPEDIENTE nueva). Las etapas
                    // procesales (Mesa de Partes/Comisión Calificadora/
                    // Notificación/Dictamen Final/Derivación al Consejo
                    // Nacional -- Art. 8, 19, 20 del Estatuto) se registran
                    // en tramite_colegiatura_etapa, ver
                    // extra_sql/adicional16_trazabilidad_expedientes.sql.
                    ['key' => 'trazabilidad_expedientes', 'label' => 'Trazabilidad de expedientes', 'icon' => 'fa-solid fa-timeline', 'url' => $basePath . '/trazabilidad_expedientes'],
                    // Traslado de adscripción entre Consejos Departamentales (Estatuto Art. 49 a 52); ver
                    // migracion_traslado_adscripcion.sql.
                    ['key' => 'traslados_adscripcion', 'label' => 'Traslados de adscripción', 'icon' => 'fa-solid fa-right-left', 'url' => $basePath . '/traslados_adscripcion'],
                ],
            ],
            [
                'label' => 'Requisitos',
                'items' => [
                    // Nuevo: REQUISITO_COLEGIADO (el cruce colegiado +
                    // requisito, con su propio estado cumplido/pendiente)
                    // ya existia en el esquema, pero ningun codigo escribia
                    // en ella (confirmado por grep) -- las 14 filas que
                    // tenia eran solo datos de siembra. Esta pagina es la
                    // pantalla real para marcar, por colegiado, que
                    // requisitos de su expediente ya presento.
                    ['key' => 'establecer_requisitos', 'label' => 'Control de requisitos', 'icon' => 'fa-solid fa-square-check', 'url' => $basePath . '/establecer_requisitos'],
                    // Nuevo: contraparte de solo lectura de
                    // 'establecer_requisitos' -- una lista de colegiados
                    // con su avance (X/Y) y un modal "Ver detalle" de solo
                    // consulta (sin checkboxes ni ninguna acción que
                    // modifique datos; api/gestion_colegiado/ver_requisitos.php
                    // ni siquiera expone una acción de escritura).
                    ['key' => 'ver_requisitos', 'label' => 'Verificar cumplimiento', 'icon' => 'fa-solid fa-eye', 'url' => $basePath . '/ver_requisitos'],
                ],
            ],
            [
                'label' => 'Constancias',
                'items' => [
                    // Nuevo: cubre el caso presencial (colegiado que pide
                    // su constancia en la oficina, sin pasar por el
                    // flujo de solicitud propia del portal-colegiado).
                    // El admin crea el TRAMITE ya aprobado; la descarga
                    // (con el estampado sobre la plantilla oficial, pieza
                    // delicada) la sigue haciendo el colegiado desde su
                    // portal con su propia cuenta -- no se toca ni
                    // duplica constancia_pdf.php.
                    ['key' => 'generar_constancias', 'label' => 'Generar constancias', 'icon' => 'fa-solid fa-file-invoice', 'url' => $basePath . '/generar_constancias'],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    [
                        'key' => 'reportes_colegiatura',
                        'label' => 'Reportes',
                        'icon' => 'fa-solid fa-chart-column',
                        'url' => $basePath . '/reportes_colegiatura',
                        'permission' => ['mod' => 'reportes_colegiatura', 'perm' => 'view'],
                    ],
                ],
            ],
        ],
    ],

    /*
    |----------------------------------------------------------------
    | Módulo eventos
    |----------------------------------------------------------------
    */

    [
        // Ítem plano de nivel superior (sin 'groups'/'children'), igual
        // que eventos -- antes vivía ANIDADO dentro del acordeón
        // "eventos" (primer grupo sin nombre). Mismo fix que
        // 'colegiatura_dashboard' arriba: ahora es su propio ítem, por
        // encima de "eventos" en el sidebar.
        'area' => 'eventos',
        'key' => 'eventos_dashboard',
        'label' => 'Dashboard',
        'icon' => 'fa-solid fa-chart-pie',
        'url' => $basePath . '/eventos_dashboard',
        'permission' => ['mod' => 'eventos_dashboard', 'perm' => 'view'],
    ],

    [
        'area' => 'eventos',
        'key' => 'eventos',
        'label' => 'Eventos',
        'icon' => 'fa-solid fa-calendar-days',
        'groups' => [
            [
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'tipo_evento', 'label' => 'Tipo de evento', 'icon' => 'fa-solid fa-list', 'url' => $basePath . '/tipo_evento'],
                ],
            ],
            [
                'label' => 'Eventos',
                'items' => [
                    // Reemplaza el cascaron deshabilitado "gestionar_eventos"
                    // (sin URL ni permisos aun): los 3 archivos que llegaron
                    // (portal-intranet/eventos/curso_evento.php) implementan
                    // exactamente esto. Se renombra la clave a 'curso_evento'
                    // -- coincide con la tabla real y con el modulo de
                    // permisos que ya usan esos archivos.
                    ['key' => 'curso_evento', 'label' => 'Gestionar eventos', 'icon' => 'fa-solid fa-calendar-check', 'url' => $basePath . '/curso_evento'],
                    // Reemplaza el cascaron deshabilitado "inscripcion_eventos"
                    // (sin URL ni permisos aun): los 3 archivos que llegaron
                    // (portal-intranet/eventos/inscripcion.php) implementan
                    // exactamente esto. Se renombra la clave a 'inscripcion'
                    // -- coincide con la tabla real y con el modulo de
                    // permisos que ya usan esos archivos.
                    ['key' => 'inscripcion', 'label' => 'Inscripción', 'icon' => 'fa-solid fa-user-plus', 'url' => $basePath . '/inscripcion'],
                    ['key' => 'asistencias_evento', 'label' => 'Asistencias eventos', 'icon' => 'fa-solid fa-clipboard-user', 'url' => $basePath . '/asistencias_evento'],
                    ['key' => 'reportes_eventos', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Asamblea General',
                'items' => [
                    // Nuevo: no existia ninguna tabla de asamblea en el
                    // esquema. CONVOCATORIA y ASISTENCIA_ASAMBLEA (ver
                    // extra_sql/adicional13_asamblea_general.sql) se
                    // basan en el Capitulo 2 "DE LAS ASAMBLEAS
                    // DEPARTAMENTALES" del ESTATUTO-2024 (Art. 56-58):
                    // no es un caso de "Curso/Evento" disfrazado --
                    // TIPO_CURSO_EVENTO no tiene ningun tipo "Asamblea".
                    // Orden tal como lo lista el Word doc: Asistencias
                    // antes que Convocatoria.
                    ['key' => 'asistencias_asamblea', 'label' => 'Asistencias asamblea', 'icon' => 'fa-solid fa-clipboard-check', 'url' => $basePath . '/asistencias_asamblea'],
                    ['key' => 'convocatoria_asamblea', 'label' => 'Convocatoria asamblea', 'icon' => 'fa-solid fa-bullhorn', 'url' => $basePath . '/convocatoria_asamblea'],
                    ['key' => 'reportes_asamblea', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
                ],
            ],
            [
                'label' => 'Ceremonias oficiales',
                'items' => [
                    // Reglamento Art. 22 y 23: ceremonias oficiales de asistencia obligatoria (misma tabla que la asamblea, tipo «C»).
                    ['key' => 'asistencias_ceremonia', 'label' => 'Asistencias ceremonias', 'icon' => 'fa-solid fa-clipboard-check', 'url' => $basePath . '/asistencias_ceremonia'],
                    ['key' => 'convocatoria_ceremonia', 'label' => 'Convocatoria ceremonias', 'icon' => 'fa-solid fa-award', 'url' => $basePath . '/convocatoria_ceremonia'],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    ['key' => 'reportes_estadisticas_eventos', 'label' => 'Reportes y estadísticas', 'icon' => 'fa-solid fa-chart-line', 'disabled' => true],
                ],
            ],
        ],
    ],

    /*
    |----------------------------------------------------------------
    | Módulo Pagos
    |----------------------------------------------------------------
    */

    [
        // Ítem plano de nivel superior (sin 'groups'), igual que
        // 'colegiatura_dashboard' y 'eventos_dashboard': el punto de
        // entrada del área, por encima de "Pagos" en el sidebar.
        'area' => 'Pagos',
        'key' => 'pagos_dashboard',
        'label' => 'Dashboard',
        'icon' => 'fa-solid fa-money-bill-trend-up',
        // Pagos aún no tiene rutas en routes/web.php: sigue siendo página .php directa.
        'url' => $basePath . '/pagos_dashboard',
        'permission' => ['mod' => 'pagos_dashboard', 'perm' => 'view'],
    ],

    [
        'area' => 'Pagos',
        'key' => 'Pagos',
        'label' => 'Pagos',
        'icon' => 'fa-solid fa-money-check-dollar',
        'groups' => [
            [
                // Orden tal como lo lista el Word doc: Concepto de cobro,
                // Datos generales de personas, Formas de pago, Tipo de
                // comprobante de pago, Tipo de documento de identidad,
                // Regiones.
                //
                // 'trabajador' (Trabajadores) NO aparece en el documento
                // -- se quitó del menú a pedido de Junior (100% alineado
                // al Word). portal-intranet/Pagos/trabajadores.php (y su
                // api/js) NO se borraron, solo quedan sin enlace.
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'concepto_cobro', 'label' => 'Concepto de cobro', 'icon' => 'fa-solid fa-file-invoice-dollar', 'url' => $basePath . '/conceptos_cobro'],
                    ['key' => 'parametros_economicos', 'label' => 'Parámetros económicos', 'icon' => 'fa-solid fa-sliders', 'url' => $basePath . '/parametros_economicos'],
                    ['key' => 'persona', 'label' => 'Datos generales de personas', 'icon' => 'fa-solid fa-user', 'url' => $basePath . '/personas'],
                    ['key' => 'forma_pago', 'label' => 'Formas de pago', 'icon' => 'fa-solid fa-credit-card', 'url' => $basePath . '/formas_pago'],
                    ['key' => 'tipo_comprobante_pago', 'label' => 'Tipo de comprobante de pago', 'icon' => 'fa-solid fa-receipt', 'url' => $basePath . '/tipos_comprobante'],
                    ['key' => 'tipo_documento_identidad', 'label' => 'Tipo de documento de identidad', 'icon' => 'fa-solid fa-id-badge', 'url' => $basePath . '/tipos_documento_identidad'],
                    // Físicamente reubicado a portal-intranet/Pagos/ (antes
                    // en portal-intranet/eventos/) para que coincida con su
                    // propio currentSection ('Pagos'), que ya apuntaba
                    // aquí desde antes -- el archivo había quedado atrás.
                    ['key' => 'regiones', 'label' => 'Regiones', 'icon' => 'fa-solid fa-map-location-dot', 'url' => $basePath . '/regiones'],
                ],
            ],
            [
                'label' => 'Colegiado',
                'items' => [
                    // OCULTO del sidebar (a pedido del docente): todo se hace desde Registrar deuda y Registrar pago.
                    // La ruta y el código siguen; para volver a mostrarlo, descomentar.
                    // ['key' => 'colegiado_pago', 'label' => 'Gestionar pagos del colegiado', 'icon' => 'fa-solid fa-address-card', 'url' => $basePath . '/colegiado_pago'],
                    // Las pantallas siguientes comparten los permisos de 'colegiado_pago' (ver, registrar
                    // deuda, registrar pago, emitir/anular comprobante, extornar), salvo Moras y multas,
                    // Recalcular habilitación y Cierre de caja, que tienen su propio módulo de permisos.
                    [
                        'key' => 'cuotas_anio',
                        'label' => 'Generación de cuotas',
                        'icon' => 'fa-solid fa-layer-group',
                        'url' => $basePath . '/cuotas_anio',
                        'permission' => ['mod' => 'colegiado_pago', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'registrar_deuda',
                        'label' => 'Registrar deuda',
                        'icon' => 'fa-solid fa-file-circle-plus',
                        'url' => $basePath . '/registrar_deuda',
                        'permission' => ['mod' => 'colegiado_pago', 'perm' => 'create'],
                    ],
                    [
                        // Deudas a externos pendientes de aprobación (sustento + segundo usuario)
                        'key' => 'aprobacion_deudas',
                        'label' => 'Aprobación de deudas',
                        'icon' => 'fa-solid fa-file-circle-check',
                        'url' => $basePath . '/aprobacion_deudas',
                        'permission' => ['mod' => 'colegiado_pago', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'registrar_pago',
                        'label' => 'Registrar pago',
                        'icon' => 'fa-solid fa-cash-register',
                        'url' => $basePath . '/registrar_pago',
                        'permission' => ['mod' => 'colegiado_pago', 'perm' => 'register_payment'],
                    ],
                    // OCULTO del sidebar (a pedido); la ruta y el código siguen. Para volver a mostrarlo, descomentar.
                    /*
                    [
                        'key' => 'comprobante_pago',
                        'label' => 'Comprobantes',
                        'icon' => 'fa-solid fa-file-invoice',
                        'url' => $basePath . '/comprobantes_pago',
                        'permission' => ['mod' => 'colegiado_pago', 'perm' => 'view'],
                    ],
                    */
                    // OCULTO del sidebar (a pedido); la ruta y el código siguen. Para volver a mostrarlo, descomentar.
                    /*
                    [
                        'key' => 'anulaciones_pagos',
                        'label' => 'Anulaciones y extornos',
                        'icon' => 'fa-solid fa-rotate-left',
                        'url' => $basePath . '/anulaciones_pagos',
                        'permission' => ['mod' => 'colegiado_pago', 'perm' => 'view'],
                    ],
                    */
                    // OCULTO del sidebar (a pedido); la ruta y el código siguen. Para volver a mostrarlo, descomentar.
                    /*
                    [
                        'key' => 'moras_multas',
                        'label' => 'Moras y multas',
                        'icon' => 'fa-solid fa-gavel',
                        'url' => $basePath . '/moras_multas',
                        'permission' => ['mod' => 'moras_multas', 'perm' => 'view'],
                    ],
                    */
                    [
                        'key' => 'recalcular_habilitacion',
                        'label' => 'Recalcular habilitación',
                        'icon' => 'fa-solid fa-user-shield',
                        'url' => $basePath . '/recalcular_habilitacion',
                        'permission' => ['mod' => 'recalcular_habilitacion', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'cierre_caja',
                        'label' => 'Cierre de caja',
                        'icon' => 'fa-solid fa-vault',
                        'url' => $basePath . '/cierre_caja',
                        'permission' => ['mod' => 'cierre_caja', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'cuotas_extraordinarias',
                        'label' => 'Cuotas extraordinarias',
                        'icon' => 'fa-solid fa-hand-holding-dollar',
                        'url' => $basePath . '/cuotas_extraordinarias',
                        'permission' => ['mod' => 'cuotas_extraordinarias', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'informe_economico',
                        'label' => 'Informe económico',
                        'icon' => 'fa-solid fa-scale-balanced',
                        'url' => $basePath . '/informe_economico',
                        'permission' => ['mod' => 'informe_economico', 'perm' => 'view'],
                    ],
                ],
            ],
            [
                'label' => 'Reportes',
                'items' => [
                    [
                        'key' => 'reportes_graficos_1',
                        'label' => 'Recaudación de caja',
                        'icon' => 'fa-solid fa-cash-register',
                        'url' => $basePath . '/reportes_graficos?r=1',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_graficos_2',
                        'label' => 'Ingresos por concepto',
                        'icon' => 'fa-solid fa-chart-pie',
                        'url' => $basePath . '/reportes_graficos?r=2',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_graficos_3',
                        'label' => 'Devengado vs cobro',
                        'icon' => 'fa-solid fa-chart-column',
                        'url' => $basePath . '/reportes_graficos?r=3',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_graficos_4',
                        'label' => 'Morosidad',
                        'icon' => 'fa-solid fa-hourglass-half',
                        'url' => $basePath . '/reportes_graficos?r=4',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_graficos_9',
                        'label' => 'Moras y multas',
                        'icon' => 'fa-solid fa-gavel',
                        'url' => $basePath . '/reportes_graficos?r=9',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_graficos_5',
                        'label' => 'Estado de habilitación',
                        'icon' => 'fa-solid fa-user-shield',
                        'url' => $basePath . '/reportes_graficos?r=5',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_graficos_6',
                        'label' => 'Comprobantes',
                        'icon' => 'fa-solid fa-file-invoice',
                        'url' => $basePath . '/reportes_graficos?r=6',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_graficos_7',
                        'label' => 'Cierres de caja',
                        'icon' => 'fa-solid fa-scale-balanced',
                        'url' => $basePath . '/reportes_graficos?r=7',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                    [
                        'key' => 'reportes_graficos_8',
                        'label' => 'Pagos de eventos',
                        'icon' => 'fa-solid fa-calendar-days',
                        'url' => $basePath . '/reportes_graficos?r=8',
                        'permission' => ['mod' => 'reportes_graficos_pagos', 'perm' => 'view'],
                    ],
                ],
            ],
            [
                'label' => 'Eventos',
                'items' => [
                    ['key' => 'gestionar_pagos_eventos', 'label' => 'Gestionar pagos de eventos', 'icon' => 'fa-solid fa-calendar-days', 'url' => $basePath . '/gestionar_pagos_eventos'],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    ['key' => 'contabilidad', 'label' => 'Contabilidad', 'icon' => 'fa-solid fa-calculator', 'disabled' => true],
                ],
            ],
            // "Cliente" (portal-intranet/Pagos/clientes.php) NO aparece en
            // el documento -- se quitó del menú a pedido de Junior (100%
            // alineado al Word). El archivo (y su api/js) NO se borraron,
            // solo quedan sin enlace en el sidebar.
        ],
    ],

];
