<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\IdentidadVisualRepository;
use Throwable;

/**
 * Orquesta obtener() (agregación para la vista) y guardar() (una sola
 * transacción sobre 5 tablas + subida de archivos), preservando 1:1 la
 * lógica de api/configuracion.php.
 */
final class IdentidadVisualService
{
    public function __construct(
        private readonly IdentidadVisualRepository $repositorio,
        private readonly string $rutaBase,
    ) {
    }

    /** @return array{contacto:?array,redes:array,disponibles:array,simbologia:array,colores:array,faqs:array} */
    public function obtener(): array
    {
        $contacto = $this->repositorio->obtenerContacto();
        $redes = $this->repositorio->obtenerRedes();
        $disponibles = $this->repositorio->obtenerRedesDisponibles();

        $simbologia = [];
        $simbologiaColores = [];

        foreach ($this->repositorio->obtenerSimbologiaRaw() as $fila) {
            if (!empty($fila['sim_valor_hex']) && empty($fila['sim_ruta_imagen'])) {
                $key = 'sim_' . $fila['sim_id'];
                $simbologiaColores[$key] = [
                    'valor' => $fila['sim_valor_hex'],
                    'label' => $fila['sim_nombre'],
                    'description' => $fila['sim_descripcion'],
                    'abreviatura' => $fila['sim_abreviatura'],
                    'visible' => (int) $fila['sim_estado'],
                    'sim_id' => (int) $fila['sim_id'],
                ];
            } else {
                $simbologia[] = $fila;
            }
        }

        $colores = [];

        foreach ($this->repositorio->obtenerColores() as $fila) {
            if (!isset($colores[$fila['seccion']])) {
                $colores[$fila['seccion']] = [];
            }

            $colores[$fila['seccion']][$fila['campo']] = $fila['valor_hex'];
        }

        $colores['simbologia'] = $simbologiaColores;

        $faqs = $this->repositorio->obtenerFaqs();

        return [
            'contacto' => $contacto,
            'redes' => $redes,
            'disponibles' => $disponibles,
            'simbologia' => $simbologia,
            'colores' => $colores,
            'faqs' => $faqs,
        ];
    }

    /**
     * @param array<string,mixed> $post $_POST tal cual
     * @param array<string,array{name:string,tmp_name:string,error:int}> $files $_FILES tal cual
     */
    public function guardar(array $post, array $files): void
    {
        $pdo = $this->repositorio->conexion();
        $pdo->beginTransaction();

        try {
            $cdlId = $this->guardarContacto($post, $files);
            $this->guardarRedes($post, $files, $cdlId);
            $this->guardarSimbologia($post, $files);
            $this->guardarColores($post, $cdlId);
            $this->guardarFaqs($post);

            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }

    /** @param array<string,mixed> $post @param array<string,mixed> $files */
    private function guardarContacto(array $post, array $files): int
    {
        $dir = (string) ($post['contacto_direccion'] ?? '');
        $email = (string) ($post['contacto_email'] ?? '');
        $tel = (string) ($post['contacto_tel'] ?? '');
        $cel = (string) ($post['contacto_cel'] ?? '');
        $horario = (string) ($post['contacto_horario'] ?? '');

        $uploadDir = $this->rutaBase . '/assets/uploads/logos/';

        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $publicLogosPath = 'assets/uploads/logos/';

        $actual = $this->repositorio->obtenerContacto();

        $logoPrincipal = (string) ($post['logo_principal_actual'] ?? ($actual['cdl_logo_principal'] ?? ''));
        $logoOscuro = (string) ($post['logo_oscuro_actual'] ?? ($actual['cdl_logo_oscuro'] ?? ''));
        $favicon = (string) ($post['favicon_actual'] ?? ($actual['cdl_favicon'] ?? ''));

        // Limpiar la ruta para que no tenga ../../
        $logoPrincipal = str_replace('../../', '', $logoPrincipal);
        $logoOscuro = str_replace('../../', '', $logoOscuro);
        $favicon = str_replace('../../', '', $favicon);

        $logoFiles = [
            'logo-principal' => &$logoPrincipal,
            'logo-oscuro' => &$logoOscuro,
            'favicon' => &$favicon,
        ];

        foreach ($logoFiles as $key => &$path) {
            if (isset($files[$key]) && $files[$key]['error'] === UPLOAD_ERR_OK) {
                $nuevaRuta = IdentidadVisualUploader::guardarArchivoSubido($files[$key], $uploadDir, $publicLogosPath, $key . '_' . time(), $key);

                if ($nuevaRuta !== null) {
                    $path = $nuevaRuta;
                }
            }
        }

        unset($path);

        if ($actual !== null) {
            $cdlId = (int) $actual['cdl_id'];
            $this->repositorio->actualizarContacto($cdlId, $dir, $email, $tel, $cel, $horario, $logoPrincipal, $logoOscuro, $favicon);
        } else {
            $cdlId = $this->repositorio->crearContacto($dir, $email, $tel, $cel, $horario, $logoPrincipal, $logoOscuro, $favicon);
        }

        return $cdlId > 0 ? $cdlId : 1;
    }

    /** @param array<string,mixed> $post @param array<string,mixed> $files */
    private function guardarRedes(array $post, array $files, int $cdlId): void
    {
        $redesRecibidas = (array) ($post['redes'] ?? []);
        $actuales = $this->repositorio->obtenerRedesActualesPorCdlId($cdlId);

        $uploadRedesDir = $this->rutaBase . '/assets/uploads/iconos/';

        if (!file_exists($uploadRedesDir)) {
            mkdir($uploadRedesDir, 0777, true);
        }

        $publicRedesPath = 'assets/uploads/iconos/';

        $redesGuardadas = [];
        $orden = 1;

        foreach ($redesRecibidas as $index => $red) {
            $nombre = (string) $red['nombre'];
            $nombreKey = strtolower(trim($nombre));
            $url = (string) $red['url'];
            $visible = (int) ($red['visible'] ?? 1);
            $iconoRuta = (string) ($red['icono_actual'] ?? '');
            $iconoRuta = str_replace('../../', '', $iconoRuta);

            $fileKey = 'redes_iconos_' . $index;

            if (isset($files[$fileKey]) && $files[$fileKey]['error'] === UPLOAD_ERR_OK) {
                $nuevaRuta = IdentidadVisualUploader::guardarArchivoSubido(
                    $files[$fileKey],
                    $uploadRedesDir,
                    $publicRedesPath,
                    'red_' . time() . '_' . $index,
                    'la red "' . $nombre . '"'
                );

                if ($nuevaRuta !== null) {
                    $iconoRuta = $nuevaRuta;
                }
            }

            $rsId = $this->repositorio->buscarRedSocialIdPorNombre($nombreKey);

            if ($rsId === null) {
                $rsId = $this->repositorio->crearRedSocial($nombre, $iconoRuta);
            } else {
                $this->repositorio->actualizarIconoRedSocial($rsId, $iconoRuta);
            }

            if (isset($actuales[$nombreKey])) {
                $this->repositorio->actualizarCdlRedSocial($actuales[$nombreKey]['cdlrs_id'], $rsId, $url, $orden, $visible);
            } else {
                $this->repositorio->crearCdlRedSocial($cdlId, $rsId, $url, $orden, $visible);
            }

            $redesGuardadas[] = $nombreKey;
            $orden++;
        }

        // Eliminar redes que fueron removidas del formulario.
        foreach ($actuales as $nombreKey => $datos) {
            if (!in_array($nombreKey, $redesGuardadas, true)) {
                $this->repositorio->eliminarCdlRedSocial($datos['cdlrs_id']);
            }
        }
    }

    /** @param array<string,mixed> $post @param array<string,mixed> $files */
    private function guardarSimbologia(array $post, array $files): void
    {
        $simbologiaRecibida = (array) ($post['simbologia'] ?? []);
        $actuales = $this->repositorio->obtenerSimbologiaActual();

        $uploadDir = $this->rutaBase . '/assets/uploads/simbologia/';

        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $publicPath = 'assets/uploads/simbologia/';

        $simbologiaGuardada = [];

        foreach ($simbologiaRecibida as $index => $simbolo) {
            $simId = isset($simbolo['id']) ? (int) $simbolo['id'] : 0;
            $nombre = trim((string) ($simbolo['nombre'] ?? ''));
            $descripcion = trim((string) ($simbolo['descripcion'] ?? ''));
            $abreviatura = trim((string) ($simbolo['abreviatura'] ?? ''));
            $estado = isset($simbolo['estado']) ? (int) $simbolo['estado'] : 1;
            $rutaImagen = trim((string) ($simbolo['ruta_imagen_actual'] ?? ''));
            $rutaImagen = str_replace('../../', '', $rutaImagen);
            $valorHex = trim((string) ($simbolo['valor_hex'] ?? ''));

            $fileKey = 'sim_ruta_imagen_' . $index;

            if (isset($files[$fileKey]) && $files[$fileKey]['error'] === UPLOAD_ERR_OK) {
                $nuevaRuta = IdentidadVisualUploader::guardarArchivoSubido(
                    $files[$fileKey],
                    $uploadDir,
                    $publicPath,
                    'simbologia_' . time() . '_' . $index,
                    'el símbolo "' . $nombre . '"'
                );

                if ($nuevaRuta !== null) {
                    $rutaImagen = $nuevaRuta;
                }
            }

            if (!$nombre && !$descripcion && !$abreviatura && !$rutaImagen && !$valorHex) {
                continue;
            }

            if ($simId && isset($actuales[$simId])) {
                $this->repositorio->actualizarSimbolo($simId, $nombre, $descripcion, $abreviatura, $rutaImagen, $estado, $valorHex);
            } else {
                $simId = $this->repositorio->crearSimbolo($nombre, $descripcion, $abreviatura, $rutaImagen, $estado, $valorHex);
            }

            if ($simId) {
                $simbologiaGuardada[] = $simId;
            }
        }

        // Eliminar los símbolos removidos del formulario, y su imagen física.
        foreach ($actuales as $simId => $fila) {
            if (!in_array($simId, $simbologiaGuardada, true)) {
                $rutaImagenActual = (string) ($fila['sim_ruta_imagen'] ?? '');

                if ($rutaImagenActual !== '') {
                    $rutaFisica = $this->rutaBase . '/' . $rutaImagenActual;

                    if (file_exists($rutaFisica)) {
                        @unlink($rutaFisica);
                    }
                }

                $this->repositorio->eliminarSimbolo($simId);
            }
        }
    }

    /** @param array<string,mixed> $post */
    private function guardarColores(array $post, int $cdlId): void
    {
        $coloresRecibidos = (array) ($post['colores'] ?? []);
        $actuales = $this->repositorio->obtenerColoresActuales($cdlId);

        foreach ($coloresRecibidos as $seccion => $campos) {
            if ($seccion === 'simbologia') {
                continue;
            }

            foreach ((array) $campos as $campo => $valor) {
                $key = $seccion . '|' . $campo;

                if (isset($actuales[$key])) {
                    $this->repositorio->actualizarColor($actuales[$key], (string) $valor);
                } else {
                    $this->repositorio->crearColor($cdlId, (string) $seccion, (string) $campo, (string) $valor);
                }
            }
        }
    }

    /** @param array<string,mixed> $post */
    private function guardarFaqs(array $post): void
    {
        $faqsRecibidos = (array) ($post['faqs'] ?? []);
        $actuales = $this->repositorio->obtenerFaqsActuales();

        $faqsGuardadas = [];

        foreach ($faqsRecibidos as $faq) {
            $pfId = isset($faq['id']) ? (int) $faq['id'] : 0;
            $pregunta = trim((string) ($faq['pregunta'] ?? ''));
            $respuesta = trim((string) ($faq['respuesta'] ?? ''));
            $estado = isset($faq['estado']) ? (int) $faq['estado'] : 1;

            if (!$pregunta && !$respuesta) {
                continue;
            }

            if ($pfId && isset($actuales[$pfId])) {
                $this->repositorio->actualizarFaq($pfId, $pregunta, $respuesta, $estado);
                $faqsGuardadas[] = $pfId;
            } else {
                $faqsGuardadas[] = $this->repositorio->crearFaq($pregunta, $respuesta, $estado);
            }
        }

        // Eliminar faqs que fueron removidas del formulario.
        foreach ($actuales as $pfId => $existe) {
            if (!in_array($pfId, $faqsGuardadas, true)) {
                $this->repositorio->eliminarFaq($pfId);
            }
        }
    }
}
