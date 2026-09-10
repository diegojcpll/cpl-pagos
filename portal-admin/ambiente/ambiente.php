<?php
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/api/auth.php';
require_once dirname(__DIR__, 2) . '/includes/public/components/render-components.php';

requireLogin('/login_admin.php');
requirePermission('ambientes', 'view');
$canCreateAmbiente = hasPermission('ambientes', 'create');
$canEditAmbiente = hasPermission('ambientes', 'edit');
$canDisableAmbiente = hasPermission('ambientes', 'disable');
$canDeleteAmbiente = hasPermission('ambientes', 'delete');
$hasAnyAmbienteAction = $canEditAmbiente || $canDisableAmbiente || $canDeleteAmbiente;

$pageTitle = 'Gestión de Ambientes';
$currentSection = 'ambientes';
$currentSubsection = 'ambientes';

// Pasar permisos a JavaScript
$ambientePermissions = [
    'canCreate' => $canCreateAmbiente,
    'canEdit' => $canEditAmbiente,
    'canDisable' => $canDisableAmbiente,
    'canDelete' => $canDeleteAmbiente
];

$ambienteRoutes = [
    'guardar' => $basePath . '/portal-admin/actions/ambiente/guardar_ambiente.php',
    'actualizar' => $basePath . '/portal-admin/actions/ambiente/actualizar_ambiente.php',
    'estado' => $basePath . '/portal-admin/actions/ambiente/cambiar_estado_ambiente.php',
    'eliminar' => $basePath . '/portal-admin/actions/ambiente/eliminar_ambiente.php',
];

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ambienteImagenUrl(string $basePath, ?string $ruta): string
{
    $ruta = trim((string) $ruta);

    if ($ruta === '') {
        $ruta = '/assets/img/public/servicios/default.jpg';
    }

    if (preg_match('/^https?:\/\//i', $ruta)) {
        return $ruta;
    }

    if (str_starts_with($ruta, $basePath)) {
        return $ruta;
    }

    if (str_starts_with($ruta, '/')) {
        return rtrim($basePath, '/') . $ruta;
    }

    return rtrim($basePath, '/') . '/' . ltrim($ruta, '/');
}

$conexion = getConnection();

$ambientes = [];

$sqlAmbientes = "SELECT
                    id,
                    nombre,
                    capacidad,
                    precio_base,
                    ruta_imagen,
                    estado
                 FROM ambiente
                 ORDER BY id DESC";

$resultAmbientes = $conexion->query($sqlAmbientes);

if ($resultAmbientes) {
    while ($row = $resultAmbientes->fetch_assoc()) {
        $ambientes[] = [
            'id' => (int) $row['id'],
            'nombre' => $row['nombre'] ?? '',
            'capacidad' => (int) ($row['capacidad'] ?? 0),
            'precio_base' => (float) ($row['precio_base'] ?? 0),
            'ruta_imagen' => $row['ruta_imagen'] ?? '',
            'estado' => (int) ($row['estado'] ?? 1),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once __DIR__ . '/../partials/admin_head.php'; ?>

<!-- Sin "font-sans": ver el comentario en Sistema_Seguridad/configuracion.php
     -- esa clase, sin tailwind.config personalizado, pisaba la tipografía
     institucional (Inter) de global.css en toda la página, topbar/sidebar
     incluidos. -->
<body class="bg-gray-50 min-h-screen text-gray-800">
    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo e($basePath); ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Sistema</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Ambientes</span>
                </nav>

                <!-- Encabezado: mismo patrón .maintenance-header que categorias.php
                     y el resto de páginas unificadas (mismo motivo que Permisos.php,
                     Banners_AccesosRapidos.php, pagina_inicio.php e Identidad Visual).
                     Sin botón: "Nuevo Ambiente" vive junto al buscador/filtro, no aquí. -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?php echo e($moduleIcon); ?>" aria-hidden="true"></i> Gestión de Ambientes</h1>
                        <p>Administra los espacios disponibles para alquiler y sus tarifas</p>
                    </div>
                </div>

                <!-- Tabla de Ambientes -->
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-gray-900 text-[15px]">Listado de Ambientes</h2>
                            <p class="text-[13px] text-gray-500 mt-0.5" id="contador-ambientes">
                                <?php echo count($ambientes); ?> ambientes registrados
                            </p>
                        </div>
                        <!-- Barra de búsqueda y filtro -->
                        <div class="px-1 py-3  border-gray-100 flex gap-4">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>

                                <input type="text" placeholder="Buscar por nombre..."
                                    class="w-full h-11 pl-9 pr-3 py-0 border border-gray-300 rounded-lg text-[13px] focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors"
                                    oninput="buscarAmbientes()">
                            </div>

                            <div class="w-48 relative">
                                <button onclick="toggleSelectDropdown(event)" class="w-full h-11 flex items-center justify-between px-3 py-0 
                                        !border !border-solid !border-gray-300 
                                        rounded-lg text-[13px] bg-white 
                                        focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:!border-[#C90000] 
                                        transition-colors">
                                    <span class="flex items-center gap-2">
                                        <span id="label-filtro-estado">Todos los Estados</span>
                                    </span>

                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div
                                    class="menu-select hidden absolute left-0 right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg z-20 py-1">
                                    <div onclick="filtrarPorEstado('todos', this)"
                                        class="px-3 py-2 text-[13px] text-white bg-green-700 flex justify-between items-center cursor-pointer">
                                        Todos los Estados
                                        <svg class="w-4 h-4 icono-check" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>

                                    <div onclick="filtrarPorEstado('activo', this)"
                                        class="px-3 py-2 text-[13px] text-gray-700 hover:bg-gray-50 cursor-pointer flex justify-between items-center">
                                        Activo
                                        <svg class="w-4 h-4 icono-check hidden" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>

                                    <div onclick="filtrarPorEstado('inactivo', this)"
                                        class="px-3 py-2 text-[13px] text-gray-700 hover:bg-gray-50 cursor-pointer flex justify-between items-center">
                                        Inactivo / Mantenimiento
                                        <svg class="w-4 h-4 icono-check hidden" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <?php if ($canCreateAmbiente): ?>
                            <?php renderBotonPrincipal([
                                'id' => 'btnNuevoAmbiente',
                                'tag' => 'button',
                                'type' => 'button',
                                'onclick' => 'abrirModalNuevoAmbiente()',
                                'icon' => $basePath . '/assets/img/plus_app.svg',
                                'slot' => 'Nuevo Ambiente',
                                'bgColor' => '#C90000',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#C90000',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'iconColor' => '#FFFFFF',
                                'iconHoverColor' => '#C90000',
                                'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
                            ]); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tabla -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/50">
                                    <th class="px-5 py-3 text-[13px] font-semibold text-gray-900">Ambiente</th>
                                    <th class="px-5 py-3 text-[13px] font-semibold text-gray-900">Capacidad</th>
                                    <th class="px-5 py-3 text-[13px] font-semibold text-gray-900">Precio Base</th>
                                    <th class="px-5 py-3 text-[13px] font-semibold text-gray-900">Estado</th>
                                    <?php if ($hasAnyAmbienteAction): ?>
                                    <th class="px-5 py-3 text-[13px] font-semibold text-gray-900 text-center">Acciones
                                    </th>
                                    <?php endif; ?>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($ambientes)): ?>
                                    <?php foreach ($ambientes as $a): ?>
                                        <?php
                                        $imagenUrl = ambienteImagenUrl($basePath, $a['ruta_imagen']);
                                        ?>
                                        <tr class="border-b border-gray-50 hover:bg-gray-50 transition-colors"
                                            data-id="<?php echo (int) $a['id']; ?>">
                                            <td class="px-5 py-3">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-10 h-10 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0">
                                                        <img src="<?php echo e($imagenUrl); ?>"
                                                            alt="<?php echo e($a['nombre']); ?>"
                                                            class="w-full h-full object-cover"
                                                            onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\'w-full h-full flex items-center justify-center\'><i class=\'fa-regular fa-building text-gray-400\'></i></div>'">
                                                    </div>

                                                    <span class="font-medium text-gray-900 text-[14px] nombre-ambiente">
                                                        <?php echo e($a['nombre']); ?>
                                                    </span>
                                                </div>
                                            </td>

                                            <td class="px-5 py-3">
                                                <span class="flex items-center gap-1.5 text-[14px] text-gray-700">
                                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    <?php echo (int) $a['capacidad']; ?> personas
                                                </span>
                                            </td>

                                            <td class="px-5 py-3 text-[14px] text-gray-800 font-medium precio-ambiente">
                                                S/ <?php echo number_format((float) $a['precio_base'], 2); ?>
                                            </td>

                                            <td class="px-5 py-3 contenedor-estado">
                                                <?php if ((int) $a['estado'] === 1): ?>
                                                    <span class="chip-estado chip-activo">Activo</span>
                                                <?php else: ?>
                                                    <span class="chip-estado chip-inactivo">Mantenimiento</span>
                                                <?php endif; ?>
                                            </td>

                                            <?php if ($hasAnyAmbienteAction): ?>
                                            <td class="px-5 py-3 text-center">
                                                <div class="relative inline-block text-left">
                                                    <button onclick="toggleMenuTresPuntos(event)"
                                                        class="w-8 h-8 inline-flex items-center justify-center rounded-full text-gray-800 hover:bg-gray-200 transition font-bold text-lg leading-none pb-1">
                                                        ...
                                                    </button>

                                                    <div
                                                        class="menu-opciones hidden absolute right-0 top-full mt-2 w-52 bg-white border border-gray-200 rounded-lg shadow-xl z-10 py-2">
                                                        <div
                                                            class="px-4 py-3 border-b border-gray-100 text-[13px] font-semibold text-gray-900 text-left">
                                                            Acciones
                                                        </div>

                                                        <?php if ($canEditAmbiente): ?>
                                                        <button class="opcion-menu" onclick="editarAmbiente(event)">
                                                            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                            </svg>
                                                            Editar
                                                        </button>
                                                        <?php endif; ?>

                                                        <?php if ($canDisableAmbiente): ?>
                                                        <button class="opcion-menu" onclick="toggleEstadoAmbiente(event)">
                                                            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                                            </svg>
                                                            <span class="texto-btn-estado">
                                                                <?php echo (int) $a['estado'] === 1 ? 'Desactivar' : 'Activar'; ?>
                                                            </span>
                                                        </button>
                                                        <?php endif; ?>

                                                        <?php if ($canDeleteAmbiente): ?>
                                                        <div class="border-t border-gray-100 my-2"></div>

                                                        <button class="opcion-menu text-[#dc2626] hover:bg-red-50"
                                                            onclick="eliminarAmbiente(event)">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 011 1v3M4 7h16" />
                                                            </svg>
                                                            Eliminar
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?php echo $hasAnyAmbienteAction ? 5 : 4; ?>" class="px-5 py-8 text-center text-sm text-gray-500">
                                            No hay ambientes registrados.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    <div class="px-5 py-3 flex items-center justify-between border-t border-gray-100">
                        <span class="text-[13px] text-gray-500" id="texto-paginacion">
                            Mostrando
                            <?php echo count($ambientes) > 0 ? '1-' . count($ambientes) : '0-0'; ?>
                            de <?php echo count($ambientes); ?> ambientes
                        </span>

                        <div class="flex items-center gap-2">
                            <button
                                class="px-3 py-1.5 border border-gray-200 rounded-lg text-[13px] text-gray-500 hover:bg-gray-50 transition-colors bg-white">
                                Anterior
                            </button>
                            <button
                                class="px-3 py-1.5 border border-gray-200 rounded-lg text-[13px] text-gray-800 bg-gray-50 hover:bg-gray-100 transition-colors font-medium">
                                Siguiente
                            </button>
                        </div>
                    </div>
                </div>

            </main>
        </section>
    </div>
    <!-- ===================== MODAL: NUEVO AMBIENTE ===================== -->
    <div id="modal-nuevo-ambiente" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center">
        <div class="ambiente-modal" onclick="event.stopPropagation()">

            <button type="button" onclick="cerrarModalNuevoAmbiente()" class="ambiente-modal__close">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="ambiente-modal__header">
                <h2>Nuevo Ambiente</h2>
                <p>Complete los datos del nuevo espacio. Los campos con * son obligatorios.</p>
            </div>

            <div class="ambiente-modal__body">

                <div class="form-group">
                    <label for="new-nombre" class="form-label">Nombre <span>*</span></label>
                    <input type="text" id="new-nombre" placeholder="Ej: Auditorio principal" class="input-principal"
                        autocomplete="off">
                    <div class="field-error-message" id="error-new-nombre"></div>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label for="new-capacidad" class="form-label">Capacidad (personas) <span>*</span></label>
                        <input type="number" id="new-capacidad" placeholder="Ej: 100" min="1" class="input-principal">
                        <div class="field-error-message" id="error-new-capacidad"></div>
                    </div>

                    <div class="form-group">
                        <label for="new-precio" class="form-label">Precio Base (S/) <span>*</span></label>
                        <input type="number" id="new-precio" placeholder="Ej: 500.00" min="0" step="0.01"
                            class="input-principal">
                        <div class="field-error-message" id="error-new-precio"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="new-imagen" class="form-label">Ruta de imagen</label>
                    <input type="text" id="new-imagen" placeholder="/assets/img/ambientes/nombre.jpg"
                        class="input-principal" autocomplete="off">
                    <div class="field-error-message" id="error-new-imagen"></div>
                </div>

                <div class="form-group">
                    <label for="new-estado" class="form-label">Estado <span>*</span></label>

                    <div class="select-principal-wrapper">
                        <select id="new-estado" class="input-principal select-principal">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo / Mantenimiento</option>
                        </select>

                        <i class="fa-solid fa-chevron-down select-principal-icon"></i>
                    </div>

                    <div class="field-error-message" id="error-new-estado"></div>
                </div>

            </div>

            <div class="ambiente-modal__footer">
                <?php renderBotonSecundario([
                    'id' => 'btnCancelarNuevoAmbiente',
                    'tag' => 'button',
                    'type' => 'button',
                    'onclick' => 'cerrarModalNuevoAmbiente()',
                    // Antes decía "X Cancelar" -- una "X" mayúscula suelta
                    // (parece un intento fallido de símbolo "✗" a juego con
                    // el "✓" de "Aceptar" de abajo) que quedó como texto
                    // literal. El otro modal de esta página (Editar
                    // Ambiente) usa "Cancelar" a secas, sin prefijo.
                    'slot' => 'Cancelar',
                    'bgColor' => '#8E8E93',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#8E8E93',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#8E8E93',
                    'hoverBorderColor' => '#8E8E93',
                    'extraClass' => 'shrink-0',
                ]); ?>

                <?php renderBotonPrincipal([
                    'id' => 'btnCrearAmbiente',
                    'tag' => 'button',
                    'type' => 'button',
                    'onclick' => 'crearNuevoAmbiente()',

                    'slot' => '✓ Aceptar',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'iconColor' => '#FFFFFF',
                    'iconHoverColor' => '#C90000',
                    'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
                ]); ?>
            </div>

        </div>
    </div>

    <!-- ===================== MODAL: EDITAR AMBIENTE ===================== -->
    <div id="modal-editar-ambiente" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center">
        <div class="ambiente-modal" onclick="event.stopPropagation()">

            <button type="button" onclick="cerrarModalEditar()" class="ambiente-modal__close">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="ambiente-modal__header">
                <h2>Editar Ambiente</h2>
                <p>Modifica los datos del ambiente seleccionado. Los campos con * son obligatorios.</p>
            </div>

            <div class="ambiente-modal__body">
                <input type="hidden" id="edit-id">

                <div class="form-group">
                    <label for="edit-nombre" class="form-label">Nombre <span>*</span></label>
                    <input type="text" id="edit-nombre" placeholder="Ej: Auditorio principal" class="input-principal"
                        autocomplete="off">
                    <div class="field-error-message" id="error-edit-nombre"></div>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label for="edit-capacidad" class="form-label">Capacidad (personas) <span>*</span></label>
                        <input type="number" id="edit-capacidad" placeholder="Ej: 100" min="1" class="input-principal">
                        <div class="field-error-message" id="error-edit-capacidad"></div>
                    </div>

                    <div class="form-group">
                        <label for="edit-precio" class="form-label">Precio Base (S/) <span>*</span></label>
                        <input type="number" id="edit-precio" placeholder="Ej: 500.00" min="0" step="0.01"
                            class="input-principal">
                        <div class="field-error-message" id="error-edit-precio"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit-imagen" class="form-label">Ruta de imagen</label>
                    <input type="text" id="edit-imagen" placeholder="/assets/img/ambientes/nombre.jpg"
                        class="input-principal" autocomplete="off">
                    <div class="field-error-message" id="error-edit-imagen"></div>
                </div>

                <div class="form-group">
                    <label for="edit-estado" class="form-label">Estado <span>*</span></label>

                    <div class="select-principal-wrapper">
                        <select id="edit-estado" class="input-principal select-principal">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo / Mantenimiento</option>
                        </select>

                        <i class="fa-solid fa-chevron-down select-principal-icon"></i>
                    </div>

                    <div class="field-error-message" id="error-edit-estado"></div>
                </div>
            </div>

            <div class="ambiente-modal__footer">
                <?php renderBotonSecundario([
                    'id' => 'btnCancelarEditarAmbiente',
                    'tag' => 'button',
                    'type' => 'button',
                    'onclick' => 'cerrarModalEditar()',
                    'slot' => 'Cancelar',
                    'bgColor' => '#8E8E93',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#8E8E93',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#8E8E93',
                    'hoverBorderColor' => '#8E8E93',
                    'extraClass' => 'shrink-0',
                ]); ?>

                <?php renderBotonPrincipal([
                    'id' => 'btnGuardarEditarAmbiente',
                    'tag' => 'button',
                    'type' => 'button',
                    'onclick' => 'guardarEdicionAmbiente()',
                    'icon' => $basePath . '/assets/img/save_app.svg',
                    'slot' => 'Guardar Cambios',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'iconColor' => '#FFFFFF',
                    'iconHoverColor' => '#C90000',
                    'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
                ]); ?>
            </div>

        </div>
    </div>

    <script>
        window.ambienteRoutes = <?php echo json_encode($ambienteRoutes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

        // Permisos disponibles para el usuario actual
        const ambientesPermissions = {
            canCreate: <?php echo $ambientePermissions['canCreate'] ? 'true' : 'false'; ?>,
            canEdit: <?php echo $ambientePermissions['canEdit'] ? 'true' : 'false'; ?>,
            canDisable: <?php echo $ambientePermissions['canDisable'] ? 'true' : 'false'; ?>,
            canDelete: <?php echo $ambientePermissions['canDelete'] ? 'true' : 'false'; ?>
        };
    </script>

    <script src="<?php echo e($basePath); ?>/assets/js/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>
    <script src="<?php echo e($basePath); ?>/assets/js/ambiente.js?v=<?php echo assetVersion($projectRoot . '/assets/js/ambiente.js'); ?>"></script>
</body>

</html>
