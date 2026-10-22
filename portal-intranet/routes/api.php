<?php
/**
 * PROPOSITO: Rutas de las APIs JSON que antes vivían sueltas en
 * api/gestion_colegiado/*.php, fuera del árbol MVC. Se migran de a poco
 * (ver plan de migración) -- cada una que se mueve aquí se borra de
 * api/gestion_colegiado/ y actualiza su .js para apuntar a esta ruta
 * nueva, así nunca coexisten las dos versiones.
 *
 * Mismo $router que routes/web.php (public/index.php incluye ambos
 * archivos sobre el mismo objeto), así que el 405/404 y el basePath ya
 * configurado se comparten sin duplicar nada.
 */

$router->get('/api/colegiatura/administrar/categorias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\CategoriaController@api');
$router->post('/api/colegiatura/administrar/categorias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\CategoriaController@api');

$router->get('/api/colegiatura/colegiado/administrar/centro_laboral', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\CentroLaboralController@api');
$router->post('/api/colegiatura/colegiado/administrar/centro_laboral', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\CentroLaboralController@api');

$router->get('/api/colegiatura/administrar/config_constancias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\ConfigConstanciaController@api');
$router->post('/api/colegiatura/administrar/config_constancias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\ConfigConstanciaController@api');

$router->get('/api/colegiatura/administrar/estados_habilitacion', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionController@api');
$router->post('/api/colegiatura/administrar/estados_habilitacion', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionController@api');

$router->get('/api/colegiatura/colegiado/administrar/grados_academicos', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\GradoAcademicoController@api');
$router->post('/api/colegiatura/colegiado/administrar/grados_academicos', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\GradoAcademicoController@api');

$router->get('/api/colegiatura/administrar/nacionalidades', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\NacionalidadController@api');
$router->post('/api/colegiatura/administrar/nacionalidades', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\NacionalidadController@api');

$router->get('/api/colegiatura/administrar/requisitos', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\RequisitoController@api');
$router->post('/api/colegiatura/administrar/requisitos', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar\RequisitoController@api');

$router->get('/api/colegiatura/colegiado/administrar/situaciones_laborales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\SituacionLaboralController@api');
$router->post('/api/colegiatura/colegiado/administrar/situaciones_laborales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\SituacionLaboralController@api');

$router->get('/api/colegiatura/colegiado/administrar/vinculo_familiar', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\VinculoFamiliarController@api');
$router->post('/api/colegiatura/colegiado/administrar/vinculo_familiar', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\VinculoFamiliarController@api');

$router->get('/api/colegiatura/colegiado/administrar/aseguradora', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\AseguradoraController@api');
$router->post('/api/colegiatura/colegiado/administrar/aseguradora', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\AseguradoraController@api');

$router->get('/api/colegiatura/colegiado/administrar/estado_civil', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\EstadoCivilController@api');
$router->post('/api/colegiatura/colegiado/administrar/estado_civil', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\EstadoCivilController@api');

/**
 * Fase 4 (backlog): primera API migrada que aún no tenía capas -- se le
 * extrajo Repository/Service (PortalIntranet\...\Colegiatura\Colegiatura\Requisitos\RequisitoColegiado*)
 * antes de mover el Controller. Ver app/Colegiatura/Repositories/
 * RequisitoColegiadoRepository.php.
 */
$router->get('/api/colegiatura/colegiatura/requisitos/establecer_requisitos', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Requisitos\EstablecerRequisitosController@api');
$router->post('/api/colegiatura/colegiatura/requisitos/establecer_requisitos', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Requisitos\EstablecerRequisitosController@api');

/**
 * Descarga de PDF (no responde JSON) -- migrado desde
 * api/gestion_colegiado/descargar_constancia.php.
 */
$router->get('/api/colegiatura/colegiatura/constancias/generar_constancias/descargar', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Constancias\GenerarConstanciasController@descargar');

/**
 * Primera migración "completa" (página + API) de una carpeta legacy
 * suelta dentro de portal-intranet/ (gestion_colegiado/, no api/gestion_colegiado/).
 * Ver portal-intranet/src/Controllers/Colegiatura/Colegiado/Administrar/RedSocialController.php.
 */
$router->get('/api/colegiatura/colegiado/administrar/redes_sociales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\RedSocialController@api');
$router->post('/api/colegiatura/colegiado/administrar/redes_sociales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\RedSocialController@api');

/**
 * Enlaces del colegio hacia cada red social (portal-intranet/gestion_colegiado/
 * cdl_redes_sociales.php + api/cdl_redes_sociales.php). Sin enlace en el
 * sidebar todavía -- ver CdlRedSocialController.
 */
$router->get('/api/colegiatura/colegiado/administrar/cdl_redes_sociales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\CdlRedSocialController@api');
$router->post('/api/colegiatura/colegiado/administrar/cdl_redes_sociales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\CdlRedSocialController@api');

/**
 * Migrado desde portal-intranet/gestion_contenido/etiquetas.php +
 * api/etiquetas.php. Contrato JSON preservado 1:1 (ver EtiquetaController).
 */
$router->get('/api/portalweb/configuracion/etiquetas', 'PortalIntranet\Controllers\PortalWeb\Configuracion\EtiquetaController@api');
$router->post('/api/portalweb/configuracion/etiquetas', 'PortalIntranet\Controllers\PortalWeb\Configuracion\EtiquetaController@api');

/**
 * Migrado desde portal-intranet/Sistema_Seguridad/datos_generales_colegio.php
 * + api/datos_generales_colegio.php.
 */
$router->get('/api/portalweb/configuracion/datos_generales_colegio', 'PortalIntranet\Controllers\PortalWeb\Configuracion\DatosGeneralesColegioController@api');
$router->post('/api/portalweb/configuracion/datos_generales_colegio', 'PortalIntranet\Controllers\PortalWeb\Configuracion\DatosGeneralesColegioController@api');

/**
 * Migrado desde portal-intranet/Sistema_Seguridad/Banners_AccesosRapidos.php
 * + api/banners_accesos.php. Incluye subida de archivo (subir_imagen,
 * multipart/form-data) -- no confundir con el resto de rutas JSON puras.
 */
$router->get('/api/portalweb/configuracion/banners_accesos_rapidos', 'PortalIntranet\Controllers\PortalWeb\Configuracion\BannerAccesoRapidoController@api');
$router->post('/api/portalweb/configuracion/banners_accesos_rapidos', 'PortalIntranet\Controllers\PortalWeb\Configuracion\BannerAccesoRapidoController@api');

/**
 * Migrado desde portal-intranet/Sistema_Seguridad/Roles.php + api/cargos.php.
 * Su vista todavía llama a api/usuarios.php (aún no migrado) para el
 * listado de personal -- ver el comentario en views/portalWeb/
 * configuracion/cargos.php.
 */
$router->get('/api/portalweb/configuracion/cargos', 'PortalIntranet\Controllers\PortalWeb\Configuracion\CargoController@api');
$router->post('/api/portalweb/configuracion/cargos', 'PortalIntranet\Controllers\PortalWeb\Configuracion\CargoController@api');

/**
 * Migrado desde portal-intranet/Sistema_Seguridad/Usuarios.php +
 * api/usuarios.php. Incluye 'exportar' (CSV, no JSON -- ver
 * UsuarioController::exportarCsv()).
 */
$router->get('/api/portalweb/configuracion/usuarios', 'PortalIntranet\Controllers\PortalWeb\Configuracion\UsuarioController@api');
$router->post('/api/portalweb/configuracion/usuarios', 'PortalIntranet\Controllers\PortalWeb\Configuracion\UsuarioController@api');

/**
 * Migrado desde portal-intranet/Sistema_Seguridad/configuracion.php +
 * api/configuracion.php. 'guardar' es multipart/form-data (logos +
 * iconos de redes + imágenes de simbología, todo en una transacción).
 */
$router->get('/api/portalweb/configuracion/identidad_visual', 'PortalIntranet\Controllers\PortalWeb\Configuracion\IdentidadVisualController@api');
$router->post('/api/portalweb/configuracion/identidad_visual', 'PortalIntranet\Controllers\PortalWeb\Configuracion\IdentidadVisualController@api');

/**
 * Página de inicio: pestañas Reconocimientos y Convenios (estado, selección y
 * visibilidad de cada sección). Los banners y accesos rápidos usan
 * /api/portalweb/configuracion/banners_accesos_rapidos.
 */
$router->get('/api/portalweb/configuracion/pagina_inicio', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PaginaInicioController@api');
$router->post('/api/portalweb/configuracion/pagina_inicio', 'PortalIntranet\Controllers\PortalWeb\Configuracion\PaginaInicioController@api');

/**
 * Migrado desde api/publicaciones.php. Compartido por Publicaciones
 * (listar/duplicar/cambiar_estado/eliminar) y Nueva publicación
 * (obtener/crear/editar) -- antes ambas páginas llamaban al mismo
 * archivo suelto.
 */
$router->get('/api/portalweb/contenido/publicaciones', 'PortalIntranet\Controllers\PortalWeb\Contenido\PublicacionController@api');
$router->post('/api/portalweb/contenido/publicaciones', 'PortalIntranet\Controllers\PortalWeb\Contenido\PublicacionController@api');

/**
 * Migrado desde api/multimedia.php. Compartido por Multimedia
 * (listar/eliminar) y Nueva publicación (subir/vincular/desvincular).
 * 'subir' es multipart/form-data.
 */
$router->get('/api/portalweb/contenido/multimedia', 'PortalIntranet\Controllers\PortalWeb\Contenido\MultimediaController@api');
$router->post('/api/portalweb/contenido/multimedia', 'PortalIntranet\Controllers\PortalWeb\Contenido\MultimediaController@api');

/**
 * Migrado desde api/tickets.php.
 */
$router->get('/api/portalweb/gestionoperativa/tickets', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TicketController@api');
$router->post('/api/portalweb/gestionoperativa/tickets', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TicketController@api');

/**
 * Migrado desde api/comisiones.php. 'crear'/'editar' pueden llegar como
 * multipart/form-data (com_icono_file), por eso no se fuerza JSON.
 */
$router->get('/api/portalweb/contenido/comisiones', 'PortalIntranet\Controllers\PortalWeb\Contenido\ComisionController@api');
$router->post('/api/portalweb/contenido/comisiones', 'PortalIntranet\Controllers\PortalWeb\Contenido\ComisionController@api');

/**
 * Migrado desde api/mesa_partes.php.
 */
$router->get('/api/portalweb/gestionoperativa/mesa_partes', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\MesaPartesController@api');
$router->post('/api/portalweb/gestionoperativa/mesa_partes', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\MesaPartesController@api');
// Descarga de TODOS los archivos de una solicitud en un solo ZIP.
$router->get('/api/portalweb/gestionoperativa/mesa_partes_zip', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\MesaPartesController@descargarZip');

/**
 * Migrado desde api/documentos.php. 'crear' llega como multipart/form-data
 * (archivo pdf), por eso no se fuerza JSON.
 */
$router->get('/api/portalweb/contenido/documentos', 'PortalIntranet\Controllers\PortalWeb\Contenido\DocumentoInstitucionalController@api');
$router->post('/api/portalweb/contenido/documentos', 'PortalIntranet\Controllers\PortalWeb\Contenido\DocumentoInstitucionalController@api');

/**
 * Migrado desde api/tipo_tramites.php.
 */
$router->get('/api/portalweb/gestionoperativa/tipo_tramites', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TipoTramiteController@api');
$router->post('/api/portalweb/gestionoperativa/tipo_tramites', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TipoTramiteController@api');

/**
 * Migrado desde api/ubigeo.php.
 */
$router->get('/api/colegiatura/colegiado/administrar/ubigeo', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\UbigeoController@api');
$router->post('/api/colegiatura/colegiado/administrar/ubigeo', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar\UbigeoController@api');

/**
 * Migrado desde api/tipo_evento.php.
 */
$router->get('/api/eventos/administrar/tipo_evento', 'PortalIntranet\Controllers\Eventos\Administrar\TipoEventoController@api');
$router->post('/api/eventos/administrar/tipo_evento', 'PortalIntranet\Controllers\Eventos\Administrar\TipoEventoController@api');

/**
 * Migrado desde api/curso_evento.php.
 */
$router->get('/api/eventos/eventos/curso_evento', 'PortalIntranet\Controllers\Eventos\Eventos\CursoEventoController@api');
$router->post('/api/eventos/eventos/curso_evento', 'PortalIntranet\Controllers\Eventos\Eventos\CursoEventoController@api');

/**
 * Migrado desde api/inscripcion.php.
 */
$router->get('/api/eventos/eventos/inscripcion', 'PortalIntranet\Controllers\Eventos\Eventos\InscripcionController@api');
$router->post('/api/eventos/eventos/inscripcion', 'PortalIntranet\Controllers\Eventos\Eventos\InscripcionController@api');

/**
 * Migrado desde api/tramites.php.
 */
$router->get('/api/portalweb/gestionoperativa/tramites', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TramiteController@api');
$router->get('/api/portalweb/gestionoperativa/tramites_adjuntos', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TramiteController@descargarAdjuntos');
$router->post('/api/portalweb/gestionoperativa/tramites', 'PortalIntranet\Controllers\PortalWeb\GestionOperativa\TramiteController@api');

/**
 * Migrado desde api/bolsa_laboral_api.php.
 */
$router->get('/api/portalweb/contenido/bolsa_laboral', 'PortalIntranet\Controllers\PortalWeb\Contenido\BolsaLaboralController@api');
$router->post('/api/portalweb/contenido/bolsa_laboral', 'PortalIntranet\Controllers\PortalWeb\Contenido\BolsaLaboralController@api');

/**
 * Migrado desde api/gestion_colegiado/ver_requisitos.php. Solo lectura,
 * sin POST -- ver comentario en el Controller.
 */
$router->get('/api/colegiatura/colegiatura/requisitos/ver_requisitos', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Requisitos\VerRequisitosController@api');

/**
 * Migrado desde api/gestion_colegiado/trazabilidad_expedientes.php.
 */
$router->get('/api/colegiatura/colegiatura/incorporar/trazabilidad_expedientes', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedientesController@api');
$router->post('/api/colegiatura/colegiatura/incorporar/trazabilidad_expedientes', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedientesController@api');

/** Traslados de adscripción entre Consejos Departamentales (Estatuto Art. 49 a 52). */
$router->get('/api/colegiatura/colegiatura/traslados/traslados_adscripcion', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Traslados\TrasladoAdscripcionController@api');
$router->post('/api/colegiatura/colegiatura/traslados/traslados_adscripcion', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Traslados\TrasladoAdscripcionController@api');

/**
 * Migrado desde api/gestion_colegiado/generar_constancias.php.
 */
$router->get('/api/colegiatura/colegiatura/constancias/generar_constancias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Constancias\GenerarConstanciasController@api');
$router->post('/api/colegiatura/colegiatura/constancias/generar_constancias', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Constancias\GenerarConstanciasController@api');

/**
 * Migrado desde api/gestion_colegiado/expediente.php. Solo lectura.
 */
$router->get('/api/colegiatura/colegiatura/expedientecolegiado/expediente', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\ExpedienteColegiado\ExpedienteController@api');

/**
 * Migrado desde api/gestion_colegiado/datos_generales.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/datos_generales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\ColegiadoController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/datos_generales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\ColegiadoController@api');

/**
 * Migrado desde api/gestion_colegiado/centros_estudio.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/centros_estudio', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\CentroEstudioController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/centros_estudio', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\CentroEstudioController@api');

/**
 * Migrado desde api/gestion_colegiado/familiares.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/familiares', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\FamiliarController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/familiares', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\FamiliarController@api');

/**
 * Migrado desde api/gestion_colegiado/formaciones_profesionales.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/formaciones_profesionales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\FormacionProfesionalController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/formaciones_profesionales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\FormacionProfesionalController@api');

/**
 * Migrado desde api/gestion_colegiado/sanciones.php.
 */
$router->get('/api/colegiatura/colegiado/sanciones/sanciones', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Sanciones\SancionController@api');
$router->post('/api/colegiatura/colegiado/sanciones/sanciones', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Sanciones\SancionController@api');

/**
 * Migrado desde api/gestion_colegiado/incorporar_colegiados.php.
 */
$router->get('/api/colegiatura/colegiatura/incorporar/documento_postulante', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadosController@archivo');
$router->get('/api/colegiatura/colegiatura/incorporar/incorporar_colegiados', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadosController@api');
$router->post('/api/colegiatura/colegiatura/incorporar/incorporar_colegiados', 'PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadosController@api');

/**
 * Migrado desde api/gestion_colegiado/miembros_vitalicios.php.
 */
$router->get('/api/colegiatura/colegiado/miembrosvitalicios/miembros_vitalicios', 'PortalIntranet\Controllers\Colegiatura\Colegiado\MiembrosVitalicios\MiembrosVitaliciosController@api');
$router->post('/api/colegiatura/colegiado/miembrosvitalicios/miembros_vitalicios', 'PortalIntranet\Controllers\Colegiatura\Colegiado\MiembrosVitalicios\MiembrosVitaliciosController@api');

/** Exoneración del pago de cuotas ordinarias (Reglamento Art. 76 a 79). */
$router->get('/api/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Exoneraciones\ExoneracionCuotaController@api');
$router->post('/api/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Exoneraciones\ExoneracionCuotaController@api');

/** Renuncia a la Orden Profesional (Estatuto Art. 24.a y 88.d). */
$router->get('/api/colegiatura/colegiado/renuncias/renuncias_orden', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Renuncias\RenunciaOrdenController@api');
$router->post('/api/colegiatura/colegiado/renuncias/renuncias_orden', 'PortalIntranet\Controllers\Colegiatura\Colegiado\Renuncias\RenunciaOrdenController@api');

/**
 * Migrado desde api/gestion_colegiado/informaciones_laborales.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/informaciones_laborales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/informaciones_laborales', 'PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralController@api');

/**
 * Migrado desde api/tipo_contenido.php. Catálogo de tipos de
 * publicación -- sin página propia en el sidebar, consumido por
 * Publicaciones y Nueva publicación.
 */
$router->get('/api/portalweb/contenido/tipo_contenido', 'PortalIntranet\Controllers\PortalWeb\Contenido\TipoContenidoController@api');
$router->post('/api/portalweb/contenido/tipo_contenido', 'PortalIntranet\Controllers\PortalWeb\Contenido\TipoContenidoController@api');

/**
 * Migrado desde api/forma_pago.php, api/concepto_cobro.php, api/persona.php,
 * api/tipo_comprobante.php, api/tipo_documento_identidad.php --
 * Controller/Service/Repository ya existían (piloto de la arquitectura
 * por capas de Pagos), solo se movió el switch a un Controller MVC real.
 */
$router->get('/api/pagos/administrar/formas_pago', 'PortalIntranet\Controllers\Pagos\Administrar\FormaPagoController@api');
$router->post('/api/pagos/administrar/formas_pago', 'PortalIntranet\Controllers\Pagos\Administrar\FormaPagoController@api');

$router->get('/api/pagos/administrar/conceptos_cobro', 'PortalIntranet\Controllers\Pagos\Administrar\ConceptoCobroController@api');
$router->post('/api/pagos/administrar/conceptos_cobro', 'PortalIntranet\Controllers\Pagos\Administrar\ConceptoCobroController@api');

$router->get('/api/pagos/administrar/personas', 'PortalIntranet\Controllers\Pagos\Administrar\PersonaController@api');
$router->post('/api/pagos/administrar/personas', 'PortalIntranet\Controllers\Pagos\Administrar\PersonaController@api');

$router->get('/api/pagos/administrar/tipos_comprobante', 'PortalIntranet\Controllers\Pagos\Administrar\TipoComprobanteController@api');
$router->post('/api/pagos/administrar/tipos_comprobante', 'PortalIntranet\Controllers\Pagos\Administrar\TipoComprobanteController@api');

$router->get('/api/pagos/administrar/tipos_documento_identidad', 'PortalIntranet\Controllers\Pagos\Administrar\TipoDocumentoController@api');
$router->post('/api/pagos/administrar/tipos_documento_identidad', 'PortalIntranet\Controllers\Pagos\Administrar\TipoDocumentoController@api');

/**
 * Migrado desde api/regiones.php -- primera de las 2 APIs de Pagos que
 * no tenían capas todavía (SQL directo en el switch), se le construyó
 * Repository/Service nuevos siguiendo el mismo patrón del resto.
 */
$router->get('/api/pagos/administrar/regiones', 'PortalIntranet\Controllers\Pagos\Administrar\RegionController@api');
$router->post('/api/pagos/administrar/regiones', 'PortalIntranet\Controllers\Pagos\Administrar\RegionController@api');

/**
 * Migrado desde api/trabajador.php -- sin página en el sidebar, pero
 * PortalIntranet\Repositories\Pagos\CatalogoRepository::trabajadoresActivos() ya
 * depende de esta misma tabla TRABAJADOR.
 */
$router->get('/api/pagos/trabajadores', 'PortalIntranet\Controllers\Pagos\TrabajadorController@api');
$router->post('/api/pagos/trabajadores', 'PortalIntranet\Controllers\Pagos\TrabajadorController@api');

/**
 * Migrado desde api/colegiado_pago.php. Maestro/detalle colegiados ->
 * deudas/pagos, transacción en PortalIntranet\Services\Pagos\RegistrarPagoService.
 */
$router->get('/api/pagos/colegiado/colegiados', 'PortalIntranet\Controllers\Pagos\Colegiado\ColegiadoPagoController@api');
$router->post('/api/pagos/colegiado/colegiados', 'PortalIntranet\Controllers\Pagos\Colegiado\ColegiadoPagoController@api');

$router->get('/api/pagos/colegiado/anulaciones', 'PortalIntranet\Controllers\Pagos\Colegiado\AnulacionController@api');

$router->get('/api/pagos/colegiado/cuotas_anio', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaAnualController@api');
$router->post('/api/pagos/colegiado/cuotas_anio', 'PortalIntranet\Controllers\Pagos\Colegiado\CuotaAnualController@api');

$router->get('/api/pagos/colegiado/avanzado', 'PortalIntranet\Controllers\Pagos\Colegiado\PagosAvanzadoController@api');
$router->post('/api/pagos/colegiado/avanzado', 'PortalIntranet\Controllers\Pagos\Colegiado\PagosAvanzadoController@api');

/**
 * Migrado desde api/gestionar_pagos_eventos.php. Maestro/detalle
 * eventos -> inscripciones/pagos, comparte RegistrarPagoService con
 * colegiado_pago.
 */
$router->get('/api/pagos/eventos/gestionar_pagos_eventos', 'PortalIntranet\Controllers\Pagos\Eventos\GestionarPagosEventosController@api');
$router->post('/api/pagos/eventos/gestionar_pagos_eventos', 'PortalIntranet\Controllers\Pagos\Eventos\GestionarPagosEventosController@api');

// Reportes gráficos de Pagos (catalogos / datos)
$router->get('/api/pagos/reportes_graficos', 'PortalIntranet\Controllers\Pagos\ReporteGraficoController@api');
