<?php
// /core/lib/ColegiaturaMailer.php
//
// Construye y envia los correos de seguimiento del tramite de Colegiatura.
// Se usa tanto desde el formulario publico (confirmacion) como desde Mesa de
// Partes de la intranet (cambios de estado). Delega el envio real en Mailer.

require_once __DIR__ . '/Mailer.php';

final class ColegiaturaMailer
{
    // evento => [titulo visible, color, texto explicativo]
    private const EVENTOS = [
        'confirmacion' => ['Solicitud recibida', '#2563EB', 'Hemos recibido tu solicitud de colegiatura. Queda registrada en nuestra Mesa de Partes y pronto iniciara su revision.'],
        'en_revision'  => ['Solicitud en revision', '#0EA5E9', 'Tu solicitud de colegiatura esta siendo revisada por el area correspondiente.'],
        'comentario'   => ['Nuevo comentario en tu solicitud', '#D97706', 'Se ha registrado una observacion o comentario en tu solicitud de colegiatura. Revisa el detalle a continuacion.'],
        'aceptado'     => ['Solicitud aceptada', '#16A34A', 'Tu solicitud de colegiatura ha sido aceptada. Te contactaremos con los siguientes pasos.'],
        'enviado'      => ['Solicitud derivada', '#7C3AED', 'Tu solicitud de colegiatura ha sido enviada/derivada al area correspondiente para continuar el tramite.'],
        'rechazado'    => ['Solicitud rechazada', '#DC2626', 'Lamentamos informarte que tu solicitud de colegiatura ha sido rechazada. Revisa el motivo a continuacion.'],
    ];

    /** N.° de expediente de un tramite de colegiatura (unico lugar donde se arma). */
    public static function numeroExpediente(int $tcId): string
    {
        return 'CPL-' . date('Y') . '-' . str_pad((string) $tcId, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Mapea un estado de mesa de partes a un evento de correo.
     * Devuelve null si el estado no debe notificarse.
     */
    public static function eventoPorEstado(string $estado): ?string
    {
        return match (mb_strtolower(trim($estado), 'UTF-8')) {
            'en revision', 'en revisión', 'en_revision' => 'en_revision',
            'observado'                                  => 'comentario',
            'aceptado'                                   => 'aceptado',
            'derivado'                                   => 'enviado',
            'rechazado'                                  => 'rechazado',
            default                                      => null,
        };
    }

    /**
     * Envia un correo de seguimiento.
     *
     * @param array{
     *   evento:string, para:string, nombre?:string, expediente?:string,
     *   comentario?:string, adjuntos?:array<int,string>
     * } $datos
     * @return array{ok:bool, modo:string, error:string}
     */
    public static function notificar(array $datos): array
    {
        $evento = (string) ($datos['evento'] ?? '');
        if (!isset(self::EVENTOS[$evento])) {
            return ['ok' => false, 'modo' => 'log', 'error' => 'Evento desconocido: ' . $evento];
        }

        [$titulo, $color, $explicacion] = self::EVENTOS[$evento];

        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $expediente = trim((string) ($datos['expediente'] ?? ''));
        $comentario = trim((string) ($datos['comentario'] ?? ''));
        $adjuntos = is_array($datos['adjuntos'] ?? null) ? $datos['adjuntos'] : [];

        $asunto = 'Colegiatura CPL - ' . $titulo . ($expediente !== '' ? ' (' . $expediente . ')' : '');

        // Logo institucional embebido (cid:cpllogo) para que se vea en el correo.
        $logo = self::logoPath();
        $tieneLogo = $logo !== null;
        $imagenesInline = $tieneLogo ? [['cid' => 'cpllogo', 'path' => $logo]] : [];

        $html = self::plantilla($titulo, $color, $explicacion, $nombre, $expediente, $comentario, $tieneLogo);

        return Mailer::enviar((string) ($datos['para'] ?? ''), $asunto, $html, $adjuntos, $imagenesInline);
    }

    /** Ruta fisica del logo del CPL, o null si no existe. */
    private static function logoPath(): ?string
    {
        $raiz = dirname(__DIR__, 2); // core/lib -> raiz del proyecto
        foreach (['/assets/img/logo-cpl.png', '/assets/img/logo-rojo.png', '/favicon.png'] as $rel) {
            if (is_file($raiz . $rel)) {
                return $raiz . $rel;
            }
        }
        return null;
    }

    // Colores institucionales del CPL (tabla CDL_COLORES).
    private const CPL_ROJO = '#B80201';
    private const CPL_GRIS = '#4C4C4C';
    private const CPL_ORO  = '#FFBB00';
    private const CPL_EMAIL = 'colegioperiodistaslambayeque@gmail.com';
    private const CPL_HORARIO = 'Lunes a viernes, 9:00 a.m. a 6:00 p.m.';

    private static function plantilla(string $titulo, string $color, string $explicacion, string $nombre, string $expediente, string $comentario, bool $tieneLogo): string
    {
        $e = static fn(string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
        $saludo = $nombre !== '' ? 'Hola ' . $e($nombre) . ',' : 'Hola,';

        // Membrete: logo del CPL sobre fondo blanco + nombre de la institucion.
        $logoCell = $tieneLogo
            ? '<td width="64" style="vertical-align:middle;padding-right:14px;">'
              . '<div style="width:60px;height:60px;background:#FFFFFF;border-radius:50%;text-align:center;line-height:60px;">'
              . '<img src="cid:cpllogo" width="46" height="46" alt="CPL" style="vertical-align:middle;border:0;" />'
              . '</div></td>'
            : '';

        $bloqueExpediente = $expediente !== ''
            ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">'
              . '<tr><td style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;padding:14px 16px;">'
              . '<p style="margin:0 0 4px;color:#64748B;font-size:12px;text-transform:uppercase;letter-spacing:.5px;">N.&deg; de expediente</p>'
              . '<p style="margin:0;font-size:20px;font-weight:700;color:' . self::CPL_ROJO . ';letter-spacing:1px;font-family:\'Courier New\',monospace;">' . $e($expediente) . '</p>'
              . '</td></tr></table>'
            : '';

        $bloqueComentario = $comentario !== ''
            ? '<div style="margin:18px 0;padding:14px 16px;background:#FFFBEB;border-left:4px solid ' . self::CPL_ORO . ';border-radius:6px;">'
              . '<p style="margin:0 0 4px;font-size:12px;font-weight:700;color:#92400E;text-transform:uppercase;letter-spacing:.5px;">Observacion / comentario</p>'
              . '<p style="margin:0;font-size:14px;color:#334155;line-height:1.5;">' . nl2br($e($comentario)) . '</p>'
              . '</div>'
            : '';

        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="margin:0;padding:0;background:#EEF1F4;">'
            . '<div style="max-width:600px;margin:0 auto;padding:24px 16px;font-family:Arial,Helvetica,sans-serif;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFFFFF;border-radius:14px;overflow:hidden;box-shadow:0 6px 20px rgba(15,23,42,.08);">'
            // Membrete rojo institucional
            . '<tr><td style="background:' . self::CPL_ROJO . ';padding:20px 24px;">'
            . '<table role="presentation" cellpadding="0" cellspacing="0"><tr>'
            . $logoCell
            . '<td style="vertical-align:middle;">'
            . '<p style="margin:0;color:#FFFFFF;font-size:16px;font-weight:700;line-height:1.25;">Colegio de Periodistas<br>de Lambayeque</p>'
            . '<p style="margin:4px 0 0;color:' . self::CPL_ORO . ';font-size:12px;letter-spacing:.5px;text-transform:uppercase;">Sistema de tramites</p>'
            . '</td></tr></table>'
            . '</td></tr>'
            // Franja dorada
            . '<tr><td style="height:4px;background:' . self::CPL_ORO . ';font-size:0;line-height:0;">&nbsp;</td></tr>'
            // Titulo del estado (color del evento)
            . '<tr><td style="padding:22px 24px 0;">'
            . '<span style="display:inline-block;background:' . $color . ';color:#FFFFFF;font-size:13px;font-weight:700;padding:6px 14px;border-radius:999px;">' . $e($titulo) . '</span>'
            . '</td></tr>'
            // Cuerpo
            . '<tr><td style="padding:18px 24px 24px;">'
            . '<p style="margin:0 0 14px;font-size:15px;color:#0F172A;">' . $saludo . '</p>'
            . '<p style="margin:0 0 18px;font-size:14px;color:#334155;line-height:1.6;">' . $e($explicacion) . '</p>'
            . $bloqueExpediente
            . $bloqueComentario
            . '<p style="margin:18px 0 0;font-size:13px;color:#64748B;line-height:1.6;">Puedes hacer seguimiento de tu tramite con este correo. Si tienes alguna duda, responde a este mensaje o escribe a <a href="mailto:' . self::CPL_EMAIL . '" style="color:' . self::CPL_ROJO . ';text-decoration:none;font-weight:600;">' . self::CPL_EMAIL . '</a>.</p>'
            . '</td></tr>'
            // Pie gris institucional
            . '<tr><td style="background:' . self::CPL_GRIS . ';padding:18px 24px;">'
            . '<p style="margin:0 0 4px;color:#FFFFFF;font-size:13px;font-weight:700;">Colegio de Periodistas de Lambayeque</p>'
            . '<p style="margin:0 0 2px;color:#D1D5DB;font-size:12px;">Atencion: ' . self::CPL_HORARIO . '</p>'
            . '<p style="margin:0;color:#D1D5DB;font-size:12px;">Correo: <a href="mailto:' . self::CPL_EMAIL . '" style="color:' . self::CPL_ORO . ';text-decoration:none;">' . self::CPL_EMAIL . '</a></p>'
            . '<p style="margin:10px 0 0;color:#9CA3AF;font-size:11px;">Este es un mensaje automatico del sistema de tramites. Por favor, no compartas este correo.</p>'
            . '</td></tr>'
            . '</table>'
            . '<p style="text-align:center;color:#94A3B8;font-size:11px;margin:16px 0 0;">&copy; ' . date('Y') . ' Colegio de Periodistas de Lambayeque</p>'
            . '</div></body></html>';
    }
}
