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

$router->get('/api/colegiatura/administrar/categorias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\CategoriaController@api');
$router->post('/api/colegiatura/administrar/categorias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\CategoriaController@api');

$router->get('/api/colegiatura/colegiado/administrar/centro_laboral', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\CentroLaboralController@api');
$router->post('/api/colegiatura/colegiado/administrar/centro_laboral', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\CentroLaboralController@api');

$router->get('/api/colegiatura/administrar/config_constancias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\ConfigConstanciaController@api');
$router->post('/api/colegiatura/administrar/config_constancias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\ConfigConstanciaController@api');

$router->get('/api/colegiatura/administrar/estados_habilitacion', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionController@api');
$router->post('/api/colegiatura/administrar/estados_habilitacion', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionController@api');

$router->get('/api/colegiatura/colegiado/administrar/grados_academicos', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\GradoAcademicoController@api');
$router->post('/api/colegiatura/colegiado/administrar/grados_academicos', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\GradoAcademicoController@api');

$router->get('/api/colegiatura/administrar/nacionalidades', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\NacionalidadController@api');
$router->post('/api/colegiatura/administrar/nacionalidades', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\NacionalidadController@api');

$router->get('/api/colegiatura/administrar/requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\RequisitoController@api');
$router->post('/api/colegiatura/administrar/requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar\RequisitoController@api');

$router->get('/api/colegiatura/colegiado/administrar/situaciones_laborales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\SituacionLaboralController@api');
$router->post('/api/colegiatura/colegiado/administrar/situaciones_laborales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\SituacionLaboralController@api');

$router->get('/api/colegiatura/colegiado/administrar/vinculo_familiar', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\VinculoFamiliarController@api');
$router->post('/api/colegiatura/colegiado/administrar/vinculo_familiar', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\VinculoFamiliarController@api');

$router->get('/api/colegiatura/colegiado/administrar/aseguradora', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\AseguradoraController@api');
$router->post('/api/colegiatura/colegiado/administrar/aseguradora', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\AseguradoraController@api');

$router->get('/api/colegiatura/colegiado/administrar/estado_civil', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\EstadoCivilController@api');
$router->post('/api/colegiatura/colegiado/administrar/estado_civil', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\EstadoCivilController@api');

/**
 * Fase 4 (backlog): primera API migrada que aún no tenía capas -- se le
 * extrajo Repository/Service (PortalAdmin\...\Colegiatura\Colegiatura\Requisitos\RequisitoColegiado*)
 * antes de mover el Controller. Ver app/Colegiatura/Repositories/
 * RequisitoColegiadoRepository.php.
 */
$router->get('/api/colegiatura/colegiatura/requisitos/establecer_requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Requisitos\EstablecerRequisitosController@api');
$router->post('/api/colegiatura/colegiatura/requisitos/establecer_requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Requisitos\EstablecerRequisitosController@api');

/**
 * Descarga de PDF (no responde JSON) -- migrado desde
 * api/gestion_colegiado/descargar_constancia.php.
 */
$router->get('/api/colegiatura/colegiatura/constancias/generar_constancias/descargar', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Constancias\GenerarConstanciasController@descargar');

/**
 * Primera migración "completa" (página + API) de una carpeta legacy
 * suelta dentro de portal-admin/ (gestion_colegiado/, no api/gestion_colegiado/).
 * Ver portal-admin/src/Controllers/Colegiatura/Colegiado/Administrar/RedSocialController.php.
 */
$router->get('/api/colegiatura/colegiado/administrar/redes_sociales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\RedSocialController@api');
$router->post('/api/colegiatura/colegiado/administrar/redes_sociales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\RedSocialController@api');

/**
 * Enlaces del colegio hacia cada red social (portal-admin/gestion_colegiado/
 * cdl_redes_sociales.php + api/cdl_redes_sociales.php). Sin enlace en el
 * sidebar todavía -- ver CdlRedSocialController.
 */
$router->get('/api/colegiatura/colegiado/administrar/cdl_redes_sociales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\CdlRedSocialController@api');
$router->post('/api/colegiatura/colegiado/administrar/cdl_redes_sociales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\CdlRedSocialController@api');

/**
 * Migrado desde portal-admin/gestion_contenido/etiquetas.php +
 * api/etiquetas.php. Contrato JSON preservado 1:1 (ver EtiquetaController).
 */
$router->get('/api/portalweb/configuracion/etiquetas', 'PortalAdmin\Controllers\PortalWeb\Configuracion\EtiquetaController@api');
$router->post('/api/portalweb/configuracion/etiquetas', 'PortalAdmin\Controllers\PortalWeb\Configuracion\EtiquetaController@api');

/**
 * Migrado desde portal-admin/Sistema_Seguridad/datos_generales_colegio.php
 * + api/datos_generales_colegio.php.
 */
$router->get('/api/portalweb/configuracion/datos_generales_colegio', 'PortalAdmin\Controllers\PortalWeb\Configuracion\DatosGeneralesColegioController@api');
$router->post('/api/portalweb/configuracion/datos_generales_colegio', 'PortalAdmin\Controllers\PortalWeb\Configuracion\DatosGeneralesColegioController@api');

/**
 * Migrado desde portal-admin/Sistema_Seguridad/Banners_AccesosRapidos.php
 * + api/banners_accesos.php. Incluye subida de archivo (subir_imagen,
 * multipart/form-data) -- no confundir con el resto de rutas JSON puras.
 */
$router->get('/api/portalweb/configuracion/banners_accesos_rapidos', 'PortalAdmin\Controllers\PortalWeb\Configuracion\BannerAccesoRapidoController@api');
$router->post('/api/portalweb/configuracion/banners_accesos_rapidos', 'PortalAdmin\Controllers\PortalWeb\Configuracion\BannerAccesoRapidoController@api');

/**
 * Migrado desde portal-admin/Sistema_Seguridad/Roles.php + api/cargos.php.
 * Su vista todavía llama a api/usuarios.php (aún no migrado) para el
 * listado de personal -- ver el comentario en views/portalWeb/
 * configuracion/cargos.php.
 */
$router->get('/api/portalweb/configuracion/cargos', 'PortalAdmin\Controllers\PortalWeb\Configuracion\CargoController@api');
$router->post('/api/portalweb/configuracion/cargos', 'PortalAdmin\Controllers\PortalWeb\Configuracion\CargoController@api');

/**
 * Migrado desde portal-admin/Sistema_Seguridad/Usuarios.php +
 * api/usuarios.php. Incluye 'exportar' (CSV, no JSON -- ver
 * UsuarioController::exportarCsv()).
 */
$router->get('/api/portalweb/configuracion/usuarios', 'PortalAdmin\Controllers\PortalWeb\Configuracion\UsuarioController@api');
$router->post('/api/portalweb/configuracion/usuarios', 'PortalAdmin\Controllers\PortalWeb\Configuracion\UsuarioController@api');

/**
 * Migrado desde portal-admin/Sistema_Seguridad/configuracion.php +
 * api/configuracion.php. 'guardar' es multipart/form-data (logos +
 * iconos de redes + imágenes de simbología, todo en una transacción).
 */
$router->get('/api/portalweb/configuracion/identidad_visual', 'PortalAdmin\Controllers\PortalWeb\Configuracion\IdentidadVisualController@api');
$router->post('/api/portalweb/configuracion/identidad_visual', 'PortalAdmin\Controllers\PortalWeb\Configuracion\IdentidadVisualController@api');

/**
 * Migrado desde portal-admin/estructura/pagina_inicio.php +
 * guardar_home_config.php. Único endpoint de escritura (sin parámetro
 * 'action'), igual que el archivo original.
 */
$router->post('/api/portalweb/configuracion/pagina_inicio', 'PortalAdmin\Controllers\PortalWeb\Configuracion\PaginaInicioController@guardar');

/**
 * Migrado desde api/publicaciones.php. Compartido por Publicaciones
 * (listar/duplicar/cambiar_estado/eliminar) y Nueva publicación
 * (obtener/crear/editar) -- antes ambas páginas llamaban al mismo
 * archivo suelto.
 */
$router->get('/api/portalweb/contenido/publicaciones', 'PortalAdmin\Controllers\PortalWeb\Contenido\PublicacionController@api');
$router->post('/api/portalweb/contenido/publicaciones', 'PortalAdmin\Controllers\PortalWeb\Contenido\PublicacionController@api');

/**
 * Migrado desde api/multimedia.php. Compartido por Multimedia
 * (listar/eliminar) y Nueva publicación (subir/vincular/desvincular).
 * 'subir' es multipart/form-data.
 */
$router->get('/api/portalweb/contenido/multimedia', 'PortalAdmin\Controllers\PortalWeb\Contenido\MultimediaController@api');
$router->post('/api/portalweb/contenido/multimedia', 'PortalAdmin\Controllers\PortalWeb\Contenido\MultimediaController@api');

/**
 * Migrado desde api/tickets.php.
 */
$router->get('/api/portalweb/gestionoperativa/tickets', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TicketController@api');
$router->post('/api/portalweb/gestionoperativa/tickets', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TicketController@api');

/**
 * Migrado desde api/comisiones.php. 'crear'/'editar' pueden llegar como
 * multipart/form-data (com_icono_file), por eso no se fuerza JSON.
 */
$router->get('/api/portalweb/contenido/comisiones', 'PortalAdmin\Controllers\PortalWeb\Contenido\ComisionController@api');
$router->post('/api/portalweb/contenido/comisiones', 'PortalAdmin\Controllers\PortalWeb\Contenido\ComisionController@api');

/**
 * Migrado desde api/mesa_partes.php.
 */
$router->get('/api/portalweb/gestionoperativa/mesa_partes', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\MesaPartesController@api');
$router->post('/api/portalweb/gestionoperativa/mesa_partes', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\MesaPartesController@api');

/**
 * Migrado desde api/documentos.php. 'crear' llega como multipart/form-data
 * (archivo pdf), por eso no se fuerza JSON.
 */
$router->get('/api/portalweb/contenido/documentos', 'PortalAdmin\Controllers\PortalWeb\Contenido\DocumentoInstitucionalController@api');
$router->post('/api/portalweb/contenido/documentos', 'PortalAdmin\Controllers\PortalWeb\Contenido\DocumentoInstitucionalController@api');

/**
 * Migrado desde api/tipo_tramites.php.
 */
$router->get('/api/portalweb/gestionoperativa/tipo_tramites', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TipoTramiteController@api');
$router->post('/api/portalweb/gestionoperativa/tipo_tramites', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TipoTramiteController@api');

/**
 * Migrado desde api/ubigeo.php.
 */
$router->get('/api/colegiatura/colegiado/administrar/ubigeo', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\UbigeoController@api');
$router->post('/api/colegiatura/colegiado/administrar/ubigeo', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar\UbigeoController@api');

/**
 * Migrado desde api/tipo_evento.php.
 */
$router->get('/api/eventos/administrar/tipo_evento', 'PortalAdmin\Controllers\Eventos\Administrar\TipoEventoController@api');
$router->post('/api/eventos/administrar/tipo_evento', 'PortalAdmin\Controllers\Eventos\Administrar\TipoEventoController@api');

/**
 * Migrado desde api/curso_evento.php.
 */
$router->get('/api/eventos/eventos/curso_evento', 'PortalAdmin\Controllers\Eventos\Eventos\CursoEventoController@api');
$router->post('/api/eventos/eventos/curso_evento', 'PortalAdmin\Controllers\Eventos\Eventos\CursoEventoController@api');

/**
 * Migrado desde api/inscripcion.php.
 */
$router->get('/api/eventos/eventos/inscripcion', 'PortalAdmin\Controllers\Eventos\Eventos\InscripcionController@api');
$router->post('/api/eventos/eventos/inscripcion', 'PortalAdmin\Controllers\Eventos\Eventos\InscripcionController@api');

/**
 * Migrado desde api/tramites.php.
 */
$router->get('/api/portalweb/gestionoperativa/tramites', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TramiteController@api');
$router->post('/api/portalweb/gestionoperativa/tramites', 'PortalAdmin\Controllers\PortalWeb\GestionOperativa\TramiteController@api');

/**
 * Migrado desde api/bolsa_laboral_api.php.
 */
$router->get('/api/portalweb/contenido/bolsa_laboral', 'PortalAdmin\Controllers\PortalWeb\Contenido\BolsaLaboralController@api');
$router->post('/api/portalweb/contenido/bolsa_laboral', 'PortalAdmin\Controllers\PortalWeb\Contenido\BolsaLaboralController@api');

/**
 * Migrado desde api/gestion_colegiado/ver_requisitos.php. Solo lectura,
 * sin POST -- ver comentario en el Controller.
 */
$router->get('/api/colegiatura/colegiatura/requisitos/ver_requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Requisitos\VerRequisitosController@api');

/**
 * Migrado desde api/gestion_colegiado/trazabilidad_expedientes.php.
 */
$router->get('/api/colegiatura/colegiatura/incorporar/trazabilidad_expedientes', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedientesController@api');
$router->post('/api/colegiatura/colegiatura/incorporar/trazabilidad_expedientes', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedientesController@api');

/**
 * Migrado desde api/gestion_colegiado/generar_constancias.php.
 */
$router->get('/api/colegiatura/colegiatura/constancias/generar_constancias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Constancias\GenerarConstanciasController@api');
$router->post('/api/colegiatura/colegiatura/constancias/generar_constancias', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Constancias\GenerarConstanciasController@api');

/**
 * Migrado desde api/gestion_colegiado/expediente.php. Solo lectura.
 */
$router->get('/api/colegiatura/colegiatura/expedientecolegiado/expediente', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\ExpedienteColegiado\ExpedienteController@api');

/**
 * Migrado desde api/gestion_colegiado/datos_generales.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/datos_generales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\ColegiadoController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/datos_generales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\ColegiadoController@api');

/**
 * Migrado desde api/gestion_colegiado/centros_estudio.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/centros_estudio', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\CentroEstudioController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/centros_estudio', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\CentroEstudioController@api');

/**
 * Migrado desde api/gestion_colegiado/familiares.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/familiares', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\FamiliarController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/familiares', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\FamiliarController@api');

/**
 * Migrado desde api/gestion_colegiado/formaciones_profesionales.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/formaciones_profesionales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\FormacionProfesionalController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/formaciones_profesionales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\FormacionProfesionalController@api');

/**
 * Migrado desde api/gestion_colegiado/sanciones.php.
 */
$router->get('/api/colegiatura/colegiado/sanciones/sanciones', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Sanciones\SancionController@api');
$router->post('/api/colegiatura/colegiado/sanciones/sanciones', 'PortalAdmin\Controllers\Colegiatura\Colegiado\Sanciones\SancionController@api');

/**
 * Migrado desde api/gestion_colegiado/incorporar_colegiados.php.
 */
$router->get('/api/colegiatura/colegiatura/incorporar/incorporar_colegiados', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadosController@api');
$router->post('/api/colegiatura/colegiatura/incorporar/incorporar_colegiados', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadosController@api');

/**
 * Migrado desde api/gestion_colegiado/miembros_vitalicios.php.
 */
$router->get('/api/colegiatura/colegiado/miembrosvitalicios/miembros_vitalicios', 'PortalAdmin\Controllers\Colegiatura\Colegiado\MiembrosVitalicios\MiembrosVitaliciosController@api');
$router->post('/api/colegiatura/colegiado/miembrosvitalicios/miembros_vitalicios', 'PortalAdmin\Controllers\Colegiatura\Colegiado\MiembrosVitalicios\MiembrosVitaliciosController@api');

/**
 * Migrado desde api/gestion_colegiado/informaciones_laborales.php.
 */
$router->get('/api/colegiatura/colegiado/informacioncolegiado/informaciones_laborales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralController@api');
$router->post('/api/colegiatura/colegiado/informacioncolegiado/informaciones_laborales', 'PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralController@api');

/**
 * Migrado desde api/tipo_contenido.php. Catálogo de tipos de
 * publicación -- sin página propia en el sidebar, consumido por
 * Publicaciones y Nueva publicación.
 */
$router->get('/api/portalweb/contenido/tipo_contenido', 'PortalAdmin\Controllers\PortalWeb\Contenido\TipoContenidoController@api');
$router->post('/api/portalweb/contenido/tipo_contenido', 'PortalAdmin\Controllers\PortalWeb\Contenido\TipoContenidoController@api');

/**
 * Migrado desde api/forma_pago.php, api/concepto_cobro.php, api/persona.php,
 * api/tipo_comprobante.php, api/tipo_documento_identidad.php --
 * Controller/Service/Repository ya existían (piloto de la arquitectura
 * por capas de Pagos), solo se movió el switch a un Controller MVC real.
 */
$router->get('/api/pagos/administrar/formas_pago', 'PortalAdmin\Controllers\Pagos\Administrar\FormaPagoController@api');
$router->post('/api/pagos/administrar/formas_pago', 'PortalAdmin\Controllers\Pagos\Administrar\FormaPagoController@api');

$router->get('/api/pagos/administrar/conceptos_cobro', 'PortalAdmin\Controllers\Pagos\Administrar\ConceptoCobroController@api');
$router->post('/api/pagos/administrar/conceptos_cobro', 'PortalAdmin\Controllers\Pagos\Administrar\ConceptoCobroController@api');

$router->get('/api/pagos/administrar/personas', 'PortalAdmin\Controllers\Pagos\Administrar\PersonaController@api');
$router->post('/api/pagos/administrar/personas', 'PortalAdmin\Controllers\Pagos\Administrar\PersonaController@api');

$router->get('/api/pagos/administrar/tipos_comprobante', 'PortalAdmin\Controllers\Pagos\Administrar\TipoComprobanteController@api');
$router->post('/api/pagos/administrar/tipos_comprobante', 'PortalAdmin\Controllers\Pagos\Administrar\TipoComprobanteController@api');

$router->get('/api/pagos/administrar/tipos_documento_identidad', 'PortalAdmin\Controllers\Pagos\Administrar\TipoDocumentoController@api');
$router->post('/api/pagos/administrar/tipos_documento_identidad', 'PortalAdmin\Controllers\Pagos\Administrar\TipoDocumentoController@api');

/**
 * Migrado desde api/regiones.php -- primera de las 2 APIs de Pagos que
 * no tenían capas todavía (SQL directo en el switch), se le construyó
 * Repository/Service nuevos siguiendo el mismo patrón del resto.
 */
$router->get('/api/pagos/administrar/regiones', 'PortalAdmin\Controllers\Pagos\Administrar\RegionController@api');
$router->post('/api/pagos/administrar/regiones', 'PortalAdmin\Controllers\Pagos\Administrar\RegionController@api');

/**
 * Migrado desde api/trabajador.php -- sin página en el sidebar, pero
 * PortalAdmin\Repositories\Pagos\CatalogoRepository::trabajadoresActivos() ya
 * depende de esta misma tabla TRABAJADOR.
 */
$router->get('/api/pagos/trabajadores', 'PortalAdmin\Controllers\Pagos\TrabajadorController@api');
$router->post('/api/pagos/trabajadores', 'PortalAdmin\Controllers\Pagos\TrabajadorController@api');

/**
 * Migrado desde api/colegiado_pago.php. Maestro/detalle colegiados ->
 * deudas/pagos, transacción en PortalAdmin\Services\Pagos\RegistrarPagoService.
 */
$router->get('/api/pagos/colegiado/colegiados', 'PortalAdmin\Controllers\Pagos\Colegiado\ColegiadoPagoController@api');
$router->post('/api/pagos/colegiado/colegiados', 'PortalAdmin\Controllers\Pagos\Colegiado\ColegiadoPagoController@api');

/**
 * Migrado desde api/gestionar_pagos_eventos.php. Maestro/detalle
 * eventos -> inscripciones/pagos, comparte RegistrarPagoService con
 * colegiado_pago.
 */
$router->get('/api/pagos/eventos/gestionar_pagos_eventos', 'PortalAdmin\Controllers\Pagos\Eventos\GestionarPagosEventosController@api');
$router->post('/api/pagos/eventos/gestionar_pagos_eventos', 'PortalAdmin\Controllers\Pagos\Eventos\GestionarPagosEventosController@api');
