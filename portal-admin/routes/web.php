<?php
/**
 * PROPOSITO: Actuar como el mapa de tránsito del sistema.
 * Sirve para vincular una URL específica (ej. /ambiente/guardar) y un método HTTP (GET/POST)
 * con el Controlador exacto que debe procesar esa petición.
 */
// $router lo crea public/index.php (Bramus\Router) y las URLs son relativas a
// /portal-admin. Cada controlador tiene el namespace igual a su carpeta en
// src/Controllers (PSR-4), así que 'A\B\XController@index' = src/Controllers/A/B/XController.php.

// Inicio: selección de módulo
$router->get('/', 'PortalAdmin\Controllers\HomeController@index');

// URLs antiguas (.php) que aún pueden estar en favoritos o en enlaces viejos
$router->get('/inicio.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/', true, 301); exit; });
$router->get('/dashboard.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/dashboard', true, 301); exit; });
$router->get('/colegiatura/dashboard.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/colegiatura_dashboard', true, 301); exit; });
$router->get('/eventos/dashboard.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/eventos_dashboard', true, 301); exit; });
$router->get('/Sistema_Seguridad/Permisos.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/permisos', true, 301); exit; });

// Qué hacer si alguien entra a una ruta que no existe (Error 404)
$router->set404(function() {
    header($_SERVER['SERVER_PROTOCOL'] . ' 404 Not Found');
    echo "404 - Ruta no definida en la nueva arquitectura del portal admin.";
});

//Portal Web
// Dashboard Principal
$router->get('/dashboard', 'PortalAdmin\Controllers\PortalWeb\DashboardController@index');

//Contenido
// Agenda
$router->get('/agenda', 'PortalAdmin\Controllers\PortalWeb\Contenido\AgendaController@index');

//bolsa laboral
$router->get('/bolsa_laboral', 'PortalAdmin\Controllers\PortalWeb\Contenido\BolsaLaboralController@index');

//comisiones
$router->get('/comisiones', 'PortalAdmin\Controllers\PortalWeb\Contenido\ComisionController@index');

//documentos institucionales
$router->get('/documentos', 'PortalAdmin\Controllers\PortalWeb\Contenido\DocumentoInstitucionalController@index');

//multimedia
$router->get('/multimedia', 'PortalAdmin\Controllers\PortalWeb\Contenido\MultimediaController@index');

//publicaciones
$router->get('/publicaciones', 'PortalAdmin\Controllers\PortalWeb\Contenido\PublicacionController@index');

//nueva publicación (crear/editar, ?id= activa modo edición)
$router->get('/gestion_contenido/nueva_publicacion.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/publicaciones/nueva' . (isset($_GET['id']) ? '?id=' . urlencode($_GET['id']) : ''), true, 301); exit; });
$router->get('/publicaciones/nueva', 'PortalAdmin\Controllers\PortalWeb\Contenido\NuevaPublicacionController@index');

//Gestión operativa
//mesa de partes
$router->get('/mesa_partes', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\MesaPartesController@index');

//tikets
$router->get('/tickets', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TicketController@index');

//tipo tramites
$router->get('/tipo_tramites', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TipoTramiteController@index');

//tramites
$router->get('/tramites', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TramiteController@index');

//Configuración
//Ambiente
$router->get('/ambiente', 'PortalAdmin\Controllers\PortalWeb\Configuracion\AmbienteController@index');
$router->get('/ambiente/listar', 'PortalAdmin\Controllers\PortalWeb\Configuracion\AmbienteController@listar');
$router->post('/ambiente/guardar', 'PortalAdmin\Controllers\PortalWeb\Configuracion\AmbienteController@guardar');
$router->post('/ambiente/actualizar', 'PortalAdmin\Controllers\PortalWeb\Configuracion\AmbienteController@actualizar');
$router->post('/ambiente/estado', 'PortalAdmin\Controllers\PortalWeb\Configuracion\AmbienteController@cambiarEstado');
$router->post('/ambiente/eliminar', 'PortalAdmin\Controllers\PortalWeb\Configuracion\AmbienteController@eliminar');

//Asignar permisos
$router->get('/permisos', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PermisoController@index');
$router->get('/permisos/cargos', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PermisoController@cargos');
$router->get('/permisos/catalogo', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PermisoController@catalogo');
$router->get('/permisos/contexto', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PermisoController@contexto');
$router->get('/permisos/asignados', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PermisoController@asignados');
$router->post('/permisos/guardar', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PermisoController@guardar');
$router->get('/permisos/refrescar', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PermisoController@refrescar');

//etiquetas -- mismo patrón de redirect 301 que Sistema_Seguridad/Permisos.php arriba
$router->get('/gestion_contenido/etiquetas.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/etiquetas', true, 301); exit; });
$router->get('/etiquetas', 'PortalAdmin\Controllers\PortalWeb\Configuracion\EtiquetaController@index');

//datos generales del colegio (identidad legal)
$router->get('/Sistema_Seguridad/datos_generales_colegio.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/datos_generales_colegio', true, 301); exit; });
$router->get('/datos_generales_colegio', 'PortalAdmin\Controllers\PortalWeb\Configuracion\DatosGeneralesColegioController@index');

//banners y accesos rápidos
$router->get('/Sistema_Seguridad/Banners_AccesosRapidos.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/accesos_rapidos', true, 301); exit; });
$router->get('/accesos_rapidos', 'PortalAdmin\Controllers\PortalWeb\Configuracion\BannerAccesoRapidoController@index');

//cargos (roles institucionales)
$router->get('/Sistema_Seguridad/Roles.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/cargos', true, 301); exit; });
$router->get('/cargos', 'PortalAdmin\Controllers\PortalWeb\Configuracion\CargoController@index');

//usuarios
$router->get('/Sistema_Seguridad/Usuarios.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/usuarios', true, 301); exit; });
$router->get('/usuarios', 'PortalAdmin\Controllers\PortalWeb\Configuracion\UsuarioController@index');

//identidad visual
$router->get('/Sistema_Seguridad/configuracion.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/identidad_visual', true, 301); exit; });
$router->get('/identidad_visual', 'PortalAdmin\Controllers\PortalWeb\Configuracion\IdentidadVisualController@index');

//página de inicio del portal
$router->get('/estructura/pagina_inicio.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/pagina_inicio', true, 301); exit; });
$router->get('/pagina_inicio', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PaginaInicioController@index');


//Colegiatura
//Administrar

//Aseguradora
$router->get('/aseguradora', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\AseguradoraController@index');

//centro laboral
$router->get('/centro_laboral', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\CentroLaboralController@index');

//estado civil
$router->get('/estado_civil', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\EstadoCivilController@index');

//grado académico
$router->get('/grados_academicos', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\GradoAcademicoController@index');

//redes sociales (catálogo) -- sin enlace en el sidebar, ver RedSocialController
$router->get('/redes_sociales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\RedSocialController@index');

//redes sociales del colegio (enlaces) -- sin enlace en el sidebar, el docente aún no indica el menú, ver CdlRedSocialController
$router->get('/cdl_redes_sociales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\CdlRedSocialController@index');

//vinculo familiar
$router->get('/vinculo_familiar', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\VinculoFamiliarController@index');

//situaciones laborales
$router->get('/situaciones_laborales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\SituacionLaboralController@index');

//ubigeo
$router->get('/ubigeo', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\UbigeoController@index');

//Información del colegiado
//Datos del colegiado
$router->get('/datos_generales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\ColegiadoController@index');

//Centro de estudios
$router->get('/centros_estudio', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\CentroEstudioController@index');

//Familiar
$router->get('/familiar', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\FamiliarController@index');

//Formaciones profesionales
$router->get('/formaciones_profesionales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\FormacionProfesionalController@index');

//Información laboral
$router->get('/informacion_laboral', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralController@index');

//Sanciones
$router->get('/sanciones', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Sanciones\SancionController@index');

//Miembros vitalicios
$router->get('/miembros_vitalicios', 'PortalAdmin\Controllers\Colegiatura\Colegiado\MiembrosVitalicios\MiembrosVitaliciosController@index');

//Reportes
$router->get('/reportes_colegiado', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Reportes\ReporteController@index');

//Colegiatura
//Administrar
//Categorias
$router->get('/categorias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\CategoriaController@index');

//configurarcion de constancias
$router->get('/config_constancias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\ConfigConstanciaController@index');

//Estados de habilitación
$router->get('/estados_habilitacion', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionController@index');

//Nacionalidades
$router->get('/nacionalidades', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\NacionalidadController@index');

//requisitos
$router->get('/requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\RequisitoController@index');

//establecer requisitos
$router->get('/establecer_requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Requisitos\EstablecerRequisitosController@index');

//ver requisitos
$router->get('/ver_requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Requisitos\VerRequisitosController@index');

//expediente
$router->get('/expediente', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\ExpedienteColegiado\ExpedienteController@index');

//Incorporar colegiado
$router->get('/incorporar_colegiados', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadosController@index');
$router->get('/trazabilidad_expedientes', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedientesController@index');

//Constancias
$router->get('/generar_constancias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Constancias\GenerarConstanciasController@index');

//reportes colegiatura
$router->get('/reportes_colegiatura', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Reportes\ReportesColegiaturaController@index');

//dashboard
$router->get('/colegiatura_dashboard', 'PortalAdmin\Controllers\Colegiatura\DashboardController@index');

//dashboard
$router->get('/eventos_dashboard', 'PortalAdmin\Controllers\Eventos\DashboardController@index');

//tipo evento
$router->get('/tipo_evento', 'PortalAdmin\Controllers\Eventos\Administrar\TipoEventoController@index');

//Gestionar evento
$router->get('/curso_evento', 'PortalAdmin\Controllers\Eventos\Eventos\CursoEventoController@index');

//inscripcion
$router->get('/inscripcion', 'PortalAdmin\Controllers\Eventos\Eventos\InscripcionController@index');

//Asistencia asamblea
$router->get('/asistencias_asamblea', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@index');
$router->get('/asistencias_asamblea/asambleas', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@asambleas');
$router->get('/asistencias_asamblea/listar', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@listar');
$router->post('/asistencias_asamblea/generar', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@generar');
$router->post('/asistencias_asamblea/marcar', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@marcar');
$router->post('/asistencias_asamblea/marcar_todos', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@marcarTodos');
$router->post('/asistencias_asamblea/reiniciar', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@reiniciar');
$router->post('/asistencias_asamblea/guardar', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@guardar');
$router->post('/asistencias_asamblea/verificar_pago', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@verificarPago');
$router->post('/asistencias_asamblea/cerrar', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@cerrar');
$router->post('/asistencias_asamblea/eliminar', 'PortalAdmin\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@eliminar');

//Convocatoria asamblea
$router->get('/convocatoria_asamblea', 'PortalAdmin\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@index');
$router->get('/convocatoria_asamblea/listar', 'PortalAdmin\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@listar');
$router->post('/convocatoria_asamblea/crear', 'PortalAdmin\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@crear');
$router->post('/convocatoria_asamblea/editar', 'PortalAdmin\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@editar');
$router->post('/convocatoria_asamblea/estado', 'PortalAdmin\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@estado');
$router->post('/convocatoria_asamblea/estado_multiple', 'PortalAdmin\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@estadoMultiple');
$router->post('/convocatoria_asamblea/eliminar', 'PortalAdmin\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@eliminar');
$router->post('/convocatoria_asamblea/eliminar_multiple', 'PortalAdmin\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@eliminarMultiple');

//Pagos
//Administrar
$router->get('/pagos/formas_pago.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/formas_pago', true, 301); exit; });
$router->get('/formas_pago', 'PortalAdmin\Controllers\Pagos\Administrar\FormaPagoController@index');

$router->get('/pagos/conceptos_cobro.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/conceptos_cobro', true, 301); exit; });
$router->get('/conceptos_cobro', 'PortalAdmin\Controllers\Pagos\Administrar\ConceptoCobroController@index');

$router->get('/pagos/personas.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/personas', true, 301); exit; });
$router->get('/personas', 'PortalAdmin\Controllers\Pagos\Administrar\PersonaController@index');

$router->get('/pagos/tipos_comprobante.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/tipos_comprobante', true, 301); exit; });
$router->get('/tipos_comprobante', 'PortalAdmin\Controllers\Pagos\Administrar\TipoComprobanteController@index');

$router->get('/pagos/tipos_documento_identidad.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/tipos_documento_identidad', true, 301); exit; });
$router->get('/tipos_documento_identidad', 'PortalAdmin\Controllers\Pagos\Administrar\TipoDocumentoController@index');

$router->get('/pagos/regiones.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/regiones', true, 301); exit; });
$router->get('/regiones', 'PortalAdmin\Controllers\Pagos\Administrar\RegionController@index');

//trabajador -- sin enlace en el sidebar, accesible por URL directa
$router->get('/pagos/trabajadores.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/trabajadores', true, 301); exit; });
$router->get('/trabajadores', 'PortalAdmin\Controllers\Pagos\TrabajadorController@index');

//dashboard
$router->get('/pagos/dashboard.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/pagos_dashboard', true, 301); exit; });
$router->get('/pagos_dashboard', 'PortalAdmin\Controllers\Pagos\DashboardController@index');

//colegiado
$router->get('/pagos/colegiados.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/colegiado_pago', true, 301); exit; });
$router->get('/colegiado_pago', 'PortalAdmin\Controllers\Pagos\Colegiado\ColegiadoPagoController@index');

$router->get('/pagos/reportes_pagos_colegiado.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/reportes_pagos_colegiado', true, 301); exit; });
$router->get('/reportes_pagos_colegiado', 'PortalAdmin\Controllers\Pagos\Colegiado\ReportesPagosColegiadoController@index');

//eventos
$router->get('/pagos/gestionar_pagos_eventos.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/gestionar_pagos_eventos', true, 301); exit; });
$router->get('/gestionar_pagos_eventos', 'PortalAdmin\Controllers\Pagos\Eventos\GestionarPagosEventosController@index');

$router->get('/pagos/reportes_pagos_eventos.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/reportes_pagos_eventos', true, 301); exit; });
$router->get('/reportes_pagos_eventos', 'PortalAdmin\Controllers\Pagos\Eventos\ReportesPagosEventosController@index');

//cliente -- sin enlace en el sidebar, cascarón pendiente de implementación
$router->get('/pagos/clientes.php', function () { header('Location: ' . BASE_PATH . '/portal-admin/clientes', true, 301); exit; });
$router->get('/clientes', 'PortalAdmin\Controllers\Pagos\ClienteController@index');