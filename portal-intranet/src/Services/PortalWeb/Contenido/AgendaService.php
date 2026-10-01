<?php
/**
 * PROPOSITO: Reglas de negocio para guardar / actualizar / eliminar una
 * actividad (curso o evento) de la Agenda, incluidos sus archivos adjuntos.
 * Portado de portal-admin/actions/agenda/{guardar,actualizar,eliminar}_agenda.php.
 *
 * Los archivos se guardan en uploads/agenda/ de la RAÍZ compartida del
 * proyecto (no dentro de portal-intranet/), igual que banners, multimedia y
 * documentos: así los sirve el dominio principal.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\AgendaRepository;
use PortalIntranet\Validators\ValidationException;

final class AgendaService
{
    private const EXTENSIONES_PERMITIDAS = [
        'jpg', 'jpeg', 'png', 'webp', 'gif',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'mp4', 'webm', 'mov',
    ];

    public function __construct(
        private readonly AgendaRepository $repository,
        private readonly string $directorioUploads
    ) {
    }

    /** @return int id de la actividad creada */
    public function crear(array $post, array $files): int
    {
        $datos = $this->validar($post, 1);
        $subidos = [];

        try {
            return $this->repository->transaccion(function () use ($datos, $post, $files, &$subidos): int {
                $datos['archivo'] = $this->guardarArchivoPrincipal($files, $subidos);
                $ceId = $this->repository->insertarActividad($datos);

                if ($ceId <= 0) {
                    throw new \RuntimeException('No se pudo obtener el ID del curso/evento.');
                }

                $this->guardarAdjuntosNuevos($ceId, $files, $subidos);
                $this->guardarAdjuntosDeMultimedia($ceId, $post);

                return $ceId;
            });
        } catch (\Throwable $e) {
            $this->borrarSubidos($subidos);
            throw $e;
        }
    }

    public function actualizar(array $post, array $files): void
    {
        $ceId = (int) ($post['ce_id'] ?? $post['id'] ?? 0);

        if ($ceId <= 0) {
            throw new ValidationException('No se recibió el identificador de la actividad.');
        }

        $datos = $this->validar($post, 0);
        $actual = $this->repository->obtenerActividad($ceId);

        if ($actual === null) {
            throw new ValidationException('La actividad que intentas actualizar no existe.');
        }

        $archivoActual = $this->texto($post['archivo_actual'] ?? '');
        $subidos = [];

        try {
            $this->repository->transaccion(function () use ($ceId, $datos, $post, $files, $actual, $archivoActual, &$subidos): void {
                $archivo = $archivoActual !== '' ? $archivoActual : ($actual['ce_archivo'] ?? null);
                $nuevoPrincipal = $this->guardarArchivoPrincipal($files, $subidos);

                if ($nuevoPrincipal !== null) {
                    $archivo = $nuevoPrincipal;
                }

                if (!empty($post['adjuntos_eliminar']) && is_array($post['adjuntos_eliminar'])) {
                    $this->repository->desactivarAdjuntos($ceId, $post['adjuntos_eliminar']);
                }

                $this->guardarAdjuntosNuevos($ceId, $files, $subidos);
                $this->guardarAdjuntosDeMultimedia($ceId, $post);

                // Si no hay archivo principal, se toma el primer adjunto activo como referencia.
                if ($archivo === null || $archivo === '') {
                    $archivo = $this->repository->primerAdjuntoActivo($ceId);
                }

                $datos['archivo'] = $archivo;
                $this->repository->actualizarActividad($ceId, $datos);
            });
        } catch (\Throwable $e) {
            $this->borrarSubidos($subidos);
            throw $e;
        }
    }

    public function eliminar(int $ceId): void
    {
        if ($ceId <= 0) {
            throw new ValidationException('ID inválido.');
        }

        $deps = $this->repository->contarDependencias($ceId);

        if ($deps['inscripciones'] > 0 || $deps['publicaciones'] > 0) {
            $motivos = [];

            if ($deps['inscripciones'] > 0) {
                $motivos[] = $deps['inscripciones'] . ($deps['inscripciones'] === 1 ? ' inscripción' : ' inscripciones');
            }

            if ($deps['publicaciones'] > 0) {
                $motivos[] = $deps['publicaciones'] . ($deps['publicaciones'] === 1 ? ' publicación' : ' publicaciones');
            }

            throw new ValidationException('No se puede eliminar: la actividad tiene ' . implode(' y ', $motivos) . ' asociadas.');
        }

        if (!$this->repository->eliminarActividad($ceId)) {
            throw new ValidationException('El registro ya no existe en la base de datos.');
        }
    }

    // ── Validación ──────────────────────────────────────────────────────────

    /** @return array<string,mixed> */
    private function validar(array $post, int $estadoPorDefecto): array
    {
        $tceId = (int) ($post['tce_id'] ?? 0);
        $ambienteRaw = $this->texto($post['ambiente_id'] ?? '');
        $nombre = $this->texto($post['ce_nombre'] ?? '');
        $descripcion = $this->texto($post['ce_descripcion'] ?? '');
        $fechaInicio = $this->fechaHora($post['ce_fecha_inicio'] ?? '');
        $fechaFin = $this->fechaHora($post['ce_fecha_fin'] ?? '');
        $costoColegiado = $this->decimal($post['ce_costo_colegiado'] ?? 0);
        $costoExterno = $this->decimal($post['ce_costo_externo'] ?? 0);
        $horas = (int) ($post['ce_horas'] ?? 0);
        $creditos = (int) ($post['ce_creditos'] ?? 0);
        $enlace = $this->texto($post['ce_enlace'] ?? '');
        $estado = isset($post['ce_estado']) && $post['ce_estado'] !== '' ? (int) $post['ce_estado'] : $estadoPorDefecto;

        if ($tceId <= 0) {
            throw new ValidationException('Selecciona una categoría válida.');
        }
        if ($nombre === '') {
            throw new ValidationException('El nombre es obligatorio.');
        }
        if (mb_strlen($nombre, 'UTF-8') < 3) {
            throw new ValidationException('El nombre debe tener al menos 3 caracteres.');
        }
        if (mb_strlen($nombre, 'UTF-8') > 150) {
            throw new ValidationException('El nombre no debe superar los 150 caracteres.');
        }
        if ($descripcion !== '' && mb_strlen($descripcion, 'UTF-8') > 255) {
            throw new ValidationException('La descripción no debe superar los 255 caracteres.');
        }
        if ($fechaInicio === '' || $fechaFin === '') {
            throw new ValidationException('La fecha y hora de inicio y fin son obligatorias.');
        }
        if (strtotime($fechaFin) <= strtotime($fechaInicio)) {
            throw new ValidationException('La fecha y hora de fin debe ser mayor a la fecha y hora de inicio.');
        }
        if ($costoColegiado < 0 || $costoExterno < 0) {
            throw new ValidationException('Los costos no pueden ser negativos.');
        }
        if ($horas < 0 || $creditos < 0) {
            throw new ValidationException('Las horas y créditos no pueden ser negativos.');
        }
        if ($enlace !== '' && !filter_var($enlace, FILTER_VALIDATE_URL)) {
            throw new ValidationException('Ingresa un enlace válido.');
        }
        if (!in_array($estado, [0, 1], true)) {
            throw new ValidationException('Selecciona un estado válido.');
        }
        if (!$this->repository->tipoExiste($tceId)) {
            throw new ValidationException('El tipo de actividad no existe en la base de datos.');
        }

        return [
            'tce_id' => $tceId,
            'ambiente_id' => $ambienteRaw !== '' ? (int) $ambienteRaw : null,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'costo_colegiado' => $costoColegiado,
            'costo_externo' => $costoExterno,
            'horas' => $horas,
            'creditos' => $creditos,
            'enlace' => $enlace,
            'estado' => $estado,
            'archivo' => null,
        ];
    }

    // ── Archivos ────────────────────────────────────────────────────────────

    /** Archivo principal opcional (CURSO_EVENTO.ce_archivo). */
    private function guardarArchivoPrincipal(array $files, array &$subidos): ?string
    {
        if (empty($files['ce_archivo']['name'])) {
            return null;
        }

        $guardado = $this->guardarArchivo($files['ce_archivo'], 'archivos', $subidos);

        return $guardado['ruta'] ?? null;
    }

    /** Adjuntos nuevos desde "Mi computadora" (archivos_adjuntos[]). */
    private function guardarAdjuntosNuevos(int $ceId, array $files, array &$subidos): void
    {
        if (empty($files['archivos_adjuntos']['name'][0])) {
            return;
        }

        foreach ($files['archivos_adjuntos']['name'] as $i => $nombre) {
            $guardado = $this->guardarArchivo([
                'name' => $nombre ?? '',
                'type' => $files['archivos_adjuntos']['type'][$i] ?? '',
                'tmp_name' => $files['archivos_adjuntos']['tmp_name'][$i] ?? '',
                'error' => $files['archivos_adjuntos']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['archivos_adjuntos']['size'][$i] ?? 0,
            ], 'adjuntos', $subidos);

            if ($guardado !== null) {
                $this->repository->insertarAdjunto(
                    $ceId, $guardado['nombre_original'], $guardado['ruta'], $guardado['tipo'], $guardado['mime'], $guardado['size']
                );
            }
        }
    }

    /** Adjuntos ya existentes en "Mi multimedia" (adjuntos_existentes[] + _nombre[] + _tipo[]). */
    private function guardarAdjuntosDeMultimedia(int $ceId, array $post): void
    {
        if (empty($post['adjuntos_existentes']) || !is_array($post['adjuntos_existentes'])) {
            return;
        }

        foreach ($post['adjuntos_existentes'] as $i => $ruta) {
            $ruta = $this->texto($ruta);

            if ($ruta === '') {
                continue;
            }

            $this->repository->insertarAdjunto(
                $ceId,
                $this->texto($post['adjuntos_existentes_nombre'][$i] ?? basename($ruta)),
                $ruta,
                $this->texto($post['adjuntos_existentes_tipo'][$i] ?? 'doc'),
                null,
                0
            );
        }
    }

    /**
     * @param array<string,mixed> $file entrada de $_FILES
     * @param string[]            $subidos acumula las rutas físicas guardadas, para borrarlas si algo falla
     * @return array{nombre_original:string,ruta:string,mime:?string,size:int,tipo:string}|null
     */
    private function guardarArchivo(array $file, string $carpeta, array &$subidos): ?array
    {
        if (empty($file['name']) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $nombreOriginal = basename((string) $file['name']);
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

        if (!in_array($extension, self::EXTENSIONES_PERMITIDAS, true)) {
            return null;
        }

        $directorio = rtrim($this->directorioUploads, '/\\') . '/' . $carpeta . '/';

        if (!is_dir($directorio) && !@mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            throw new \RuntimeException('No se pudo crear la carpeta de archivos de la agenda.');
        }

        $nombreSeguro = uniqid('agenda_', true) . '.' . $extension;
        $rutaFisica = $directorio . $nombreSeguro;

        if (!@move_uploaded_file((string) $file['tmp_name'], $rutaFisica)) {
            return null;
        }

        $subidos[] = $rutaFisica;
        $mime = (string) ($file['type'] ?? '');

        return [
            'nombre_original' => $nombreOriginal,
            // Ruta pública relativa a la raíz del dominio principal (así se guarda en BD).
            'ruta' => 'uploads/agenda/' . $carpeta . '/' . $nombreSeguro,
            'mime' => $mime !== '' ? $mime : null,
            'size' => (int) ($file['size'] ?? 0),
            'tipo' => $this->tipoArchivo($mime, $nombreOriginal),
        ];
    }

    /** @param string[] $subidos */
    private function borrarSubidos(array $subidos): void
    {
        foreach ($subidos as $ruta) {
            if (is_file($ruta)) {
                @unlink($ruta);
            }
        }
    }

    private function tipoArchivo(string $mime, string $nombre): string
    {
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        $mime = strtolower($mime);

        if (str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return 'img';
        }
        if (str_starts_with($mime, 'video/') || in_array($extension, ['mp4', 'webm', 'mov'], true)) {
            return 'vid';
        }
        if ($mime === 'application/pdf' || $extension === 'pdf') {
            return 'pdf';
        }

        return 'doc';
    }

    // ── Utilidades de normalización ─────────────────────────────────────────

    private function texto(mixed $valor): string
    {
        return trim((string) ($valor ?? ''));
    }

    private function decimal(mixed $valor): float
    {
        return ($valor === null || $valor === '') ? 0.0 : (float) str_replace(',', '.', (string) $valor);
    }

    private function fechaHora(mixed $valor): string
    {
        $valor = trim((string) $valor);
        $marca = $valor === '' ? false : strtotime($valor);

        return $marca === false ? '' : date('Y-m-d H:i:s', $marca);
    }
}
