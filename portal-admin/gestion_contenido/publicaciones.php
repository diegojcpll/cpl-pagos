<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('publicaciones', 'view');
$canCreatePublicacion = hasPermission('publicaciones', 'create');
$canEditPublicacion = hasPermission('publicaciones', 'edit');
$canDuplicatePublicacion = hasPermission('publicaciones', 'duplicate');
$canChangeStatusPublicacion = hasPermission('publicaciones', 'change_status');
$canDeletePublicacion = hasPermission('publicaciones', 'delete');
$currentSection = 'contenido';
$currentSubsection = 'publicaciones';

$pageTitle = 'Publicaciones';
$adminHead = __DIR__ . '/../partials/admin_head.php';

/*
|--------------------------------------------------------------------------
| Publicaciones reales (reemplaza la data de ejemplo)
|--------------------------------------------------------------------------
|
| El listado en tabla (#pub-tbody) se vuelve a poblar solo con datos reales
| vía JS (pubCargarTabla() -> api/publicaciones.php?action=listar), pero la
| vista de tarjetas no tiene ese refresco por AJAX, así que necesita datos
| reales desde el primer render. Reutilizamos la misma consulta que ya usa
| la API, para no mantener dos fuentes de verdad distintas.
*/

function pubAvatarColor(string $texto, array $colores): string
{
    $hash = 0;
    foreach (str_split($texto) as $caracter) {
        $hash = ord($caracter) + (($hash << 5) - $hash);
    }
    return $colores[abs($hash) % count($colores)];
}

function pubIniciales(string $nombre): string
{
    $palabras = array_slice(preg_split('/\s+/', trim($nombre)) ?: [], 0, 2);
    $iniciales = array_map(
        fn($palabra) => mb_strtoupper(mb_substr($palabra, 0, 1, 'UTF-8'), 'UTF-8'),
        $palabras
    );
    $resultado = implode('', $iniciales);
    return $resultado !== '' ? $resultado : 'AD';
}

/**
 * Traduce el nombre real de TIPO_CONTENIDO (plural, ej. "Noticias")
 * a la clase CSS singular que ya existe en public.css (ej. "noticia").
 * Debe coincidir con el mapeo de _tipoInfo() en publicaciones_api.js.
 */
function pubTipoClase(string $nombre): string
{
    $mapa = [
        'Noticias' => 'noticia',
        'Comunicados' => 'comunicado',
        'Eventos' => 'evento',
        'Boletines' => 'boletin',
        'Convenios' => 'convenio',
        'Cursos' => 'curso',
    ];

    return $mapa[$nombre] ?? 'noticia';
}

$avatarColors = ['#6d28d9', '#0088FF', '#374151', '#065f46', '#b45309', '#be185d', '#0369a1'];

$pdo = DB::connect();
$stmtPub = $pdo->prepare("
    SELECT
        p.pub_id, p.pub_titulo, p.pub_estado, p.pub_destacado, p.pub_vistas,
        p.pub_fecha_pub, p.pub_created_at,
        tc.tc_nombre AS tipo_nombre,
        COALESCE(u.usu_nombre_usuario, 'Administrador') AS autor_nombre
    FROM publicacion p
    JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
    LEFT JOIN usuario u ON u.usu_id = p.pub_autor_id
    ORDER BY COALESCE(p.pub_fecha_pub, p.pub_created_at) DESC
    LIMIT 60
");
$stmtPub->execute();
$filasPublicaciones = $stmtPub->fetchAll(PDO::FETCH_ASSOC);

$publicaciones = array_map(function (array $fila) use ($avatarColors): array {
    $autor = $fila['autor_nombre'] !== '' ? $fila['autor_nombre'] : 'Administrador';
    $fechaRaw = $fila['pub_fecha_pub'] ?? $fila['pub_created_at'];

    return [
        'id' => (int) $fila['pub_id'],
        'titulo' => $fila['pub_titulo'],
        'tipo' => $fila['tipo_nombre'],
        'estado' => $fila['pub_estado'],
        'fecha' => $fechaRaw,
        'fechaL' => $fechaRaw ? date('d M Y', strtotime($fechaRaw)) : '—',
        'autor' => $autor,
        'ini' => pubIniciales($autor),
        'color' => pubAvatarColor($autor, $avatarColors),
        'vistas' => $fila['pub_vistas'] !== null ? (int) $fila['pub_vistas'] : null,
        'destacado' => (int) $fila['pub_destacado'] === 1,
    ];
}, $filasPublicaciones);

?>

<!DOCTYPE html>
<html lang="es">

<?php require_once $adminHead; ?>

<script>
    // Esta página necesita el color "primary" y desactivar el preflight
    // de Tailwind (usados por las clases hover:text-primary del listado).
    tailwind.config = {
        corePlugins: {
            preflight: false,
        },
        theme: {
            extend: {
                colors: {
                    primary: '#0088FF',
                    'primary-hover': '#1a54c0'
                }
            }
        }
    }
</script>

<script>
    // Variables de permisos para el JavaScript
    const publicacionesPermissions = {
        canCreate: <?php echo $canCreatePublicacion ? 'true' : 'false'; ?>,
        canEdit: <?php echo $canEditPublicacion ? 'true' : 'false'; ?>,
        canDuplicate: <?php echo $canDuplicatePublicacion ? 'true' : 'false'; ?>,
        canChangeStatus: <?php echo $canChangeStatusPublicacion ? 'true' : 'false'; ?>,
        canDelete: <?php echo $canDeletePublicacion ? 'true' : 'false'; ?>
    };
</script>

<body class="publicaciones-page bg-gray-50 min-h-screen">
    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">

            <main class="flex-1 p-8">
                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span>Contenido</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Publicaciones</span>
                </nav>

                <!-- Encabezado -->
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="flex items-center gap-2 text-[32px] font-bold text-gray-900">
                            <i class="fa-solid <?php echo htmlspecialchars($moduleIcon, ENT_QUOTES, 'UTF-8'); ?> text-[#c90000] text-[24px]" aria-hidden="true"></i>
                            Publicaciones
                        </h1>
                        <p class="text-sm text-gray-500 mt-1">Gestiona todas las publicaciones del portal.</p>
                    </div>
                </div>

                <!-- Barra de filtros -->
                <div
                    class="bg-white rounded-xl border border-gray-200 shadow-sm px-4 py-3 mb-3 flex items-center gap-3 flex-wrap">

                    <!-- Búsqueda -->
                    <div class="relative flex-1 min-w-48">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8" />
                            <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                        </svg>
                        <input id="pub-search" type="text" placeholder="Buscar publicaciones..."
                            oninput="filtrarPublicaciones()"
                            class="w-full h-[44px] pl-9 pr-3 text-sm text-[#111111] placeholder:text-[#757575] border border-[#d1d5db] rounded-[12px] focus:outline-none focus:ring-0 focus:border-[#C90000] transition-colors" />
                    </div>

                    <!-- Filtro tipo — cselect -->
                    <div id="cs-filtro-tipo" class="cselect"></div>

                    <!-- Filtro estado — cselect -->
                    <div id="cs-filtro-estado" class="cselect"></div>

                    <!-- Ordenamiento — cselect -->
                    <div id="cs-filtro-orden" class="cselect"></div>

                    <?php if ($canCreatePublicacion): ?>
                        <?php renderBotonPrincipal([
                            'id' => 'btnNuevaPublicacion',
                            'tag' => 'a',
                            'href' => 'nueva_publicacion.php',
                            'icon' => $basePath . '/assets/img/plus_app.svg',
                            'slot' => 'Nueva publicación',
                            'bgColor' => '#C90000',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#C90000',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#C90000',
                            'iconColor' => '#FFFFFF',
                            'iconHoverColor' => '#C90000',
                            'extraClass' => 'rounded-[8px] px-[18px] text-[14px] font-semibold shrink-0 btn-nueva-pub-44',
                        ]); ?>
                    <?php endif; ?>

                </div>

                <!-- Barra de selección masiva -->
                <div class="sel-bar" id="pub-sel-bar">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    <span id="pub-sel-count">0 seleccionados</span>
                    <div class="flex-1"></div>
                    <!-- Cambiar estado masivo — cselect -->
                    <?php if ($canChangeStatusPublicacion): ?>
                        <div id="cs-sel-estado" class="cselect"></div>
                    <?php endif; ?>
                    <?php if ($canDeletePublicacion): ?>
                        <button onclick="pubEliminarSel()" class="btn-sm btn-sm-danger">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Eliminar
                        </button>
                    <?php endif; ?>
                    <button onclick="pubDeselAll()" class="btn-sm">✕ Cancelar</button>
                </div>

                <!-- VISTA TABLA -->
                <div id="vista-tabla" class="bg-white rounded-xl border border-gray-200 shadow-sm">

                    <table class="pub-table">
                        <thead>
                            <tr>
                                <th>
                                    <input type="checkbox" id="pub-chk-all" onchange="pubToggleAll(this)"
                                        class="rounded border-gray-300 w-4 h-4">
                                </th>
                                <th class="col-titulo">Título</th>
                                <th class="col-center">Tipo</th>
                                <th class="col-center">Estado</th>
                                <th class="col-center">Fecha</th>
                                <th class="col-center">Autor</th>
                                <th class="col-center">Vistas</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="pub-tbody">
                            <?php
                            $iconos_tipo = [
                                'Noticias' => '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>',
                                'Comunicados' => '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                                'Eventos' => '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
                                'Boletines' => '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>',
                                'Convenios' => '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
                                'Cursos' => '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>',
                            ];
                            $est_icons = [
                                'publicado' => '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>',
                                'borrador' => '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>',
                                'programado' => '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 6v6l4 2"/></svg>',
                            ];
                            $est_labels = ['publicado' => 'Publicado', 'borrador' => 'Borrador', 'programado' => 'Programado'];

                            // $publicaciones ya viene calculado arriba con datos reales de la BD.
                            foreach ($publicaciones as $p):
                                $tipo_key = pubTipoClase($p['tipo']);
                                $ico_tipo = $iconos_tipo[$p['tipo']] ?? '';
                                $ico_est = $est_icons[$p['estado']] ?? '';
                                $lbl_est = $est_labels[$p['estado']] ?? $p['estado'];
                                $star = $p['destacado']
                                    ? '<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-amber-400 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>'
                                    : '';
                            ?>
                                <tr data-id="<?= $p['id'] ?>"
                                    data-titulo="<?= htmlspecialchars(strtolower($p['titulo'])) ?>"
                                    data-tipo="<?= $p['tipo'] ?>" data-estado="<?= $p['estado'] ?>"
                                    data-fecha="<?= $p['fecha'] ?>" data-vistas="<?= $p['vistas'] ?? 0 ?>">

                                    <td><input type="checkbox" class="pub-row-chk rounded border-gray-300 w-4 h-4"
                                            onchange="pubToggleRow(this)"></td>

                                    <td>
                                        <div class="flex items-center gap-2">
                                            <?= $star ?>
                                            <a href="nueva_publicacion.php?id=<?= $p['id'] ?>"
                                                class="pub-titulo-link font-medium text-gray-800 hover:text-primary transition-colors text-sm">
                                                <?= htmlspecialchars($p['titulo']) ?>
                                            </a>
                                        </div>
                                    </td>

                                    <td class="col-center">
                                        <span class="chip-tipo chip-<?= $tipo_key ?>"><?= $ico_tipo ?>
                                            <?= $p['tipo'] ?></span>
                                    </td>

                                    <td class="col-center">
                                        <span class="chip chip-<?= $p['estado'] ?> pub-estado-chip">
                                            <?= $ico_est ?>
                                            <span class="chip-label"><?= $lbl_est ?></span>
                                        </span>
                                    </td>

                                    <td class="col-center text-gray-500 text-sm"><?= $p['fechaL'] ?></td>

                                    <td class="col-autor">
                                        <div class="autor-inner">
                                            <span class="avatar"
                                                style="background:<?= $p['color'] ?>"><?= $p['ini'] ?></span>
                                            <span class="text-sm text-gray-700"><?= $p['autor'] ?></span>
                                        </div>
                                    </td>

                                    <td class="col-center text-gray-500 text-sm"><?= $p['vistas'] ?? '—' ?></td>

                                    <td>
                                        <?php $canShowActions = $canEditPublicacion || $canDuplicatePublicacion || $canChangeStatusPublicacion || $canDeletePublicacion; ?>
                                        <?php if ($canShowActions): ?>
                                            <div class="pub-actions-wrap">
                                                <button class="btn-dots"
                                                    onclick="pubAbrirMenu(event, <?= $p['id'] ?>)">···</button>
                                                <div class="dropdown-pub" id="pub-dd-<?= $p['id'] ?>">
                                                    <?php if ($canEditPublicacion): ?>
                                                        <div class="dd-item" onclick="pubEditar(<?= $p['id'] ?>)">
                                                            <span>Editar</span>
                                                            <svg width="13" height="13" fill="none" stroke="currentColor"
                                                                stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                            </svg>
                                                        </div>
                                                        <div class="dd-sep"></div>
                                                    <?php endif; ?>
                                                    <?php if ($canDuplicatePublicacion): ?>
                                                        <div class="dd-item" onclick="pubDuplicar(<?= $p['id'] ?>)">
                                                            <span>Duplicar</span>
                                                            <svg width="13" height="13" fill="none" stroke="currentColor"
                                                                stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                            </svg>
                                                        </div>
                                                        <div class="dd-sep"></div>
                                                    <?php endif; ?>
                                                    <?php if ($canChangeStatusPublicacion): ?>
                                                        <div class="dd-item" onclick="pubAbrirModalEstado(<?= $p['id'] ?>)">
                                                            <span>Cambiar estado</span>
                                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                                            </svg>
                                                        </div>
                                                        <div class="dd-sep"></div>
                                                    <?php endif; ?>
                                                    <?php if ($canDeletePublicacion): ?>
                                                        <div class="dd-item red" onclick="pubEliminar(<?= $p['id'] ?>)">
                                                            <span>Eliminar</span>
                                                            <svg width="13" height="13" fill="none" stroke="currentColor"
                                                                stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                            </svg>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div id="pub-empty" class="py-16 text-center text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <p class="text-sm font-medium">Sin resultados</p>
                        <p class="text-xs mt-1">Prueba con otra búsqueda o filtro</p>
                    </div>
                </div>

                <!-- VISTA TARJETAS -->
                <div id="vista-tarjetas">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($publicaciones as $p): ?>
                            <div
                                class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden hover:shadow-md transition-shadow">
                                <div class="h-44 bg-blue-50 flex items-center justify-content: center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 text-blue-200 mx-auto"
                                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <div class="p-4">
                                    <div class="flex items-center justify-between mb-2">
                                        <span
                                            class="chip-tipo chip-<?= pubTipoClase($p['tipo']) ?>"><?= $iconos_tipo[$p['tipo']] ?? '' ?>
                                            <?= $p['tipo'] ?></span>
                                        <?php if ($p['destacado']): ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-400"
                                                viewBox="0 0 24 24" fill="currentColor">
                                                <path
                                                    d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                            </svg>
                                        <?php endif; ?>
                                    </div>
                                    <a href="nueva_publicacion.php?id=<?= $p['id'] ?>"
                                        class="font-semibold text-gray-800 hover:text-primary text-sm leading-snug block mb-3"><?= htmlspecialchars($p['titulo']) ?></a>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs text-gray-400"><?= $p['fechaL'] ?></span>
                                        <span class="chip chip-<?= $p['estado'] ?> chip--card-view">
                                            <?= $est_icons[$p['estado']] ?? '' ?>
                                            <span class="chip-label"><?= $est_labels[$p['estado']] ?></span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

            </main>
        </section>
    </div>

    <!-- MODAL ELIMINAR PUBLICACIÓN -->
    <div id="modal-eliminar-pub" class="modal-overlay hidden fixed inset-0 bg-black/40 z-[999] flex items-center justify-center p-4" onclick="if(event.target===this)pubCerrarEliminar()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6 relative">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-gray-900" id="titulo-modal-eliminar-pub">Eliminar publicación</h3>
                    <p class="text-sm text-gray-500">¿Estás seguro?</p>
                </div>
            </div>
            <p class="text-sm text-gray-500 mb-5" id="desc-modal-eliminar-pub">Esta acción no se puede deshacer.</p>
            <div class="flex justify-end gap-3">
                <button onclick="pubCerrarEliminar()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                    Cancelar
                </button>
                <button id="btn-confirmar-eliminar-pub"
                    class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors">
                    Eliminar
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL CONFIRMAR ESTADO MASIVO -->
    <div id="modal-estado-masivo-pub" class="modal-overlay hidden fixed inset-0 bg-black/40 z-[999] flex items-center justify-center p-4" onclick="if(event.target===this)pubCerrarEstadoMasivo()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6 relative">
            <div class="flex items-center gap-3 mb-4">
                <div id="icon-estado-masivo-container" class="w-10 h-10 rounded-full flex items-center justify-center shrink-0">
                    <svg id="icon-estado-masivo" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-gray-900" id="titulo-modal-estado-masivo">Cambiar estado</h3>
                    <p class="text-sm text-gray-500">¿Estás seguro?</p>
                </div>
            </div>
            <p class="text-sm text-gray-500 mb-5">Esta acción actualizará el estado de las publicaciones seleccionadas.</p>
            <div class="flex justify-end gap-3">
                <button onclick="pubCerrarEstadoMasivo()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                    Cancelar
                </button>
                <button id="btn-confirmar-estado-masivo-pub"
                    class="px-4 py-2 text-sm font-medium text-white rounded-lg transition-colors">
                    Confirmar
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL CAMBIAR ESTADO PUBLICACIÓN -->
    <div id="modal-estado-pub" class="modal-overlay hidden fixed inset-0 bg-black/40 z-50 items-center justify-center p-4" onclick="if(event.target===this)pubCerrarModalEstadoCustom()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6">
            <h3 class="font-bold text-gray-900 mb-4" id="titulo-modal-estado-pub">Cambiar estado</h3>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Selecciona el nuevo estado:</label>
                <select id="select-modal-estado-pub" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm p-2 border">
                    <option value="publicado">Publicado</option>
                    <option value="borrador">Borrador</option>
                    <option value="programado" disabled>Programado (Propuesta - No disponible)</option>
                </select>
            </div>
            <div class="flex justify-end gap-3">
                <button onclick="pubCerrarModalEstadoCustom()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                    Cancelar
                </button>
                <button id="btn-confirmar-estado-pub"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors">
                    Guardar
                </button>
            </div>
        </div>
    </div>

    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>
    <script src="<?php echo $basePath; ?>/assets/js/contenido.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/contenido.js'); ?>"></script>
    <script src="<?php echo $basePath; ?>/assets/js/publicaciones_api.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/publicaciones_api.js'); ?>"></script>
    <script src="<?php echo $basePath; ?>/assets/js/publicaciones_fixes.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/publicaciones_fixes.js'); ?>"></script>
</body>

</html>