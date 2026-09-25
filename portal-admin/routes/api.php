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
 * extrajo Repository/Service (App\Colegiatura\...\RequisitoColegiado*)
 * antes de mover el Controller. Ver app/Colegiatura/Repositories/
 * RequisitoColegiadoRepository.php.
 */
$router->get('/api/colegiatura/colegiatura/requisitos/establecer_requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Requisitos\EstablecerRequisitosController@api');
$router->post('/api/colegiatura/colegiatura/requisitos/establecer_requisitos', 'PortalAdmin\Controllers\Colegiatura\Colegiatura\Requisitos\EstablecerRequisitosController@api');
