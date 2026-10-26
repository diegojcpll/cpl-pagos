<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\DeudaSolicitudRepository;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use Throwable;

/**
 * Deuda manual a un externo en dos pasos: quien la registra escribe el sustento
 * (por qué se le cobra) y queda como solicitud; otro usuario, con el permiso
 * colegiado_pago / deuda_aprobar, la aprueba (se crea la DEUDA) o la rechaza.
 * Así nadie puede, solo, inventarle una deuda a una persona ajena al colegio,
 * y mientras no se aprueba no aparece en saldos ni reportes.
 */
final class DeudaSolicitudService
{
    private const SUSTENTO_MINIMO = 15;
    private const SUSTENTO_MAXIMO = 500;

    public function __construct(
        private readonly DeudaSolicitudRepository $solicitudes,
        private readonly GestionPagosColegiadoService $deudas,
    ) {
    }

    public function requiereAprobacion(int $perId): bool
    {
        return $perId > 0 && $this->solicitudes->esExterno($perId);
    }

    /** @return array{ds_id:int} */
    public function solicitar(int $perId, int $concId, string $descripcion, float $monto, string $fechaVencimiento, string $sustento, ?int $usuId): array
    {
        $descripcion = preg_replace('/\s+/u', ' ', trim($descripcion)) ?? trim($descripcion);
        $sustento = preg_replace('/\s+/u', ' ', trim($sustento)) ?? trim($sustento);
        $fechaVencimiento = trim($fechaVencimiento);

        $errores = [];
        try {
            $this->deudas->validarDeudaManual($perId, $concId, $descripcion, $monto, $fechaVencimiento);
        } catch (ValidationException $error) {
            $errores = $error->errores;
        }

        $largo = mb_strlen($sustento, 'UTF-8');
        if ($sustento === '') {
            $errores['ds_sustento'] = 'Escribe el sustento: por qué se le cobra a esta persona (servicio, solicitud o documento de respaldo).';
        } elseif ($largo < self::SUSTENTO_MINIMO) {
            $errores['ds_sustento'] = 'El sustento es muy corto: detalla el motivo (mínimo ' . self::SUSTENTO_MINIMO . ' caracteres).';
        } elseif ($largo > self::SUSTENTO_MAXIMO) {
            $errores['ds_sustento'] = 'El sustento admite como máximo ' . self::SUSTENTO_MAXIMO . ' caracteres.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        return ['ds_id' => $this->solicitudes->crear($perId, $concId, $monto, $fechaVencimiento, $descripcion, $sustento, $usuId)];
    }

    /** Crea la DEUDA real. Quien aprueba no puede ser quien la solicitó. */
    public function aprobar(int $dsId, int $usuId): int
    {
        $pdo = $this->solicitudes->conexion();
        $pdo->beginTransaction();

        try {
            $solicitud = $this->pendienteDeOtroUsuario($dsId, $usuId);
            $vencimiento = (string) $solicitud['ds_fecha_vencimiento'];

            if ($vencimiento < date('Y-m-d')) {
                throw new ValidationException(['ds_id' => 'La fecha de vencimiento de esta solicitud ya pasó: recházala y que se registre de nuevo con una fecha vigente.']);
            }

            $deuda = $this->deudas->crearDeuda(
                (int) $solicitud['per_id'],
                (int) $solicitud['conc_id'],
                (string) ($solicitud['ds_descripcion'] ?? ''),
                (float) $solicitud['ds_monto'],
                $vencimiento
            );
            $this->solicitudes->marcarAprobada($dsId, $usuId, $deuda->id);
            $pdo->commit();

            return $deuda->id;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }

    public function rechazar(int $dsId, int $usuId, string $motivo): void
    {
        $motivo = preg_replace('/\s+/u', ' ', trim($motivo)) ?? trim($motivo);
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            throw new ValidationException(['ds_motivo_rechazo' => 'Escribe el motivo del rechazo.']);
        }
        if (mb_strlen($motivo, 'UTF-8') > 255) {
            throw new ValidationException(['ds_motivo_rechazo' => 'El motivo admite como máximo 255 caracteres.']);
        }

        $pdo = $this->solicitudes->conexion();
        $pdo->beginTransaction();

        try {
            $this->pendienteDeOtroUsuario($dsId, $usuId);
            $this->solicitudes->marcarRechazada($dsId, $usuId, $motivo);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(string $estado, ?int $usuId): array
    {
        return array_map(static function (array $f) use ($usuId): array {
            $nombre = trim((string) ($f['per_razon_social'] ?? '')) !== ''
                ? (string) $f['per_razon_social']
                : trim($f['per_ape_paterno'] . ' ' . $f['per_ape_materno'] . ', ' . $f['per_nombres'], ' ,');

            return [
                'ds_id' => (int) $f['ds_id'],
                'per_id' => (int) $f['per_id'],
                'persona' => $nombre,
                'documento' => trim(($f['tipo_dociden_abreviatura'] ?? '') . ' ' . $f['per_nro_dociden']),
                'concepto' => (string) $f['conc_nombre'],
                'monto' => (float) $f['ds_monto'],
                'vencimiento' => (string) $f['ds_fecha_vencimiento'],
                'descripcion' => (string) ($f['ds_descripcion'] ?? ''),
                'sustento' => (string) $f['ds_sustento'],
                'estado' => (string) $f['ds_estado'],
                'fecha_solicitud' => (string) $f['ds_fecha_solicitud'],
                'fecha_resolucion' => (string) ($f['ds_fecha_resolucion'] ?? ''),
                'motivo_rechazo' => (string) ($f['ds_motivo_rechazo'] ?? ''),
                'deu_id' => $f['deu_id'] !== null ? (int) $f['deu_id'] : null,
                'solicitado_por' => (string) ($f['solicitado_por'] ?? ''),
                'resuelto_por' => (string) ($f['resuelto_por'] ?? ''),
                // La pantalla no ofrece Aprobar/Rechazar en las solicitudes propias
                'es_propia' => $usuId !== null && (int) ($f['ds_usu_solicita'] ?? 0) === $usuId,
            ];
        }, $this->solicitudes->listar($estado));
    }

    /** @return array<string,mixed> */
    private function pendienteDeOtroUsuario(int $dsId, int $usuId): array
    {
        $solicitud = $this->solicitudes->buscarParaResolver($dsId);

        if ($solicitud === null) {
            throw new RegistroNoEncontradoException('La solicitud no fue encontrada.');
        }
        if ((string) $solicitud['ds_estado'] !== 'P') {
            throw new ValidationException(['ds_id' => 'Esta solicitud ya fue ' . ((string) $solicitud['ds_estado'] === 'A' ? 'aprobada' : 'rechazada') . '.']);
        }
        if ((int) ($solicitud['ds_usu_solicita'] ?? 0) === $usuId) {
            throw new ValidationException(['ds_id' => 'No puedes aprobar ni rechazar una solicitud que registraste tú: debe resolverla otro usuario.']);
        }

        return $solicitud;
    }
}
