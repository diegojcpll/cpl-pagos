<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\PaginaInicioRepository;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta la página de inicio del portal: qué secciones se muestran
 * (banner, popup, accesos rápidos, reconocimientos, convenios), en qué
 * modo (automático/manual) y qué ítems concretos tiene cada una
 * seleccionados. Migrado desde
 * portal-intranet/estructura/pagina_inicio.php + guardar_home_config.php.
 */
final class PaginaInicioService
{
    /** Definición de secciones -- mismo mapeo id-UI <-> clave-BD del archivo original. */
    private const SECCIONES = [
        'banner' => ['id' => 'banner', 'name' => 'Carrusel noticias', 'icon' => 'fa-solid fa-image'],
        'popup' => ['id' => 'popup', 'name' => 'Publicidad Pop-up', 'icon' => 'fa-solid fa-rectangle-ad'],
        'accesos_rapidos' => ['id' => 'quickAccess', 'name' => 'Accesos rápidos', 'icon' => 'fa-solid fa-layer-group'],
        'reconocimientos' => ['id' => 'recognition', 'name' => 'Reconocimientos', 'icon' => 'fa-solid fa-award'],
        'convenios' => ['id' => 'convenios', 'name' => 'Convenios', 'icon' => 'fa-solid fa-award'],
    ];

    /** Mapeo inverso: id de sección en el frontend -> clave de sección en la BD. */
    private const MAPEO_ID_A_CLAVE = [
        'banner' => 'banner',
        'popup' => 'popup',
        'quickAccess' => 'accesos_rapidos',
        'recognition' => 'reconocimientos',
        'convenios' => 'convenios',
    ];

    public function __construct(private readonly PaginaInicioRepository $repositorio)
    {
    }

    /** @return array<string,mixed> todo lo que necesita la vista, vía get_defined_vars(). */
    public function obtenerParaVista(): array
    {
        $dbConfig = $this->repositorio->obtenerConfig();

        $sections = [];
        foreach (self::SECCIONES as $dbKey => $def) {
            $config = $dbConfig[$dbKey] ?? null;
            $sections[] = [
                'id' => $def['id'],
                'name' => $def['name'],
                'type' => $def['id'],
                'enabled' => $config ? (bool) $config['hc_activo'] : true,
                'icon' => $def['icon'],
                'modo' => $config['hc_modo'] ?? 'automatico',
                'cantidad' => $config['hc_cantidad'] ?? 3,
                'orden_rot' => $config['hc_orden_rot'] ?? 'aleatorio',
            ];
        }

        $selectedBanners = [];
        $selectedAccess = ['access1' => '', 'access2' => '', 'access3' => '', 'access4' => ''];
        $selectedRecognitions = [];
        $selectedConvenios = [];
        $selectedPopups = [];

        $accessIdx = 1;
        foreach ($this->repositorio->obtenerSelecciones() as $sel) {
            switch ($sel['hc_seccion']) {
                case 'banner':
                    $selectedBanners[] = (string) $sel['hs_entidad_id'];
                    break;
                case 'popup':
                    $selectedPopups[] = (string) $sel['hs_entidad_id'];
                    break;
                case 'accesos_rapidos':
                    if ($accessIdx <= 4) {
                        $selectedAccess['access' . $accessIdx] = (string) $sel['hs_entidad_id'];
                        $accessIdx++;
                    }
                    break;
                case 'reconocimientos':
                    $selectedRecognitions[] = (string) $sel['hs_entidad_id'];
                    break;
                case 'convenios':
                    $selectedConvenios[] = (string) $sel['hs_entidad_id'];
                    break;
            }
        }

        return [
            'sections' => $sections,
            'dbConfig' => $dbConfig,
            'availableBanners' => $this->repositorio->obtenerBanners(),
            'availablePopups' => $this->repositorio->obtenerPopups(),
            'availableQuickAccess' => $this->repositorio->obtenerAccesosRapidos(),
            'availableRecognitions' => $this->repositorio->obtenerReconocimientos(),
            'availableConvenios' => $this->repositorio->obtenerConvenios(),
            'selectedBanners' => $selectedBanners,
            'selectedAccess' => $selectedAccess,
            'selectedRecognitions' => $selectedRecognitions,
            'selectedConvenios' => $selectedConvenios,
            'selectedPopups' => $selectedPopups,
            'rotOrder' => $dbConfig['banner']['hc_orden_rot'] ?? 'aleatorio',
            'recModo' => $dbConfig['reconocimientos']['hc_modo'] ?? 'automatico',
            'recCant' => $dbConfig['reconocimientos']['hc_cantidad'] ?? 3,
            'convModo' => $dbConfig['convenios']['hc_modo'] ?? 'automatico',
            'convCant' => $dbConfig['convenios']['hc_cantidad'] ?? 3,
        ];
    }

    /** @param array<string,mixed> $data */
    public function guardar(array $data): void
    {
        if (!isset($data['currentSections']) || !is_array($data['currentSections'])) {
            throw new ValidationException(['currentSections' => 'Faltan las secciones a guardar.']);
        }

        $conexion = $this->repositorio->conexion();
        $conexion->beginTransaction();

        try {
            foreach ($data['currentSections'] as $section) {
                $dbKey = self::MAPEO_ID_A_CLAVE[$section['id']] ?? null;
                if ($dbKey === null) {
                    continue;
                }

                $modo = 'automatico';
                $cantidad = 0;
                $ordenRotacion = null;

                if ($section['id'] === 'banner') {
                    $modo = 'manual';
                    $ordenRotacion = in_array($data['rotationOrder'] ?? '', ['aleatorio', 'fijo', 'secuencial'], true)
                        ? $data['rotationOrder']
                        : 'aleatorio';
                    // Los banners ya no se eligen aquí: los activos se publican según el
                    // orden de "Banners y accesos rápidos". Esta sección solo conserva su
                    // interruptor y el orden de rotación.
                    $cantidad = $this->repositorio->contarBannersActivos('carrusel');
                } elseif ($section['id'] === 'popup') {
                    $modo = 'manual';
                    $cantidad = $this->repositorio->contarBannersActivos('popup');
                } elseif ($section['id'] === 'quickAccess') {
                    $modo = 'manual';
                    $cantidad = count(array_filter($data['selectedAccess'], fn ($val) => !empty($val)));
                } elseif ($section['id'] === 'recognition') {
                    $modo = ($data['recognitionSource'] ?? '') === 'manual' ? 'manual' : 'automatico';
                    $cantidad = $modo === 'manual'
                        ? count($data['selectedRecognitions'])
                        : ($data['recognitionCount'] ?? 3);
                } elseif ($section['id'] === 'convenios') {
                    $modo = ($data['convenioSource'] ?? '') === 'manual' ? 'manual' : 'automatico';
                    $cantidad = $modo === 'manual'
                        ? count($data['selectedConvenios'])
                        : ($data['convenioCount'] ?? 3);
                }

                $this->repositorio->actualizarConfigSeccion($dbKey, (bool) $section['enabled'], $modo, (int) $cantidad, $ordenRotacion);
            }

            // Banners y popups: ya NO se reemplazan sus selecciones aquí; se administran en
            // "Banners y accesos rápidos" (el interruptor publica y el combo numérico ordena).

            $accessItems = array_values(array_filter($data['selectedAccess']));
            $this->reemplazarSelecciones('accesos_rapidos', 'acceso_rapido', $accessItems);

            if (($data['recognitionSource'] ?? 'automatico') === 'manual') {
                $this->reemplazarSelecciones('reconocimientos', 'publicacion', $data['selectedRecognitions']);
            } else {
                $this->limpiarSiExiste('reconocimientos');
            }

            if (($data['convenioSource'] ?? 'automatico') === 'manual') {
                $this->reemplazarSelecciones('convenios', 'publicacion', $data['selectedConvenios']);
            } else {
                $this->limpiarSiExiste('convenios');
            }

            $conexion->commit();
        } catch (\Throwable $error) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            throw $error;
        }
    }

    /** @param array<int,int|string> $items */
    private function reemplazarSelecciones(string $seccion, string $entidad, array $items): void
    {
        $hcId = $this->repositorio->obtenerHcId($seccion);
        if ($hcId === null) {
            return;
        }

        $this->repositorio->limpiarSelecciones($hcId);
        $this->repositorio->insertarSelecciones($hcId, $entidad, $items);
    }

    private function limpiarSiExiste(string $seccion): void
    {
        $hcId = $this->repositorio->obtenerHcId($seccion);
        if ($hcId !== null) {
            $this->repositorio->limpiarSelecciones($hcId);
        }
    }
}
