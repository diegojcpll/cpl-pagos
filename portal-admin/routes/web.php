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
$router->get('/agenda', 'PortalAdmin\Controllers\PortalWeb\AgendaController@index');

//bolsa laboral
$router->get('/bolsa_laboral', 'PortalAdmin\Controllers\PortalWeb\BolsaLaboralController@index');

//comisiones
$router->get('/comisiones', 'PortalAdmin\Controllers\PortalWeb\ComisionController@index');

//documentos institucionales
$router->get('/documentos', 'PortalAdmin\Controllers\PortalWeb\DocumentoInstitucionalController@index');

//multimedia
$router->get('/multimedia', 'PortalAdmin\Controllers\PortalWeb\MultimediaController@index');

//publicaciones
$router->get('/publicaciones', 'PortalAdmin\Controllers\PortalWeb\PublicacionController@index');

//Gestión operativa
//mesa de partes
$router->get('/mesa_partes', 'PortalAdmin\Controllers\PortalWeb\MesaPartesController@index');

//tikets
$router->get('/tickets', 'PortalAdmin\Controllers\PortalWeb\TicketController@index');

//tipo tramites
$router->get('/tipo_tramites', 'PortalAdmin\Controllers\PortalWeb\TipoTramiteController@index');

//tramites
$router->get('/tramites', 'PortalAdmin\Controllers\PortalWeb\TramiteController@index');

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