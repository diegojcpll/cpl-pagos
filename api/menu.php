<?php
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no iniciada o expirada.']);
    exit;
}

function getActionsForKey(string $key): array
{
    switch ($key) {
        case 'dashboard':
        case 'colegiatura_dashboard':
        case 'eventos_dashboard':
        case 'pagos_dashboard':
            return [
                ['key' => 'view', 'label' => 'Ver'],
            ];
        case 'agenda':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'bolsa_laboral':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
                ['key' => 'export', 'label' => 'Exportar'],
            ];
        case 'tramites':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'review', 'label' => 'Revisar'],
                ['key' => 'approve', 'label' => 'Aprobar'],
                ['key' => 'reject', 'label' => 'Rechazar'],
                ['key' => 'observe', 'label' => 'Observar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'mesa_partes':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'delete', 'label' => 'Eliminar'],
                ['key' => 'accept', 'label' => 'Aceptar'],
                ['key' => 'observe', 'label' => 'Observar'],
                ['key' => 'reject', 'label' => 'Rechazar'],
                ['key' => 'derive', 'label' => 'Derivar'],
            ];
        case 'gestion_tickets':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'delete', 'label' => 'Eliminar'],
                ['key' => 'accept', 'label' => 'Aceptar'],
                ['key' => 'observe', 'label' => 'Observar'],
                ['key' => 'reject', 'label' => 'Rechazar'],
                ['key' => 'derive', 'label' => 'Derivar'],
            ];
        case 'tipo_tramites':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'disable', 'label' => 'Desactivar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'tipos_contenido':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'etiquetas':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'publicaciones':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
                ['key' => 'duplicate', 'label' => 'Duplicar'],
                ['key' => 'change_status', 'label' => 'Cambiar estado'],
            ];
        case 'multimedia':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'documentos':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Subir'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
                ['key' => 'download', 'label' => 'Descargar'],
            ];
        case 'ambientes':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'disable', 'label' => 'Desactivar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'comisiones':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];

        case 'menu_portal':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'pagina_inicio':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'paginas_institucionales':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'disable', 'label' => 'Deshabilitar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'identidad_visual':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'edit', 'label' => 'Editar'],
            ];
        case 'gestion_usuarios':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'export', 'label' => 'Exportar'],
                ['key' => 'disable', 'label' => 'Deshabilitar'],
                ['key' => 'suspend', 'label' => 'Suspender'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'gestion_cargos':
            return [
               ['key' => 'view', 'label' => 'Ver'],
               ['key' => 'create', 'label' => 'Crear'],
               ['key' => 'edit', 'label' => 'Editar / Asignar'],
               ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'gestion_permisos':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'edit', 'label' => 'Editar'],
            ];
        case 'accesos_rapidos':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'datos_generales_colegio':
            // Cascarón: aún sin campos definitivos (ver admin_menu.php).
            return [
                ['key' => 'view', 'label' => 'Ver'],
            ];

        /*
        |------------------------------------------------------------
        | Colegiado (ver admin_menu.php -> área 'colegiatura', módulo
        | con key 'colegiado')
        |------------------------------------------------------------
        */

        case 'aseguradora':
        case 'redes_sociales':
        case 'grados_academicos':
        case 'vinculo_familiar':
        case 'situaciones_laborales':
        case 'ubigeo':
        case 'cdl_redes_sociales':
        case 'formaciones_profesionales':
        case 'centros_estudio':
        case 'familiar':
        case 'centro_laboral':
        case 'informacion_laboral':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'estado_civil':
            // Cascarón: aún sin campos definitivos.
            return [
                ['key' => 'view', 'label' => 'Ver'],
            ];
        case 'datos_generales':
            // Un único registro global del colegio: no se crea ni se
            // elimina, solo se consulta y se edita.
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'edit', 'label' => 'Editar'],
            ];
        case 'sanciones':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'change_status', 'label' => 'Cambiar estado'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'miembros_vitalicios':
            // Se deriva de los colegiados existentes (edad + estado):
            // no se crea ni se elimina un "miembro vitalicio" aparte.
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'edit', 'label' => 'Editar'],
            ];

        /*
        |------------------------------------------------------------
        | Colegiatura
        |------------------------------------------------------------
        */

        case 'requisitos':
        case 'categorias':
        case 'estados_habilitacion':
        case 'nacionalidades':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'config_constancias':
        case 'establecer_requisitos':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'edit', 'label' => 'Editar'],
            ];
        case 'ver_requisitos':
        case 'expediente':
        case 'reportes_colegiado':
        case 'reportes_colegiatura':
        case 'reportes_pagos_colegiado':
        case 'reportes_pagos_eventos':
            // Pantallas de solo lectura: su propia API no expone
            // ninguna acción de escritura.
            return [
                ['key' => 'view', 'label' => 'Ver'],
            ];
        case 'incorporar_colegiados':
        case 'generar_constancias':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
            ];

        /*
        |------------------------------------------------------------
        | Eventos
        |------------------------------------------------------------
        */

        case 'tipo_evento':
        case 'inscripcion':
        case 'convocatoria_asamblea':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'curso_evento':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
                ['key' => 'change_status', 'label' => 'Cambiar estado'],
            ];
        case 'asistencias_asamblea':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'edit', 'label' => 'Editar'],
            ];

        /*
        |------------------------------------------------------------
        | Pagos -- solo los catálogos de "Administrar" que ya
        | funcionan de verdad (verificado en vivo). "Gestionar pagos
        | del colegiado" queda solo con "Ver": es la pantalla real de
        | pagos y no se auditó su alcance completo en esta sesión.
        |------------------------------------------------------------
        */

        case 'regiones':
        case 'cliente':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];

        /*
        |------------------------------------------------------------
        | Catálogos de Pagos con capa de servicios propia (Controller
        | -> Service -> Repository, ver app/Pagos/). A diferencia del
        | grupo de arriba, sí exponen "activar/desactivar" además de
        | crear/editar/eliminar -- trabajador ya lo tenía implementado
        | en api/trabajador.php pero le faltaba este permiso graduable.
        |------------------------------------------------------------
        */

        case 'persona':
        case 'tipo_documento_identidad':
        case 'concepto_cobro':
        case 'forma_pago':
        case 'tipo_comprobante_pago':
        case 'trabajador':
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Crear'],
                ['key' => 'edit', 'label' => 'Editar'],
                ['key' => 'change_status', 'label' => 'Cambiar estado'],
                ['key' => 'delete', 'label' => 'Eliminar'],
            ];
        case 'colegiado_pago':
            // Antes solo tenía "Ver" -- la pantalla era un cascarón. Ahora
            // permite registrar deudas manuales y aplicar pagos contra
            // ellas (ver App\Pagos\Services\GestionPagosColegiadoService),
            // así que necesita sus propios permisos graduables: crear una
            // deuda y registrar un pago son acciones distintas (un cajero
            // podría tener la segunda sin la primera).
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Registrar deuda'],
                ['key' => 'register_payment', 'label' => 'Registrar pago'],
                ['key' => 'delete', 'label' => 'Eliminar deuda'],
            ];

        case 'gestionar_pagos_eventos':
            // Antes estaba deshabilitado en el menú (sin pantalla real
            // detrás). El costo de la inscripción ya existe desde
            // Eventos (INSCRIPCION.ins_costo), pero recién se vuelve
            // cobrable cuando se genera su DEUDA (unificado con
            // Gestionar pagos del colegiado, ver
            // App\Pagos\Services\GestionPagosEventosService) -- por eso
            // sí necesita un permiso de "crear", igual que colegiado_pago.
            return [
                ['key' => 'view', 'label' => 'Ver'],
                ['key' => 'create', 'label' => 'Generar deuda'],
                ['key' => 'register_payment', 'label' => 'Registrar pago'],
            ];

        default:
            return [];
    }
}

try {
    // Incluir el menú (necesita $basePath)
    $adminMenu = [];
    require __DIR__ . '/../portal-admin/partials/admin_menu.php';

    // Convertir el menú a un formato adecuado para la pantalla de permisos
    $menuFormatted = [];

    foreach ($adminMenu as $item) {
        $module = [
            'key' => $item['key'],
            'label' => $item['label'],
            'actions' => getActionsForKey($item['key']),
            'subs' => []
        ];

        // Desde la reorganización del sidebar (ver admin_menu.php), cada
        // módulo de nivel superior anida sus páginas en 'groups' (cada
        // grupo con su propio 'label' de subsección e 'items'), ya no en
        // un 'children' plano. Por eso esta pantalla se quedó sin ningún
        // permiso que marcar: 'children' nunca existía y $module['subs']
        // quedaba vacío para los 5 módulos, sin importar cuántas páginas
        // tuvieran debajo.
        if (isset($item['groups']) && is_array($item['groups'])) {
            foreach ($item['groups'] as $group) {
                foreach (($group['items'] ?? []) as $child) {
                    $module['subs'][] = [
                        'key' => $child['key'],
                        'label' => $child['label'],
                        'actions' => getActionsForKey($child['key']),
                    ];
                }
            }
        } elseif (isset($item['children']) && is_array($item['children'])) {
            // Compatibilidad por si algún módulo vuelve a usar el
            // formato plano anterior.
            foreach ($item['children'] as $child) {
                $module['subs'][] = [
                    'key' => $child['key'],
                    'label' => $child['label'],
                    'actions' => getActionsForKey($child['key']),
                ];
            }
        }

        $menuFormatted[] = $module;
    }

    echo json_encode([
        'success' => true,
        'data' => $menuFormatted
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>