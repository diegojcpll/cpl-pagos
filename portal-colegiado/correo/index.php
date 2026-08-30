<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
$user = portal_require_auth();
$pageTitle = 'Correo Institucional';
$currentSection = 'correo';

$emailInstitucional = $user['per_email'] ?? '';
if ($emailInstitucional === '') {
    $dni = preg_replace('/\D+/', '', (string)($user['per_nro_dociden'] ?? ''));
    $emailInstitucional = $dni !== '' ? ($dni . '@cpl.org.pe') : 'No registrado';
}
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/colegiado_head.php'; ?>
<body class="flex">
    <?php include __DIR__ . '/../partials/colegiado_sidebar.php'; ?>
    <main class="flex-1 p-8 h-screen overflow-y-auto">
        <div class="flex flex-col gap-6 w-full">
            
            <div class="bg-gradient-to-br from-white to-slate-50 rounded-[30px] p-10 shadow-react border border-slate-100 flex flex-col md:flex-row items-center justify-between gap-10">
                <div class="flex-1">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-red-100 text-[#ED1925] rounded-full text-[12px] font-[700] mb-4">
                        <div class="w-2 h-2 bg-[#ED1925] rounded-full"></div> SERVICIO OFICIAL ACTIVO
                    </div>
                    <h1 class="m-0 mb-4 text-[32px] font-[800] text-slate-900 leading-tight">
                        Tu correo institucional <br />
                        <span class="text-[#ED1925]">CPP lambayeque</span>
                    </h1>
                    <div class="mb-4 text-[14px] font-bold text-slate-700 break-all">
                        <?php echo htmlspecialchars((string)$emailInstitucional); ?>
                    </div>
                    <p class="text-[15px] text-slate-500 leading-relaxed mb-7 max-w-[500px]">
                        Accede a tu bandeja de entrada oficial para mantener una comunicación segura y profesional. Aquí recibirás notificaciones importantes, boletines y resoluciones del colegio.
                    </p>
                    <div class="flex gap-4 items-center flex-wrap">
                        <button onclick="window.open('https://mail.google.com/', '_blank')" class="btn-primario">Ingresar al webmail ↗</button>
                        <span class="text-[13px] text-slate-400 font-medium">Abre en una nueva pestaña</span>
                    </div>
                </div>

                <div class="flex-1 flex justify-center cpl-ilustracion-wrap">
                    <div class="cpl-ilustracion bg-gradient-to-br from-red-100 to-white rounded-full grid place-items-center relative shadow-[0_20px_60px_rgba(237,25,37,0.08)]">
                        <i class="fa-solid fa-envelope text-[#ED1925]"></i>
                        <div class="cpl-ilustracion__badge cpl-ilustracion__badge--sup bg-white p-2 rounded-xl shadow-md text-[18px]">📧</div>
                        <div class="cpl-ilustracion__badge cpl-ilustracion__badge--inf bg-white p-2 rounded-xl shadow-md text-[18px]">🔒</div>
                    </div>
                </div>
            </div>

            <div class="cpl-banda bg-slate-800 rounded-[24px] flex justify-between items-center flex-wrap gap-5">
                <div>
                    <h3 class="m-0 mb-1 text-white text-[17px] font-[700]">¿Tienes problemas para acceder?</h3>
                    <p class="m-0 text-slate-400 text-[13px]">Si olvidaste tu contraseña o tu cuenta está bloqueada, podemos ayudarte a recuperarla.</p>
                </div>
                <button class="cpl-acciones bg-white/10 border border-white/20 text-white px-5 py-2.5 rounded-xl font-semibold text-[13px] hover:bg-white/20 transition-all">
                    Solicitar ayuda
                </button>
            </div>
        </div>
    </main>
</body>
</html>