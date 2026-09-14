<?php

/** @var string $basePath */

/*
|--------------------------------------------------------------------------
| Menú administrativo -- reordenado según "Arquitectura del software
| CPL.docx" (versión final confirmada por el docente)
|--------------------------------------------------------------------------
|
| Los 4 módulos de nivel superior (tarjetas de inicio.php) ahora son:
| Administración / Colegiatura / Eventos / Pagos. Antes "Portal web" ERA
| el módulo de nivel superior (area 'portal_web', con Dashboard/
| Contenido/Gestión operativa/Configuración como ítems planos); ahora
| "Administración" es el módulo, y "Portal web" pasa a ser un ítem con
| 'groups' DENTRO de él (mismo patrón ya usado en Colegiado/Colegiatura),
| agrupando exactamente esos mismos 4 bloques. Ver admin_sidebar.php:
| $adminAreaPorSeccion ahora mapea esas mismas secciones a 'administracion'
| en vez de 'portal_web'.
|
| Reubicaciones que pide el documento (mismos ítems, nuevo lugar):
| - Aseguradora y Ubigeo: antes en Colegiatura > "Otros catálogos" ahora
|   en Colegiado > Administrar (currentSection de aseguradora.php/
|   ubigeo.php actualizado de 'colegiatura' a 'colegiado').
| - Tipo de Evento: antes en Eventos > "Otros catálogos" (junto con
|   Regiones), ahora en su propio grupo Eventos > Administrar.
| - Regiones: antes en Eventos > "Otros catálogos", ahora en
|   Pagos > Administrar (currentSection de regiones.php actualizado de
|   'eventos' a 'pagos').
| - Persona ("Datos generales de personas" en el documento), Concepto de
|   cobro y Forma de pago: antes sueltos/en otro grupo de Pagos, ahora
|   los 3 junto con Regiones/Tipo de comprobante/Tipo de documento de
|   identidad en Pagos > Administrar.
|
| Ítems nuevos que pide el documento pero que todavía no tienen la
| información/campos definitivos (el docente los pasará después): se
| crean las páginas YA, pero solo como "cascarón" -- sidebar + encabezado,
| igual que categorias.php, sin tabla/formulario todavía:
| - Estado civil (Colegiado > Administrar).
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

    [
        'area' => 'administracion',
        'key' => 'portal_web',
        'label' => 'Portal web',
        'icon' => 'fa-solid fa-globe',
        'groups' => [
            [
                'label' => null,
                'items' => [
                    [
                        'key' => 'dashboard',
                        'label' => 'Dashboard',
                        'icon' => 'fa-solid fa-table-cells-large',
                        'url' => $basePath . '/portal-admin/dashboard.php',
                        'permission' => ['mod' => 'dashboard', 'perm' => 'view'],
                    ],
                ],
            ],
            [
                'label' => 'Contenido',
                'items' => [
                    ['key' => 'agenda', 'label' => 'Agenda', 'icon' => 'fa-regular fa-calendar', 'url' => $basePath . '/portal-admin/agenda.php', 'permission' => ['mod' => 'agenda', 'perm' => 'view']],
                    ['key' => 'bolsa_laboral', 'label' => 'Bolsa laboral', 'icon' => 'fa-solid fa-briefcase', 'url' => $basePath . '/portal-admin/gestion_contenido/bolsa_laboral.php', 'permission' => ['mod' => 'bolsa_laboral', 'perm' => 'view']],
                    ['key' => 'comisiones', 'label' => 'Comisiones', 'icon' => 'fa-regular fa-rectangle-list', 'url' => $basePath . '/portal-admin/gestion_contenido/comisiones.php', 'permission' => ['mod' => 'comisiones', 'perm' => 'view']],
                    ['key' => 'documentos', 'label' => 'Documentos institucionales', 'icon' => 'fa-regular fa-folder', 'url' => $basePath . '/portal-admin/gestion_contenido/documentos.php', 'permission' => ['mod' => 'documentos', 'perm' => 'view']],
                    ['key' => 'multimedia', 'label' => 'Multimedia', 'icon' => 'fa-regular fa-image', 'url' => $basePath . '/portal-admin/gestion_contenido/multimedia.php', 'permission' => ['mod' => 'multimedia', 'perm' => 'view']],
                    ['key' => 'publicaciones', 'label' => 'Publicaciones', 'icon' => 'fa-regular fa-newspaper', 'url' => $basePath . '/portal-admin/gestion_contenido/publicaciones.php', 'permission' => ['mod' => 'publicaciones', 'perm' => 'view']],
                ],
            ],
            [
                'label' => 'Gestión operativa',
                'items' => [
                    ['key' => 'mesa_partes', 'label' => 'Mesa de partes', 'icon' => 'fa-solid fa-inbox', 'url' => $basePath . '/portal-admin/gestion_operativa/mesa_partes.php', 'permission' => ['mod' => 'mesa_partes', 'perm' => 'view']],
                    ['key' => 'gestion_tickets', 'label' => 'Tickets', 'icon' => 'fa-solid fa-ticket', 'url' => $basePath . '/portal-admin/gestion_operativa/tickets.php', 'permission' => ['mod' => 'gestion_tickets', 'perm' => 'view']],
                    ['key' => 'tramites', 'label' => 'Trámites', 'icon' => 'fa-regular fa-rectangle-list', 'url' => $basePath . '/portal-admin/tramites.php', 'permission' => ['mod' => 'tramites', 'perm' => 'view']],
                ],
            ],
            [
                'label' => 'Configuración',
                'items' => [
                    ['key' => 'accesos_rapidos', 'label' => 'Banners y accesos rápidos', 'icon' => 'fa-solid fa-images', 'url' => $basePath . '/portal-admin/Sistema_Seguridad/Banners_AccesosRapidos.php', 'permission' => ['mod' => 'accesos_rapidos', 'perm' => 'view']],
                    ['key' => 'pagina_inicio', 'label' => 'Página de Inicio', 'icon' => 'fa-solid fa-house', 'url' => $basePath . '/portal-admin/estructura/pagina_inicio.php', 'permission' => ['mod' => 'pagina_inicio', 'perm' => 'view']],
                    ['key' => 'identidad_visual', 'label' => 'Identidad visual', 'icon' => 'fa-solid fa-palette', 'url' => $basePath . '/portal-admin/Sistema_Seguridad/configuracion.php', 'permission' => ['mod' => 'identidad_visual', 'perm' => 'view']],
                    ['key' => 'ambientes', 'label' => 'Ambientes', 'icon' => 'fa-solid fa-building', 'url' => $basePath . '/portal-admin/ambiente/ambiente.php', 'permission' => ['mod' => 'ambientes', 'perm' => 'view']],
                    ['key' => 'gestion_cargos', 'label' => 'Cargos', 'icon' => 'fa-solid fa-user-tag', 'url' => $basePath . '/portal-admin/Sistema_Seguridad/Roles.php', 'permission' => ['mod' => 'gestion_cargos', 'perm' => 'view']],
                    ['key' => 'etiquetas', 'label' => 'Etiquetas', 'icon' => 'fa-solid fa-tags', 'url' => $basePath . '/portal-admin/gestion_contenido/etiquetas.php', 'permission' => ['mod' => 'etiquetas', 'perm' => 'view']],
                    ['key' => 'tipo_tramites', 'label' => 'Tipo de trámites', 'icon' => 'fa-solid fa-list-check', 'url' => $basePath . '/portal-admin/gestion_operativa/tipo_tramites.php', 'permission' => ['mod' => 'tipo_tramites', 'perm' => 'view']],
                    ['key' => 'gestion_usuarios', 'label' => 'Usuarios', 'icon' => 'fa-solid fa-users', 'url' => $basePath . '/portal-admin/Sistema_Seguridad/Usuarios.php', 'permission' => ['mod' => 'gestion_usuarios', 'perm' => 'view']],
                    ['key' => 'gestion_permisos', 'label' => 'Asignar permisos', 'icon' => 'fa-solid fa-key', 'url' => $basePath . '/portal-admin/Sistema_Seguridad/Permisos.php', 'permission' => ['mod' => 'gestion_permisos', 'perm' => 'view']],
                    ['key' => 'datos_generales_colegio', 'label' => 'Gestionar datos generales del colegio', 'icon' => 'fa-solid fa-landmark', 'url' => $basePath . '/portal-admin/Sistema_Seguridad/datos_generales_colegio.php', 'permission' => ['mod' => 'datos_generales_colegio', 'perm' => 'view']],
                ],
            ],
        ],
    ],

    /*
    |----------------------------------------------------------------
    | Módulo Colegiatura: Colegiado / Colegiatura
    |----------------------------------------------------------------
    */

    [
        'area' => 'colegiatura',
        'key' => 'colegiado',
        'label' => 'Colegiado',
        'icon' => 'fa-solid fa-address-card',
        'groups' => [
            [
                // Sin nombre, igual que el primer grupo de "Portal web":
                // entra un único ítem, el dashboard del área completa
                // (Colegiado + Colegiatura). Antes la tarjeta "Colegiatura"
                // de inicio.php y este primer grupo del sidebar llevaban
                // directo a una pantalla de trabajo (categorias.php).
                'label' => null,
                'items' => [
                    [
                        'key' => 'colegiatura_dashboard',
                        'label' => 'Dashboard',
                        'icon' => 'fa-solid fa-chart-line',
                        'url' => $basePath . '/portal-admin/colegiatura/dashboard.php',
                        'permission' => ['mod' => 'colegiatura_dashboard', 'perm' => 'view'],
                    ],
                ],
            ],
            [
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'aseguradora', 'label' => 'Aseguradora', 'icon' => 'fa-solid fa-shield-halved', 'url' => $basePath . '/portal-admin/colegiatura/aseguradora.php'],
                    // Nuevo: catálogo de redes sociales (llegó de un
                    // teammate ubicado en Eventos, pero es un catálogo sin
                    // relación con ese módulo -- la tabla que realmente lo
                    // usa es CDL_REDES_SOCIALES, que referencia
                    // CDL_DATOS_GENERALES, la misma tabla de "Datos del
                    // colegiado" más abajo. Se ubica junto al resto de
                    // catálogos de Colegiado > Administrar.
                    ['key' => 'redes_sociales', 'label' => 'Redes sociales', 'icon' => 'fa-solid fa-share-nodes', 'url' => $basePath . '/portal-admin/gestion_colegiado/redes_sociales.php'],
                    // Nuevo: solo cascarón hasta que el docente pase los
                    // campos definitivos.
                    ['key' => 'estado_civil', 'label' => 'Estado civil', 'icon' => 'fa-solid fa-people-arrows', 'url' => $basePath . '/portal-admin/gestion_colegiado/estado_civil.php'],
                    ['key' => 'grados_academicos', 'label' => 'Tipo de grado académico', 'icon' => 'fa-solid fa-graduation-cap', 'url' => $basePath . '/portal-admin/gestion_colegiado/grados_academicos.php'],
                    ['key' => 'vinculo_familiar', 'label' => 'Tipo de vínculo familiar', 'icon' => 'fa-solid fa-link', 'url' => $basePath . '/portal-admin/gestion_colegiado/vinculo_familiar.php'],
                    ['key' => 'situaciones_laborales', 'label' => 'Tipo de situación laboral', 'icon' => 'fa-solid fa-briefcase', 'url' => $basePath . '/portal-admin/gestion_colegiado/situaciones_laborales.php'],
                    ['key' => 'ubigeo', 'label' => 'Ubigeo', 'icon' => 'fa-solid fa-location-dot', 'url' => $basePath . '/portal-admin/colegiatura/ubigeo.php'],
                ],
            ],
            [
                'label' => 'Información del colegiado',
                'items' => [
                    ['key' => 'datos_generales', 'label' => 'Datos del colegiado', 'icon' => 'fa-solid fa-user-gear', 'url' => $basePath . '/portal-admin/gestion_colegiado/datos_generales.php'],
                    // Nuevo: enlaces reales del colegio a cada red social
                    // del catálogo (llegó de un teammate ubicado en
                    // Eventos). FK cdl_id -> CDL_DATOS_GENERALES, la misma
                    // tabla de "Datos del colegiado" -- se ubica justo
                    // debajo por eso.
                    ['key' => 'cdl_redes_sociales', 'label' => 'Redes sociales del colegio', 'icon' => 'fa-solid fa-link', 'url' => $basePath . '/portal-admin/gestion_colegiado/cdl_redes_sociales.php'],
                    ['key' => 'formaciones_profesionales', 'label' => 'Formación profesional', 'icon' => 'fa-solid fa-user-graduate', 'url' => $basePath . '/portal-admin/gestion_colegiado/formaciones_profesionales.php'],
                    ['key' => 'centros_estudio', 'label' => 'Centros de estudios', 'icon' => 'fa-solid fa-school', 'url' => $basePath . '/portal-admin/gestion_colegiado/centros_estudio.php'],
                    ['key' => 'familiar', 'label' => 'Familiares', 'icon' => 'fa-solid fa-people-roof', 'url' => $basePath . '/portal-admin/gestion_colegiado/familiar.php'],
                    // Se crea el catálogo real CENTRO_LABORAL (ver
                    // extra_sql/adicional10_centro_laboral.sql), mismo
                    // patrón que CENTRO_EST_UNIV ("Centros de estudio"):
                    // antes, Información laboral guardaba el nombre del
                    // empleador como texto libre sin normalizar.
                    ['key' => 'centro_laboral', 'label' => 'Centro laboral', 'icon' => 'fa-solid fa-building', 'url' => $basePath . '/portal-admin/gestion_colegiado/centro_laboral.php'],
                    ['key' => 'informacion_laboral', 'label' => 'Información laboral', 'icon' => 'fa-solid fa-building-user', 'url' => $basePath . '/portal-admin/gestion_colegiado/informacion_laboral.php'],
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
                        'url' => $basePath . '/portal-admin/gestion_colegiado/sanciones.php',
                        'permission' => ['mod' => 'sanciones', 'perm' => 'view'],
                    ],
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
                    [
                        'key' => 'reportes_colegiado',
                        'label' => 'Reportes',
                        'icon' => 'fa-solid fa-chart-column',
                        'url' => $basePath . '/portal-admin/gestion_colegiado/reportes_colegiado.php',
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
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'requisitos', 'label' => 'Requisitos', 'icon' => 'fa-solid fa-clipboard-check', 'url' => $basePath . '/portal-admin/gestion_colegiado/requisitos.php'],
                    ['key' => 'categorias', 'label' => 'Categorías', 'icon' => 'fa-solid fa-tags', 'url' => $basePath . '/portal-admin/gestion_colegiado/categorias.php'],
                    ['key' => 'estados_habilitacion', 'label' => 'Estado de habilitación', 'icon' => 'fa-solid fa-user-check', 'url' => $basePath . '/portal-admin/gestion_colegiado/estados_habilitacion.php'],
                    ['key' => 'nacionalidades', 'label' => 'Nacionalidades', 'icon' => 'fa-solid fa-flag', 'url' => $basePath . '/portal-admin/gestion_colegiado/nacionalidades.php'],
                    // Nuevo: TIPO_TRAMITE ya existe y ya se administra en
                    // Portal web > Configuración > "Tipo de trámites"
                    // (nombre/grupo/monto). Pero tit_numero_descargas --el
                    // maximo de descargas de una constancia ya emitida, que
                    // usan portal-colegiado/habilidad/index.php y
                    // constancia_pdf.php-- no tenia ninguna pantalla que lo
                    // edite. Esta pagina cubre solo eso, sin duplicar los
                    // campos que "Tipo de tramites" ya administra.
                    ['key' => 'config_constancias', 'label' => 'Configuración de constancias', 'icon' => 'fa-solid fa-file-signature', 'url' => $basePath . '/portal-admin/gestion_colegiado/config_constancias.php'],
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
                    ['key' => 'establecer_requisitos', 'label' => 'Establecer requisitos', 'icon' => 'fa-solid fa-square-check', 'url' => $basePath . '/portal-admin/gestion_colegiado/establecer_requisitos.php'],
                    // Nuevo: contraparte de solo lectura de
                    // 'establecer_requisitos' -- una lista de colegiados
                    // con su avance (X/Y) y un modal "Ver detalle" de solo
                    // consulta (sin checkboxes ni ninguna acción que
                    // modifique datos; api/gestion_colegiado/ver_requisitos.php
                    // ni siquiera expone una acción de escritura).
                    ['key' => 'ver_requisitos', 'label' => 'Ver requisitos', 'icon' => 'fa-solid fa-eye', 'url' => $basePath . '/portal-admin/gestion_colegiado/ver_requisitos.php'],
                ],
            ],
            [
                'label' => 'Expediente del colegiado',
                'items' => [
                    // Nuevo: ficha de solo lectura que consolida en una
                    // sola pantalla lo que ya vive repartido en varios
                    // modulos ya construidos (Datos generales, Formacion
                    // profesional, Informacion laboral, Familiares,
                    // Sanciones, Requisitos) -- no existe ninguna tabla
                    // propia, es agregacion pura. Mismo criterio que
                    // "Ver requisitos" es a "Establecer requisitos": la
                    // API no expone ninguna accion de escritura.
                    ['key' => 'expediente', 'label' => 'Expediente', 'icon' => 'fa-solid fa-folder-open', 'url' => $basePath . '/portal-admin/gestion_colegiado/expediente.php'],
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
                    ['key' => 'incorporar_colegiados', 'label' => 'Incorporar colegiados', 'icon' => 'fa-solid fa-user-plus', 'url' => $basePath . '/portal-admin/gestion_colegiado/incorporar_colegiados.php'],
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
                    ['key' => 'generar_constancias', 'label' => 'Generar constancias', 'icon' => 'fa-solid fa-file-invoice', 'url' => $basePath . '/portal-admin/gestion_colegiado/generar_constancias.php'],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    [
                        'key' => 'reportes_colegiatura',
                        'label' => 'Reportes',
                        'icon' => 'fa-solid fa-chart-column',
                        'url' => $basePath . '/portal-admin/colegiatura/reportes_colegiatura.php',
                        'permission' => ['mod' => 'reportes_colegiatura', 'perm' => 'view'],
                    ],
                ],
            ],
        ],
    ],

    /*
    |----------------------------------------------------------------
    | Módulo Eventos
    |----------------------------------------------------------------
    */

    [
        'area' => 'eventos',
        'key' => 'eventos',
        'label' => 'Eventos',
        'icon' => 'fa-solid fa-calendar-days',
        'groups' => [
            [
                // Sin nombre, igual que el primer grupo de "Portal web" y
                // de "Colegiado": un único ítem, el dashboard del área.
                'label' => null,
                'items' => [
                    [
                        'key' => 'eventos_dashboard',
                        'label' => 'Dashboard',
                        'icon' => 'fa-solid fa-chart-pie',
                        'url' => $basePath . '/portal-admin/eventos/dashboard.php',
                        'permission' => ['mod' => 'eventos_dashboard', 'perm' => 'view'],
                    ],
                ],
            ],
            [
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'tipo_evento', 'label' => 'Tipo de Evento', 'icon' => 'fa-solid fa-list', 'url' => $basePath . '/portal-admin/eventos/tipo_evento.php'],
                ],
            ],
            [
                'label' => 'Eventos',
                'items' => [
                    // Reemplaza el cascaron deshabilitado "gestionar_eventos"
                    // (sin URL ni permisos aun): los 3 archivos que llegaron
                    // (portal-admin/eventos/curso_evento.php) implementan
                    // exactamente esto. Se renombra la clave a 'curso_evento'
                    // -- coincide con la tabla real y con el modulo de
                    // permisos que ya usan esos archivos.
                    ['key' => 'curso_evento', 'label' => 'Gestionar eventos', 'icon' => 'fa-solid fa-calendar-check', 'url' => $basePath . '/portal-admin/eventos/curso_evento.php'],
                    // Reemplaza el cascaron deshabilitado "inscripcion_eventos"
                    // (sin URL ni permisos aun): los 3 archivos que llegaron
                    // (portal-admin/eventos/inscripcion.php) implementan
                    // exactamente esto. Se renombra la clave a 'inscripcion'
                    // -- coincide con la tabla real y con el modulo de
                    // permisos que ya usan esos archivos.
                    ['key' => 'inscripcion', 'label' => 'Inscripción', 'icon' => 'fa-solid fa-user-plus', 'url' => $basePath . '/portal-admin/eventos/inscripcion.php'],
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
                    ['key' => 'convocatoria_asamblea', 'label' => 'Convocatoria', 'icon' => 'fa-solid fa-bullhorn', 'url' => $basePath . '/portal-admin/eventos/convocatoria_asamblea.php'],
                    ['key' => 'asistencias_asamblea', 'label' => 'Asistencias', 'icon' => 'fa-solid fa-clipboard-check', 'url' => $basePath . '/portal-admin/eventos/asistencias_asamblea.php'],
                    ['key' => 'reportes_asamblea', 'label' => 'Reportes', 'icon' => 'fa-solid fa-chart-column', 'disabled' => true],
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
        'area' => 'pagos',
        'key' => 'pagos',
        'label' => 'Pagos',
        'icon' => 'fa-solid fa-money-check-dollar',
        'groups' => [
            [
                'label' => 'Administrar',
                'items' => [
                    ['key' => 'persona', 'label' => 'Datos generales de personas', 'icon' => 'fa-solid fa-user', 'url' => $basePath . '/portal-admin/pagos/personas.php'],
                    ['key' => 'concepto_cobro', 'label' => 'Concepto de cobro', 'icon' => 'fa-solid fa-file-invoice-dollar', 'url' => $basePath . '/portal-admin/pagos/conceptos_cobro.php'],
                    ['key' => 'forma_pago', 'label' => 'Formas de pago', 'icon' => 'fa-solid fa-credit-card', 'url' => $basePath . '/portal-admin/pagos/formas_pago.php'],
                    // Reubicado de portal-admin/eventos/trabajador.php --
                    // TRABAJADOR tiene FK real desde PAGO (quién de
                    // nuestro personal registró el pago), pertenece aquí.
                    ['key' => 'trabajador', 'label' => 'Trabajadores', 'icon' => 'fa-solid fa-user-tie', 'url' => $basePath . '/portal-admin/pagos/trabajadores.php'],
                    ['key' => 'regiones', 'label' => 'Regiones', 'icon' => 'fa-solid fa-map-location-dot', 'url' => $basePath . '/portal-admin/eventos/regiones.php'],
                    ['key' => 'tipo_comprobante_pago', 'label' => 'Tipo de Comprobante de Pago', 'icon' => 'fa-solid fa-receipt', 'url' => $basePath . '/portal-admin/pagos/tipos_comprobante.php'],
                    ['key' => 'tipo_documento_identidad', 'label' => 'Tipo de Documento de Identidad', 'icon' => 'fa-solid fa-id-badge', 'url' => $basePath . '/portal-admin/pagos/tipos_documento_identidad.php'],
                ],
            ],
            [
                'label' => 'Colegiado',
                'items' => [
                    ['key' => 'colegiado_pago', 'label' => 'Gestionar pagos del colegiado', 'icon' => 'fa-solid fa-address-card', 'url' => $basePath . '/portal-admin/pagos/colegiados.php'],
                    [
                        'key' => 'reportes_pagos_colegiado',
                        'label' => 'Reportes',
                        'icon' => 'fa-solid fa-chart-column',
                        'url' => $basePath . '/portal-admin/pagos/reportes_pagos_colegiado.php',
                        'permission' => ['mod' => 'reportes_pagos_colegiado', 'perm' => 'view'],
                    ],
                ],
            ],
            [
                'label' => 'Eventos',
                'items' => [
                    ['key' => 'gestionar_pagos_eventos', 'label' => 'Gestionar pagos de eventos', 'icon' => 'fa-solid fa-calendar-days', 'url' => $basePath . '/portal-admin/pagos/gestionar_pagos_eventos.php'],
                    [
                        'key' => 'reportes_pagos_eventos',
                        'label' => 'Reportes',
                        'icon' => 'fa-solid fa-chart-column',
                        'url' => $basePath . '/portal-admin/pagos/reportes_pagos_eventos.php',
                        'permission' => ['mod' => 'reportes_pagos_eventos', 'perm' => 'view'],
                    ],
                ],
            ],
            [
                'label' => null,
                'items' => [
                    ['key' => 'contabilidad', 'label' => 'Contabilidad', 'icon' => 'fa-solid fa-calculator', 'disabled' => true],
                ],
            ],
            [
                // "Cliente" no aparece en el documento (tampoco aparecía en
                // la versión anterior) -- se conserva aparte para no perder
                // acceso a una página que ya existe y funciona.
                'label' => 'Otros catálogos',
                'items' => [
                    ['key' => 'cliente', 'label' => 'Cliente', 'icon' => 'fa-solid fa-user-tie', 'url' => $basePath . '/portal-admin/pagos/clientes.php'],
                ],
            ],
        ],
    ],

];
