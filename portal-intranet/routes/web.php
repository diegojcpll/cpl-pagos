<?php
/**
 * PROPOSITO: Actuar como el mapa de tránsito del sistema.
 * Sirve para vincular una URL específica (ej. /ambiente/guardar) y un método HTTP (GET/POST)
 * con el Controlador exacto que debe procesar esa petición.
 */
// $router lo crea public/index.php (Bramus\Router) y las URLs son relativas a
// /portal-intranet. Cada controlador tiene el namespace igual a su carpeta en
// src/Controllers (PSR-4), así que 'A\B\XController@index' = src/Controllers/A/B/XController.php.

// Inicio: selección de módulo
$router->get('/', 'PortalIntranet\Controllers\HomeController@index');

// URLs antiguas (.php) que aún pueden estar en favoritos o en enlaces viejos
$router->get('/inicio.php', function () { header('Location: ' . INTRANET_BASE . '/', true, 301); exit; });
$router->get('/dashboard.php', function () { header('Location: ' . INTRANET_BASE . '/dashboard', true, 301); exit; });
$router->get('/colegiatura/dashboard.php', function () { header('Location: ' . INTRANET_BASE . '/colegiatura_dashboard', true, 301); exit; });
$router->get('/eventos/dashboard.php', function () { header('Location: ' . INTRANET_BASE . '/eventos_dashboard', true, 301); exit; });
$router->get('/Sistema_Seguridad/Permisos.php', function () { header('Location: ' . INTRANET_BASE . '/permisos', true, 301); exit; });

// Qué hacer si alguien entra a una ruta que no existe (Error 404)
$router->set404(function() {
    header($_SERVER['SERVER_PROTOCOL'] . ' 404 Not Found');
    echo "404 - Ruta no definida en la nueva arquitectura del portal admin.";
});

//Portal Web
// Dashboard Principal
$router->get('/dashboard', 'PortalIntranet\Controllers\PortalWeb\DashboardController@index');

//Contenido
// Agenda
$router->get('/agenda', 'PortalIntranet\Controllers\PortalWeb\Contenido\AgendaController@index');
$router->post('/agenda/guardar', 'PortalIntranet\Controllers\PortalWeb\Contenido\AgendaController@guardar');
$router->post('/agenda/actualizar', 'PortalIntranet\Controllers\PortalWeb\Contenido\AgendaController@actualizar');
$router->post('/agenda/eliminar', 'PortalIntranet\Controllers\PortalWeb\Contenido\AgendaController@eliminar');

//bolsa laboral
$router->get('/bolsa_laboral', 'PortalIntranet\Controllers\PortalWeb\Contenido\BolsaLaboralController@index');

//comisiones
$router->get('/comisiones', 'PortalIntranet\Controllers\PortalWeb\Contenido\ComisionController@index');

//documentos institucionales
$router->get('/documentos', 'PortalIntranet\Controllers\PortalWeb\Contenido\DocumentoInstitucionalController@index');

//multimedia
$router->get('/multimedia', 'PortalIntranet\Controllers\PortalWeb\Contenido\MultimediaController@index');

//publicaciones
$router->get('/publicaciones', 'PortalIntranet\Controllers\PortalWeb\Contenido\PublicacionController@index');

//nueva publicación (crear/editar, ?id= activa modo edición)
$router->get('/gestion_contenido/nueva_publicacion.php', function () { header('Location: ' . INTRANET_BASE . '/publicaciones/nueva' . (isset($_GET['id']) ? '?id=' . urlencode($_GET['id']) : ''), true, 301); exit; });
$router->get('/publicaciones/nueva', 'PortalIntranet\Controllers\PortalWeb\Contenido\NuevaPublicacionController@index');

//Gestión operativa
//mesa de partes
$router->get('/mesa_partes', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\MesaPartesController@index');

//tikets
$router->get('/tickets', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TicketController@index');

//tipo tramites
$router->get('/tipo_tramites', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TipoTramiteController@index');

//tramites
$router->get('/tramites', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TramiteController@index');

//Configuración
//Ambiente
$router->get('/ambiente', 'PortalIntranet\Controllers\PortalWeb\Configuracion\AmbienteController@index');
$router->get('/ambiente/listar', 'PortalIntranet\Controllers\PortalWeb\Configuracion\AmbienteController@listar');
$router->post('/ambiente/guardar', 'PortalIntranet\Controllers\PortalWeb\Configuracion\AmbienteController@guardar');
$router->post('/ambiente/actualizar', 'PortalIntranet\Controllers\PortalWeb\Configuracion\AmbienteController@actualizar');
$router->post('/ambiente/estado', 'PortalIntranet\Controllers\PortalWeb\Configuracion\AmbienteController@cambiarEstado');
$router->post('/ambiente/eliminar', 'PortalIntranet\Controllers\PortalWeb\Configuracion\AmbienteController@eliminar');

//Asignar permisos
$router->get('/permisos', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PermisoController@index');
$router->get('/permisos/cargos', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PermisoController@cargos');
$router->get('/permisos/catalogo', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PermisoController@catalogo');
$router->get('/permisos/contexto', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PermisoController@contexto');
$router->get('/permisos/asignados', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PermisoController@asignados');
$router->post('/permisos/guardar', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PermisoController@guardar');
$router->get('/permisos/refrescar', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PermisoController@refrescar');

//etiquetas -- mismo patrón de redirect 301 que Sistema_Seguridad/Permisos.php arriba
$router->get('/gestion_contenido/etiquetas.php', function () { header('Location: ' . INTRANET_BASE . '/etiquetas', true, 301); exit; });
$router->get('/etiquetas', 'PortalIntranet\Controllers\PortalWeb\Configuracion\EtiquetaController@index');

//datos generales del colegio (identidad legal)
$router->get('/Sistema_Seguridad/datos_generales_colegio.php', function () { header('Location: ' . INTRANET_BASE . '/datos_generales_colegio', true, 301); exit; });
$router->get('/datos_generales_colegio', 'PortalIntranet\Controllers\PortalWeb\Configuracion\DatosGeneralesColegioController@index');

//banners y accesos rápidos: ahora son pestañas de "Página de inicio"; las direcciones antiguas redirigen
$router->get('/Sistema_Seguridad/Banners_AccesosRapidos.php', function () { header('Location: ' . INTRANET_BASE . '/pagina_inicio', true, 301); exit; });
$router->get('/accesos_rapidos', function () { header('Location: ' . INTRANET_BASE . '/pagina_inicio#accesos', true, 301); exit; });

//cargos (roles institucionales)
$router->get('/Sistema_Seguridad/Roles.php', function () { header('Location: ' . INTRANET_BASE . '/cargos', true, 301); exit; });
$router->get('/cargos', 'PortalIntranet\Controllers\PortalWeb\Configuracion\CargoController@index');

//usuarios
$router->get('/Sistema_Seguridad/Usuarios.php', function () { header('Location: ' . INTRANET_BASE . '/usuarios', true, 301); exit; });
$router->get('/usuarios', 'PortalIntranet\Controllers\PortalWeb\Configuracion\UsuarioController@index');

//identidad visual
$router->get('/Sistema_Seguridad/configuracion.php', function () { header('Location: ' . INTRANET_BASE . '/identidad_visual', true, 301); exit; });
$router->get('/identidad_visual', 'PortalIntranet\Controllers\PortalWeb\Configuracion\IdentidadVisualController@index');

//página de inicio del portal
$router->get('/estructura/pagina_inicio.php', function () { header('Location: ' . INTRANET_BASE . '/pagina_inicio', true, 301); exit; });
$router->get('/pagina_inicio', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PaginaInicioController@index');


//Colegiatura
//Administrar

//Aseguradora
$router->get('/aseguradora', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\AseguradoraController@index');

//centro laboral
$router->get('/centro_laboral', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\CentroLaboralController@index');

//estado civil
$router->get('/estado_civil', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\EstadoCivilController@index');

//grado académico
$router->get('/grados_academicos', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\GradoAcademicoController@index');

//redes sociales (catálogo) -- sin enlace en el sidebar, ver RedSocialController
$router->get('/redes_sociales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\RedSocialController@index');

//redes sociales del colegio (enlaces) -- sin enlace en el sidebar, el docente aún no indica el menú, ver CdlRedSocialController
$router->get('/cdl_redes_sociales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\CdlRedSocialController@index');

//vinculo familiar
$router->get('/vinculo_familiar', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\VinculoFamiliarController@index');

//situaciones laborales
$router->get('/situaciones_laborales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\SituacionLaboralController@index');

//ubigeo
$router->get('/ubigeo', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\UbigeoController@index');

//Información del colegiado
//Datos del colegiado
$router->get('/datos_generales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\ColegiadoController@index');

//Centro de estudios
$router->get('/centros_estudio', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\CentroEstudioController@index');

//Familiar
$router->get('/familiar', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\FamiliarController@index');

//Formaciones profesionales
$router->get('/formaciones_profesionales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\FormacionProfesionalController@index');

//Información laboral
$router->get('/informacion_laboral', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralController@index');

//Sanciones
$router->get('/sanciones', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Sanciones\SancionController@index');

//Miembros vitalicios
$router->get('/miembros_vitalicios', 'PortalIntranet\Controllers\Colegiatura\Colegiado\MiembrosVitalicios\MiembrosVitaliciosController@index');

//Exoneración de cuotas (Reglamento Art. 76 a 79)
$router->get('/exoneraciones_cuotas', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Exoneraciones\ExoneracionCuotaController@index');

//Renuncias a la Orden (Estatuto Art. 24.a y 88.d)
$router->get('/renuncias_orden', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Renuncias\RenunciaOrdenController@index');

//Reportes
$router->get('/reportes_colegiado', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Reportes\ReporteController@index');

//Colegiatura
//Administrar
//Categorias
$router->get('/categorias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\CategoriaController@index');

//configurarcion de constancias
$router->get('/config_constancias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\ConfigConstanciaController@index');

//Estados de habilitación
$router->get('/estados_habilitacion', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionController@index');

//Nacionalidades
$router->get('/nacionalidades', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\NacionalidadController@index');

//requisitos
$router->get('/requisitos', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\RequisitoController@index');

//establecer requisitos
$router->get('/establecer_requisitos', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Requisitos\EstablecerRequisitosController@index');

//ver requisitos
$router->get('/ver_requisitos', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Requisitos\VerRequisitosController@index');

//expediente
$router->get('/expediente', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\ExpedienteColegiado\ExpedienteController@index');

//Incorporar colegiado
$router->get('/incorporar_colegiados', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadosController@index');
$router->get('/trazabilidad_expedientes', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedientesController@index');
$router->get('/traslados_adscripcion', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Traslados\TrasladoAdscripcionController@index');

//Constancias
$router->get('/generar_constancias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Constancias\GenerarConstanciasController@index');

//reportes colegiatura
$router->get('/reportes_colegiatura', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Reportes\ReportesColegiaturaController@index');

//dashboard
$router->get('/colegiatura_dashboard', 'PortalIntranet\Controllers\Colegiatura\DashboardController@index');

//dashboard
$router->get('/eventos_dashboard', 'PortalIntranet\Controllers\Eventos\DashboardController@index');

//tipo evento
$router->get('/tipo_evento', 'PortalIntranet\Controllers\Eventos\Administrar\TipoEventoController@index');

//Gestionar evento
$router->get('/curso_evento', 'PortalIntranet\Controllers\Eventos\Eventos\CursoEventoController@index');

//inscripcion
$router->get('/inscripcion', 'PortalIntranet\Controllers\Eventos\Eventos\InscripcionController@index');

//Asistencias de cursos y eventos (marcar asistencia y emitir certificados)
$router->get('/asistencias_evento', 'PortalIntranet\Controllers\Eventos\Eventos\AsistenciasEventoController@index');
$router->get('/asistencias_evento/cursos', 'PortalIntranet\Controllers\Eventos\Eventos\AsistenciasEventoController@cursos');
$router->get('/asistencias_evento/listar', 'PortalIntranet\Controllers\Eventos\Eventos\AsistenciasEventoController@listar');
$router->get('/asistencias_evento/certificado', 'PortalIntranet\Controllers\Eventos\Eventos\AsistenciasEventoController@certificado');
$router->post('/asistencias_evento/marcar', 'PortalIntranet\Controllers\Eventos\Eventos\AsistenciasEventoController@marcar');
$router->post('/asistencias_evento/marcar_todos', 'PortalIntranet\Controllers\Eventos\Eventos\AsistenciasEventoController@marcarTodos');
$router->post('/asistencias_evento/emitir', 'PortalIntranet\Controllers\Eventos\Eventos\AsistenciasEventoController@emitir');
$router->post('/asistencias_evento/emitir_todos', 'PortalIntranet\Controllers\Eventos\Eventos\AsistenciasEventoController@emitirTodos');

//Asistencia asamblea
$router->get('/asistencias_asamblea', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@index');
$router->get('/asistencias_asamblea/asambleas', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@asambleas');
$router->get('/asistencias_asamblea/listar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@listar');
$router->post('/asistencias_asamblea/generar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@generar');
$router->post('/asistencias_asamblea/marcar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@marcar');
$router->post('/asistencias_asamblea/marcar_todos', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@marcarTodos');
$router->post('/asistencias_asamblea/reiniciar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@reiniciar');
$router->post('/asistencias_asamblea/guardar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@guardar');
$router->post('/asistencias_asamblea/verificar_pago', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@verificarPago');
$router->post('/asistencias_asamblea/cerrar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@cerrar');
$router->post('/asistencias_asamblea/eliminar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasAsambleaController@eliminar');

//Convocatoria asamblea
$router->get('/convocatoria_asamblea', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@index');
$router->get('/convocatoria_asamblea/listar', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@listar');
$router->post('/convocatoria_asamblea/crear', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@crear');
$router->post('/convocatoria_asamblea/editar', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@editar');
$router->post('/convocatoria_asamblea/estado', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@estado');
$router->post('/convocatoria_asamblea/estado_multiple', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@estadoMultiple');
$router->post('/convocatoria_asamblea/eliminar', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@eliminar');
$router->post('/convocatoria_asamblea/eliminar_multiple', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaAsambleaController@eliminarMultiple');

//Ceremonias oficiales (Reglamento Art. 22, 23 y 65): mismas pantallas, módulos propios
$router->get('/asistencias_ceremonia', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@index');
$router->get('/asistencias_ceremonia/asambleas', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@asambleas');
$router->get('/asistencias_ceremonia/listar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@listar');
$router->post('/asistencias_ceremonia/generar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@generar');
$router->post('/asistencias_ceremonia/marcar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@marcar');
$router->post('/asistencias_ceremonia/marcar_todos', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@marcarTodos');
$router->post('/asistencias_ceremonia/reiniciar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@reiniciar');
$router->post('/asistencias_ceremonia/guardar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@guardar');
$router->post('/asistencias_ceremonia/verificar_pago', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@verificarPago');
$router->post('/asistencias_ceremonia/cerrar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@cerrar');
$router->post('/asistencias_ceremonia/eliminar', 'PortalIntranet\Controllers\Eventos\Asamblea\AsistenciasCeremoniaController@eliminar');

$router->get('/convocatoria_ceremonia', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaCeremoniaController@index');
$router->get('/convocatoria_ceremonia/listar', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaCeremoniaController@listar');
$router->post('/convocatoria_ceremonia/crear', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaCeremoniaController@crear');
$router->post('/convocatoria_ceremonia/editar', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaCeremoniaController@editar');
$router->post('/convocatoria_ceremonia/estado', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaCeremoniaController@estado');
$router->post('/convocatoria_ceremonia/estado_multiple', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaCeremoniaController@estadoMultiple');
$router->post('/convocatoria_ceremonia/eliminar', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaCeremoniaController@eliminar');
$router->post('/convocatoria_ceremonia/eliminar_multiple', 'PortalIntranet\Controllers\Eventos\Asamblea\ConvocatoriaCeremoniaController@eliminarMultiple');

//Pagos
//Administrar
$router->get('/pagos/formas_pago.php', function () { header('Location: ' . INTRANET_BASE . '/formas_pago', true, 301); exit; });
$router->get('/formas_pago', 'PortalIntranet\Controllers\Pagos\Administrar\FormaPagoController@index');

$router->get('/pagos/conceptos_cobro.php', function () { header('Location: ' . INTRANET_BASE . '/conceptos_cobro', true, 301); exit; });
$router->get('/conceptos_cobro', 'PortalIntranet\Controllers\Pagos\Administrar\ConceptoCobroController@index');

//Cuotas extraordinarias aprobadas por la Asamblea (Art. 99.d y 100.b): Pagos > Colegiado
$router->get('/cuotas_extraordinarias', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaExtraordinariaController@index');
$router->get('/cuotas_extraordinarias/listar', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaExtraordinariaController@listar');
$router->post('/cuotas_extraordinarias/crear', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaExtraordinariaController@crear');
$router->get('/cuotas_extraordinarias/detalle', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaExtraordinariaController@detalle');
$router->post('/cuotas_extraordinarias/editar', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaExtraordinariaController@editar');
$router->post('/cuotas_extraordinarias/eliminar', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaExtraordinariaController@eliminar');
$router->post('/cuotas_extraordinarias/estado', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaExtraordinariaController@estado');

//Informe economico (ingresos, reparto entre Consejos, Art. 104): Pagos > Colegiado
$router->get('/informe_economico', 'PortalIntranet\Controllers\Pagos\Colegiado\InformeEconomicoController@index');
$router->get('/informe_economico/datos', 'PortalIntranet\Controllers\Pagos\Colegiado\InformeEconomicoController@datos');
$router->get('/informe_economico/exportar', 'PortalIntranet\Controllers\Pagos\Colegiado\InformeEconomicoController@exportar');

//Parametros economicos (UIT, inflacion, ratificacion de la cuota): Pagos > Administrar
$router->get('/parametros_economicos', 'PortalIntranet\Controllers\Pagos\Administrar\ParametroEconomicoController@index');
$router->get('/parametros_economicos/listar', 'PortalIntranet\Controllers\Pagos\Administrar\ParametroEconomicoController@listar');
$router->post('/parametros_economicos/crear', 'PortalIntranet\Controllers\Pagos\Administrar\ParametroEconomicoController@crear');
$router->post('/parametros_economicos/editar', 'PortalIntranet\Controllers\Pagos\Administrar\ParametroEconomicoController@editar');

$router->get('/pagos/personas.php', function () { header('Location: ' . INTRANET_BASE . '/personas', true, 301); exit; });
$router->get('/personas', 'PortalIntranet\Controllers\Pagos\Administrar\PersonaController@index');

$router->get('/pagos/tipos_comprobante.php', function () { header('Location: ' . INTRANET_BASE . '/tipos_comprobante', true, 301); exit; });
$router->get('/tipos_comprobante', 'PortalIntranet\Controllers\Pagos\Administrar\TipoComprobanteController@index');

$router->get('/pagos/tipos_documento_identidad.php', function () { header('Location: ' . INTRANET_BASE . '/tipos_documento_identidad', true, 301); exit; });
$router->get('/tipos_documento_identidad', 'PortalIntranet\Controllers\Pagos\Administrar\TipoDocumentoController@index');
$router->get('/tipos_documento_identidad/reglas', 'PortalIntranet\Controllers\Pagos\Administrar\TipoDocumentoController@reglas');

$router->get('/pagos/regiones.php', function () { header('Location: ' . INTRANET_BASE . '/regiones', true, 301); exit; });
$router->get('/regiones', 'PortalIntranet\Controllers\Pagos\Administrar\RegionController@index');

//trabajador -- sin enlace en el sidebar, accesible por URL directa
$router->get('/pagos/trabajadores.php', function () { header('Location: ' . INTRANET_BASE . '/trabajadores', true, 301); exit; });
$router->get('/trabajadores', 'PortalIntranet\Controllers\Pagos\TrabajadorController@index');

//dashboard
$router->get('/pagos/dashboard.php', function () { header('Location: ' . INTRANET_BASE . '/pagos_dashboard', true, 301); exit; });
$router->get('/pagos_dashboard', 'PortalIntranet\Controllers\Pagos\DashboardController@index');

//colegiado
$router->get('/pagos/colegiados.php', function () { header('Location: ' . INTRANET_BASE . '/colegiado_pago', true, 301); exit; });
$router->get('/colegiado_pago', 'PortalIntranet\Controllers\Pagos\Colegiado\ColegiadoPagoController@index');


//colegiado -- transacciones (registrar deuda/pago, comprobantes, anulaciones, cuotas por año)
$router->get('/cuotas_anio', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaAnualController@index');
$router->get('/registrar_deuda', 'PortalIntranet\Controllers\Pagos\Colegiado\RegistrarDeudaController@index');
$router->get('/registrar_pago', 'PortalIntranet\Controllers\Pagos\Colegiado\RegistrarPagoController@index');
$router->get('/comprobantes_pago', 'PortalIntranet\Controllers\Pagos\Colegiado\ComprobantePagoController@index');
$router->get('/anulaciones_pagos', 'PortalIntranet\Controllers\Pagos\Colegiado\AnulacionController@index');

//colegiado -- mora, habilitación y caja
$router->get('/moras_multas', 'PortalIntranet\Controllers\Pagos\Colegiado\PagosAvanzadoController@morasMultas');
$router->get('/recalcular_habilitacion', 'PortalIntranet\Controllers\Pagos\Colegiado\PagosAvanzadoController@recalcularHabilitacion');
$router->get('/cierre_caja', 'PortalIntranet\Controllers\Pagos\Colegiado\PagosAvanzadoController@cierreCaja');
$router->get('/recalcular_habilitacion/exportar', 'PortalIntranet\Controllers\Pagos\Colegiado\PagosAvanzadoController@exportarHabilitacion');

//eventos
$router->get('/pagos/gestionar_pagos_eventos.php', function () { header('Location: ' . INTRANET_BASE . '/gestionar_pagos_eventos', true, 301); exit; });
$router->get('/gestionar_pagos_eventos', 'PortalIntranet\Controllers\Pagos\Eventos\GestionarPagosEventosController@index');


//cliente -- sin enlace en el sidebar, cascarón pendiente de implementación
$router->get('/pagos/clientes.php', function () { header('Location: ' . INTRANET_BASE . '/clientes', true, 301); exit; });
$router->get('/clientes', 'PortalIntranet\Controllers\Pagos\ClienteController@index');

// Cuenta de quien tiene la sesión abierta (menú del usuario): cambiar de rol sin cerrar sesión
$router->post('/cuenta/cambiar_rol', 'PortalIntranet\Controllers\CuentaController@cambiarRol');

// Reportes gráficos de Pagos (8 reportes: gráfico + tabla; ?r=1..8)
$router->get('/reportes_graficos', 'PortalIntranet\Controllers\Pagos\ReporteGraficoController@index');
$router->post('/reportes_graficos/exportar', 'PortalIntranet\Controllers\Pagos\ReporteGraficoController@exportar');
