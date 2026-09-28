<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Incorporar;

use DateTime;
use PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedienteRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Migrado desde api/gestion_colegiado/trazabilidad_expedientes.php. */
final class TrazabilidadExpedienteService
{
    private const ETAPAS_VALIDAS = [
        'Mesa de Partes',
        'Comisión Calificadora',
        'Notificación',
        'Dictamen Final',
        'Derivación al Consejo Nacional',
    ];

    private const ESTADOS_ETAPA_VALIDOS = ['Completado', 'En trámite', 'Observado'];

    public function __construct(private readonly TrazabilidadExpedienteRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listarExpedientes(): array
    {
        return $this->repositorio->listarExpedientes();
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerTrazabilidad(int $tcId): array
    {
        if ($tcId <= 0) {
            throw new ValidationException('ID de expediente no válido.');
        }

        return $this->repositorio->listarTrazabilidad($tcId);
    }

    /** @param array<string,mixed> $post */
    public function crear(array $post, ?int $usuarioId): void
    {
        $tcId = (int) ($post['tc_id'] ?? 0);
        $etapa = trim((string) ($post['tce_etapa'] ?? ''));
        $estadoEtapa = trim((string) ($post['tce_estado_etapa'] ?? ''));
        $responsable = trim((string) ($post['tce_responsable'] ?? ''));
        $accion = trim((string) ($post['tce_accion'] ?? ''));
        $fechaHora = trim((string) ($post['tce_fecha_hora'] ?? ''));
        $documento = trim((string) ($post['tce_documento'] ?? ''));
        $archivoUrl = trim((string) ($post['tce_archivo_url'] ?? ''));

        $errores = [];

        if ($tcId <= 0) {
            $errores[] = 'Expediente no válido.';
        }

        if (!in_array($etapa, self::ETAPAS_VALIDAS, true)) {
            $errores[] = 'Selecciona una etapa procesal válida.';
        }

        if (!in_array($estadoEtapa, self::ESTADOS_ETAPA_VALIDOS, true)) {
            $errores[] = 'Selecciona un estado de etapa válido.';
        }

        if ($responsable === '') {
            $errores[] = 'El responsable es obligatorio.';
        }

        if ($accion === '') {
            $errores[] = 'La acción realizada es obligatoria.';
        }

        $fechaHoraObj = $fechaHora !== '' ? DateTime::createFromFormat('Y-m-d\TH:i', $fechaHora) : false;

        if (!$fechaHoraObj) {
            $errores[] = 'La fecha y hora no es válida.';
        }

        if ($archivoUrl !== '' && filter_var($archivoUrl, FILTER_VALIDATE_URL) === false) {
            $errores[] = 'El enlace del documento no es una URL válida.';
        }

        if ($errores !== []) {
            throw new ValidationException(implode(' ', $errores));
        }

        if (!$this->repositorio->existeExpediente($tcId)) {
            throw new RegistroNoEncontradoException('El expediente indicado no existe.');
        }

        $this->repositorio->crearEtapa([
            'tc_id' => $tcId,
            'tce_etapa' => $etapa,
            'tce_estado_etapa' => $estadoEtapa,
            'tce_responsable' => $responsable,
            'tce_accion' => $accion,
            'tce_documento' => $documento !== '' ? $documento : null,
            'tce_archivo_url' => $archivoUrl !== '' ? $archivoUrl : null,
            'tce_fecha_hora' => $fechaHoraObj->format('Y-m-d H:i:s'),
            'usu_id' => $usuarioId,
        ]);
    }
}
