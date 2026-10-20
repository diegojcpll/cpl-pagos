<?php
/**
 * PROPOSITO: Avisa por correo al solicitante cuando cambia el estado de su trámite o de su ticket de soporte
 * (En revisión, Aceptado/Aprobado, Observado, Rechazado, Derivado). Usa el diseño y la cola de correo comunes
 * (core/lib/ColegiaturaMailer + CorreoCola). Nunca lanza: si no hay correo o falla el envío, el trámite sigue igual.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Correo;

use PortalIntranet\Repositories\Correo\NotificacionRepository;

final class NotificadorEstadoService
{
    public function __construct(private readonly NotificacionRepository $repositorio = new NotificacionRepository())
    {
    }

    /** Prepara el aviso de un trámite; null si ese estado no se notifica o no hay correo. @return array<string,mixed>|null */
    public function prepararTramite(int $traId, string $estado, string $comentario): ?array
    {
        $evento = $this->evento($estado);
        $destino = $evento === null ? null : $this->seguro(fn () => $this->repositorio->destinatarioTramite($traId));

        if ($destino === null) {
            return null;
        }

        // Solicitud de colegiatura: el correo habla de «solicitud de colegiatura» y usa su N.° de expediente (CPL-AAAA-0001).
        if ($destino['tc_id'] !== null) {
            require_once PROJECT_ROOT . '/core/lib/ColegiaturaMailer.php';

            return [
                'evento' => $evento,
                'para' => $destino['correo'],
                'nombre' => $destino['nombre'],
                'expediente' => \ColegiaturaMailer::numeroExpediente($destino['tc_id']),
                'comentario' => $comentario,
            ];
        }

        return [
            'evento' => $evento,
            'para' => $destino['correo'],
            'nombre' => $destino['nombre'],
            'expediente' => 'TRM-' . str_pad((string) $traId, 5, '0', STR_PAD_LEFT),
            'comentario' => $comentario,
            'objeto' => 'trámite' . ($destino['titulo'] !== '' ? ' «' . $destino['titulo'] . '»' : ''),
            'objetoCorto' => 'Trámite',
            'genero' => 'm',
            'prefijo' => 'Trámites CPL',
            'etiquetaRef' => 'N.° de trámite',
        ];
    }

    /**
     * Si el trámite es una solicitud de colegiatura, anota el cambio de estado en el seguimiento de su expediente
     * (Trazabilidad de expedientes). Nunca lanza: el seguimiento no debe impedir cambiar el estado del trámite.
     */
    public function registrarSeguimiento(int $traId, string $estado, string $comentario): void
    {
        try {
            $destino = $this->repositorio->destinatarioTramite($traId);
            $tcId = $destino['tc_id'] ?? null;

            if ($tcId === null) {
                return;
            }

            $usuario = function_exists('currentUser') ? (currentUser() ?? []) : [];
            $responsable = trim(((string) ($usuario['nombres'] ?? '')) . ' ' . ((string) ($usuario['apellido'] ?? '')));

            $this->repositorio->registrarEtapa(
                $tcId,
                match ($estado) {
                    'Observados' => 'Observado',
                    'En revisión', 'Pendiente' => 'En trámite',
                    default => 'Completado',
                },
                $responsable !== '' ? $responsable : 'Trámites',
                $comentario !== '' ? $comentario : 'Estado del trámite: ' . $estado,
                isset($usuario['id']) ? (int) $usuario['id'] : null
            );
        } catch (\Throwable $e) {
            error_log('[Seguimiento] No se pudo registrar la etapa del trámite ' . $traId . ': ' . $e->getMessage());
        }
    }

    /** Prepara el aviso de un ticket; null si ese estado no se notifica o no hay correo. @return array<string,mixed>|null */
    public function prepararTicket(int $ticId, string $estado, string $comentario): ?array
    {
        $evento = $this->evento($estado);
        $destino = $evento === null ? null : $this->seguro(fn () => $this->repositorio->destinatarioTicket($ticId));

        if ($destino === null) {
            return null;
        }

        return [
            'evento' => $evento,
            'para' => $destino['correo'],
            'nombre' => $destino['nombre'],
            'expediente' => $destino['codigo'] !== '' ? $destino['codigo'] : 'TIC-' . str_pad((string) $ticId, 5, '0', STR_PAD_LEFT),
            'comentario' => $comentario,
            'objeto' => 'ticket de soporte',
            'objetoCorto' => 'Ticket',
            'genero' => 'm',
            'prefijo' => 'Soporte CPL',
            'etiquetaRef' => 'Código del ticket',
        ];
    }

    /** Envía el aviso ya preparado (se llama después de responderle al navegador). @param array<string,mixed>|null $aviso */
    public function enviar(?array $aviso): void
    {
        if (empty($aviso)) {
            return;
        }

        try {
            require_once PROJECT_ROOT . '/core/lib/ColegiaturaMailer.php';
            \ColegiaturaMailer::notificar($aviso);
        } catch (\Throwable $e) {
            error_log('[Notificador] No se pudo enviar el correo: ' . $e->getMessage());
        }
    }

    private function evento(string $estado): ?string
    {
        require_once PROJECT_ROOT . '/core/lib/ColegiaturaMailer.php';

        return \ColegiaturaMailer::eventoPorEstado($estado);
    }

    /** @template T @param callable():T $accion @return T|null */
    private function seguro(callable $accion): mixed
    {
        try {
            return $accion();
        } catch (\Throwable $e) {
            error_log('[Notificador] ' . $e->getMessage());

            return null;
        }
    }
}
