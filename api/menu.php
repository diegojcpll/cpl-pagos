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

        if (isset($item['children']) && is_array($item['children'])) {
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