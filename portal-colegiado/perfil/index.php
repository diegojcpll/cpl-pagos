<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
$user = portal_require_auth();
$pageTitle = 'Perfil de Usuario';
$currentSection = 'perfil';

$fullName = trim(($user['per_nombres'] ?? '') . ' ' . ($user['per_ape_paterno'] ?? '') . ' ' . ($user['per_ape_materno'] ?? ''));

// Obtenemos el nombre de la categoría dinámicamente desde la BD
$categoriaNombre = portal_lookup_name('categoria', $user['cat_id'] ?? null) ?? 'Nombrado';

$profileData = [
    'nombre' => $fullName !== '' ? $fullName : 'colegiado',
    'col_nro_registro_cpp' => $user['col_nro_registro_cpp'] ?? 'N/A',
    'per_email' => $user['per_email'] ?? 'No registrado',
    'per_celular' => $user['per_celular'] ?? 'No registrado',
    'per_telefono' => $user['per_telefono'] ?? 'No registrado',
    'per_direccion' => $user['per_direccion'] ?? 'No registrado',
    'ubigeo' => portal_lookup_name('ubigeo', $user['ubigeo_id'] ?? null) ?? 'No registrado',
    'per_nro_dociden' => $user['per_nro_dociden'] ?? 'N/A',
    'per_genero' => ($user['per_genero'] ?? '') === 'F' ? 'Femenino' : (($user['per_genero'] ?? '') === 'M' ? 'Masculino' : 'No registrado'),
    'col_estciv' => $user['col_estciv'] ?? null,
    'contacto_emergencia' => $user['contacto_emergencia'] ?? 'No registrado',
];

$estadoCivilMap = ['S' => 'Soltero(a)', 'C' => 'Casado(a)', 'D' => 'Divorciado(a)', 'V' => 'Viudo(a)'];
$fotoRuta = !empty($user['per_foto']) ? BASE_PATH . '/' . $user['per_foto'] : null;
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/colegiado_head.php'; ?>
<body class="flex">
    <?php include __DIR__ . '/../partials/colegiado_sidebar.php'; ?>
    
    <main class="flex-1 p-8 h-screen overflow-y-auto">
        <div class="flex flex-col gap-6 w-full">
            
            <div class="bg-white rounded-[24px] p-6 shadow-react border border-slate-50 flex flex-col md:flex-row items-center gap-8">
                <div class="flex flex-col items-center">
                    <div class="w-32 h-32 rounded-full border-4 border-slate-50 shadow-sm bg-slate-100 overflow-hidden flex items-center justify-center shrink-0">
                        <?php if($fotoRuta): ?>
                            <img src="<?php echo $fotoRuta; ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <i class="fa-solid fa-user text-slate-300 text-[50px]"></i>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex-1 text-center md:text-left">
                    <h1 class="m-0 text-[34px] text-slate-900 font-black leading-tight"><?php echo $profileData['nombre']; ?></h1>

                    <div class="mt-1 flex flex-col items-center md:items-start gap-2">
                        <div class="bg-slate-50 px-4 py-2 rounded-xl text-[13px] text-slate-700 font-bold border border-slate-100 uppercase inline-block">
                            REGISTRO CPP: <span class="text-[#ED1925] ml-1"><?php echo $profileData['col_nro_registro_cpp']; ?></span>
                        </div>
                        
                        <span class="bg-[#ED1925] text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-sm inline-block">
                            Colegiado <?php echo htmlspecialchars($categoriaNombre); ?>
                        </span>
                    </div>
                </div>

                <div class="flex flex-col gap-3 w-full md:w-[220px]">
                    <button onclick="toggleModal('modalEdit', true)" class="btn-primario flex items-center justify-center gap-2 text-center w-full">
                        <i class="fa-solid fa-pen-to-square"></i> Editar perfil
                    </button>
                    <a href="cv_pdf.php" target="_blank" class="btn-secundario flex items-center justify-center gap-2 text-center w-full !no-underline">
                        <i class="fa-solid fa-file-pdf"></i> Exportar cv (pdf)
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                <div class="bg-white rounded-[24px] p-6 shadow-react border border-slate-50">
                    <h3 class="border-l-4 border-[#ED1925] pl-3 mb-6 text-[20px] font-semibold text-slate-900">Datos de Contacto</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="col-span-1 md:col-span-2">
                            <div class="text-[12px] text-slate-500 mb-1">Email Personal</div>
                            <div class="text-[14px] text-[#ED1925] font-semibold"><?php echo $profileData['per_email']; ?></div>
                        </div>
                        <div>
                            <div class="text-[12px] text-slate-500 mb-1">Teléfono Celular</div>
                            <div class="text-[14px] text-slate-900 font-medium"><?php echo $profileData['per_celular']; ?></div>
                        </div>
                        <div>
                            <div class="text-[12px] text-slate-500 mb-1">Teléfono Fijo</div>
                            <div class="text-[14px] text-slate-900 font-medium"><?php echo $profileData['per_telefono']; ?></div>
                        </div>
                        <div class="col-span-1 md:col-span-2">
                            <div class="text-[12px] text-slate-500 mb-1">Dirección Actual</div>
                            <div class="text-[14px] text-slate-900 font-medium"><?php echo $profileData['per_direccion']; ?></div>
                            <div class="text-[12px] text-slate-400 mt-1"><?php echo htmlspecialchars($profileData['ubigeo']); ?></div>
                        </div>
                        <div class="col-span-1 md:col-span-2">
                            <div class="text-[12px] text-slate-500 mb-1">Contacto de Emergencia</div>
                            <div class="text-[14px] text-slate-900 font-medium"><?php echo $profileData['contacto_emergencia']; ?></div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-[24px] p-6 shadow-react border border-slate-50">
                    <h3 class="border-l-4 border-[#ED1925] pl-3 mb-6 text-[20px] font-semibold text-slate-900">Información Personal</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="md:col-span-2">
                            <div class="text-[12px] text-slate-500 mb-1">Número DNI</div>
                            <div class="text-[14px] text-slate-900 font-medium"><?php echo $profileData['per_nro_dociden']; ?></div>
                        </div>
                        <div>
                            <div class="text-[12px] text-slate-500 mb-1">Género</div>
                            <div class="text-[14px] text-slate-900 font-medium"><?php echo $profileData['per_genero']; ?></div>
                        </div>
                        <div>
                            <div class="text-[12px] text-slate-500 mb-1">Estado Civil</div>
                            <div class="text-[14px] text-slate-900 font-medium"><?php echo $estadoCivilMap[$profileData['col_estciv'] ?? ''] ?? 'N/A'; ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="modalEdit" class="modal-overlay" style="display: none;">
            <div class="modal-content !max-w-[850px]">
                <div class="flex justify-between items-start gap-3 mb-8 border-b border-slate-100 pb-5">
                    <h2 class="m-0 text-[24px] text-slate-900 font-black uppercase tracking-tight">Editar Información del Perfil</h2>
                    <button onclick="toggleModal('modalEdit', false)" class="text-slate-400 hover:text-red-500 text-3xl leading-none transition-colors shrink-0">&times;</button>
                </div>

                <form id="formPerfil" class="space-y-6" enctype="multipart/form-data">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5">
                        <div class="md:col-span-2">
                            <label class="block text-[13px] font-bold text-slate-700 mb-2 uppercase tracking-wide">Actualizar Fotografía</label>
                            <div id="uploadContainer" class="relative min-h-[140px] rounded-[24px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-6 cursor-pointer group overflow-hidden">
                                <input type="file" id="fileInput" name="foto" accept="image/png, image/jpeg" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
                                
                                <div id="stateDefault" class="flex flex-col items-center text-center">
                                    <div class="w-12 h-12 mb-3 flex items-center justify-center text-sky-500 group-hover:scale-110 transition-transform">
                                        <i class="fa-solid fa-file-arrow-up text-3xl"></i>
                                    </div>
                                    <p class="text-[14px] font-bold text-sky-500 m-0">selecciona o arrastra tu archivo</p>
                                    <p class="text-[12px] text-slate-400 mt-1 uppercase font-black">JPG o PNG max 50mb</p>
                                </div>

                                <div id="stateLoading" class="hidden w-full flex items-center justify-center gap-5 px-10">
                                    <i class="fa-solid fa-spinner fa-spin text-sky-500 text-2xl"></i>
                                    <div class="flex flex-col text-left">
                                        <p id="loadingFileName" class="text-[14px] font-bold text-slate-700 m-0 truncate max-w-[200px]"></p>
                                        <p class="text-[11px] text-sky-500 font-black uppercase tracking-widest">cargando...</p>
                                    </div>
                                </div>

                                <div id="stateSuccess" class="hidden w-full flex items-center justify-center gap-4">
                                    <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-green-500 shadow-sm border border-green-100">
                                        <i class="fa-solid fa-check text-lg"></i>
                                    </div>
                                    <div class="flex flex-col text-left">
                                        <p id="successFileName" class="text-[14px] font-bold text-slate-800 m-0 truncate max-w-[250px]"></p>
                                        <p class="text-[11px] text-green-500 font-black uppercase tracking-widest">cargado correctamente</p>
                                    </div>
                                </div>

                                <div id="stateError" class="hidden w-full flex items-center justify-center gap-4">
                                    <i class="fa-solid fa-triangle-exclamation text-red-500 text-3xl"></i>
                                    <div class="flex flex-col text-left">
                                        <p class="text-[14px] font-bold text-red-500 m-0">error al cargar el archivo</p>
                                        <p id="errorReason" class="text-[11px] text-red-400 font-black uppercase tracking-widest"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div><label class="block text-[11px] font-black text-slate-400 mb-1.5 uppercase">Nombre (Lectura)</label>
                            <input type="text" value="<?php echo $profileData['nombre']; ?>" disabled class="w-full h-[48px] rounded-xl border border-slate-100 px-4 text-[13px] bg-slate-100 text-slate-400 cursor-not-allowed shadow-inner"></div>
                            <div><label class="block text-[11px] font-black text-slate-400 mb-1.5 uppercase">DNI (Lectura)</label>
                            <input type="text" value="<?php echo $profileData['per_nro_dociden']; ?>" disabled class="w-full h-[48px] rounded-xl border border-slate-100 px-4 text-[13px] bg-slate-100 text-slate-400 cursor-not-allowed shadow-inner"></div>
                            <div><label class="block text-[11px] font-black text-slate-400 mb-1.5 uppercase">Registro (Lectura)</label>
                            <input type="text" value="<?php echo $profileData['col_nro_registro_cpp']; ?>" disabled class="w-full h-[48px] rounded-xl border border-slate-100 px-4 text-[13px] bg-slate-100 text-slate-400 cursor-not-allowed shadow-inner"></div>
                        </div>

                        <div><label class="block text-[13px] font-bold text-slate-700 mb-1.5 uppercase">Email Personal</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($profileData['per_email'] === 'No registrado' ? '' : $profileData['per_email']); ?>" class="w-full h-[48px] rounded-xl border border-slate-200 px-4 text-[14px] outline-none focus:border-[#ED1925] transition-all bg-white shadow-sm"></div>
                        
                        <div><label class="block text-[13px] font-bold text-slate-700 mb-1.5 uppercase">Celular</label>
                        <input type="text" name="celular" value="<?php echo htmlspecialchars($profileData['per_celular'] === 'No registrado' ? '' : $profileData['per_celular']); ?>" class="w-full h-[48px] rounded-xl border border-slate-200 px-4 text-[14px] outline-none focus:border-[#ED1925] transition-all bg-white shadow-sm"></div>
                        
                        <div><label class="block text-[13px] font-bold text-slate-700 mb-1.5 uppercase">Teléfono Fijo</label>
                        <input type="text" name="telefono" value="<?php echo htmlspecialchars($profileData['per_telefono'] === 'No registrado' ? '' : $profileData['per_telefono']); ?>" class="w-full h-[48px] rounded-xl border border-slate-200 px-4 text-[14px] outline-none focus:border-[#ED1925] transition-all bg-white shadow-sm"></div>
                        
                        <div><label class="block text-[13px] font-bold text-slate-700 mb-1.5 uppercase">Estado Civil</label>
                        <select name="estado_civil" class="w-full h-[48px] rounded-xl border border-slate-200 px-4 text-[14px] outline-none focus:border-[#ED1925] cursor-pointer bg-white shadow-sm">
                            <?php foreach($estadoCivilMap as $k => $v): ?>
                                <option value="<?php echo $k; ?>" <?php echo $profileData['col_estciv'] == $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                            <?php endforeach; ?>
                        </select></div>
                        
                        <div class="md:col-span-2"><label class="block text-[13px] font-bold text-slate-700 mb-1.5 uppercase">Dirección de Residencia</label>
                        <input type="text" name="direccion" value="<?php echo htmlspecialchars($profileData['per_direccion'] === 'No registrado' ? '' : $profileData['per_direccion']); ?>" class="w-full h-[48px] rounded-xl border border-slate-200 px-4 text-[14px] outline-none focus:border-[#ED1925] transition-all bg-white shadow-sm"></div>
                        
                        <div class="md:col-span-2"><label class="block text-[13px] font-bold text-slate-700 mb-1.5 uppercase">Contacto de Emergencia</label>
                        <input type="text" name="contacto_emergencia" value="<?php echo htmlspecialchars($profileData['contacto_emergencia'] === 'No registrado' ? '' : $profileData['contacto_emergencia']); ?>" placeholder="Nombre (Vínculo) - Celular" class="w-full h-[48px] rounded-xl border border-slate-200 px-4 text-[14px] outline-none focus:border-[#ED1925] transition-all bg-white shadow-sm"></div>
                    </div>

                    <div class="flex justify-end gap-4 pt-8 border-t border-slate-100">
                        <button type="button" onclick="toggleModal('modalEdit', false)" class="btn-secundario !px-10">Cancelar</button>
                        <button type="submit" class="btn-primario !px-10 shadow-lg shadow-red-200">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        function toggleModal(id, show) { document.getElementById(id).style.display = show ? 'grid' : 'none'; }

        const input = document.getElementById('fileInput');
        const container = document.getElementById('uploadContainer');
        const states = { default: document.getElementById('stateDefault'), loading: document.getElementById('stateLoading'), success: document.getElementById('stateSuccess'), error: document.getElementById('stateError') };

        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            Object.values(states).forEach(s => s.classList.add('hidden'));
            const isValidType = ['image/png', 'image/jpeg', 'image/jpg'].includes(file.type);
            const isValidSize = file.size <= 50 * 1024 * 1024;

            if (!isValidType || !isValidSize) {
                showError(!isValidType ? "Formato no permitido" : "Excede los 50MB");
                return;
            }

            container.className = "relative min-h-[140px] rounded-[24px] border-2 border-dashed border-sky-500 bg-sky-50 flex flex-col items-center justify-center p-6";
            states.loading.classList.remove('hidden');
            document.getElementById('loadingFileName').textContent = file.name;

            setTimeout(() => {
                states.loading.classList.add('hidden');
                container.className = "relative min-h-[140px] rounded-[24px] border-2 border-dashed border-green-500 bg-green-50 flex flex-col items-center justify-center p-6";
                states.success.classList.remove('hidden');
                document.getElementById('successFileName').textContent = file.name;
            }, 1000);
        });

        function showError(reason) {
            container.className = "relative min-h-[140px] rounded-[24px] border-2 border-dashed border-red-500 bg-red-50 flex flex-col items-center justify-center p-6";
            states.default.classList.add('hidden');
            states.error.classList.remove('hidden');
            document.getElementById('errorReason').textContent = reason;
            setTimeout(() => {
                states.error.classList.add('hidden');
                states.default.classList.remove('hidden');
                container.className = "relative min-h-[140px] rounded-[24px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-6 cursor-pointer group";
                input.value = ""; 
            }, 3000);
        }

        document.getElementById('formPerfil').addEventListener('submit', function(e) {
            e.preventDefault();
            const btnSubmit = this.querySelector('button[type="submit"]');
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';

            const formData = new FormData(this);

            fetch('procesar_perfil.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    location.reload(); 
                } else {
                    alert('Error al actualizar: ' + data.message);
                    btnSubmit.disabled = false;
                    btnSubmit.textContent = 'Guardar Cambios';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Hubo un error al procesar la solicitud.');
                btnSubmit.disabled = false;
                btnSubmit.textContent = 'Guardar Cambios';
            });
        });
    </script>
</body>
</html>