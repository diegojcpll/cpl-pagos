<?php
// /core/lib/ColegiaturaMailer.php
//
// Construye y envia los correos de seguimiento de los tramites: colegiatura (formulario publico y Mesa de
// Partes), solicitudes de Mesa de Partes, tramites y tickets de soporte. Un solo diseño (logo y colores del
// CPL) y un solo lugar para los textos. El envio real lo hace CorreoCola -> Mailer (PHPMailer).

require_once __DIR__ . '/CorreoCola.php';

// Si el PHP del hosting no tiene mbstring, se usan los sustitutos del intranet (ver mbstring_fallback.php).
$__mbFallback = dirname(__DIR__, 2) . '/portal-intranet/src/Support/mbstring_fallback.php';
if (is_file($__mbFallback)) {
    require_once $__mbFallback;
}
unset($__mbFallback);

final class ColegiaturaMailer
{
    // evento => [participio o frase del titulo, color, texto explicativo]. {obj} = «solicitud de colegiatura»,
    // «trámite»...; {o} = «a» u «o» segun el genero del objeto.
    private const EVENTOS = [
        'confirmacion' => ['recibid{o}', '#2563EB', 'Hemos recibido tu {obj}. Queda registrad{o} y pronto iniciará su revisión.'],
        'en_revision'  => ['en revisión', '#0EA5E9', 'Tu {obj} está siendo revisad{o} por el área correspondiente.'],
        'comentario'   => ['comentario', '#D97706', 'Se ha registrado una observación o comentario en tu {obj}. Revisa el detalle a continuación.'],
        'aceptado'     => ['aceptad{o}', '#16A34A', 'Tu {obj} ha sido aceptad{o}. Te contactaremos con los siguientes pasos.'],
        'enviado'      => ['derivad{o}', '#7C3AED', 'Tu {obj} ha sido derivad{o} al área correspondiente para continuar el trámite.'],
        'rechazado'    => ['rechazad{o}', '#DC2626', 'Lamentamos informarte que tu {obj} ha sido rechazad{o}. Revisa el motivo a continuación.'],
    ];

    /** N.° de expediente de un tramite de colegiatura (unico lugar donde se arma). */
    public static function numeroExpediente(int $tcId): string
    {
        return 'CPL-' . date('Y') . '-' . str_pad((string) $tcId, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Mapea un estado (de Mesa de partes, trámites o tickets) a un evento de correo.
     * Devuelve null si el estado no debe notificarse.
     */
    public static function eventoPorEstado(string $estado): ?string
    {
        return match (mb_strtolower(trim($estado), 'UTF-8')) {
            'en revision', 'en revisión', 'en_revision' => 'en_revision',
            'observado', 'observados'                    => 'comentario',
            'aceptado', 'aprobados', 'aprobado'          => 'aceptado',
            'derivado'                                   => 'enviado',
            'rechazado', 'rechazados'                    => 'rechazado',
            default                                      => null,
        };
    }

    /**
     * Envia un correo de seguimiento.
     *
     * @param array{
     *   evento:string, para:string, nombre?:string, expediente?:string, comentario?:string,
     *   adjuntos?:array<int,string>, objeto?:string, objetoCorto?:string, genero?:string,
     *   prefijo?:string, etiquetaRef?:string
     * } $datos  Por defecto el texto habla de una «solicitud de colegiatura». Para otros tramites:
     *   objeto = «trámite», objetoCorto = «Trámite», genero = «m», prefijo = «Trámites CPL», etiquetaRef = «Código».
     * @return array{ok:bool, modo:string, error:string}
     */
    public static function notificar(array $datos): array
    {
        $evento = (string) ($datos['evento'] ?? '');
        if (!isset(self::EVENTOS[$evento])) {
            return ['ok' => false, 'modo' => 'log', 'error' => 'Evento desconocido: ' . $evento];
        }

        [$frase, $color, $explicacion] = self::EVENTOS[$evento];

        $objeto = trim((string) ($datos['objeto'] ?? 'solicitud de colegiatura'));
        $objetoCorto = trim((string) ($datos['objetoCorto'] ?? 'Solicitud'));
        $o = (($datos['genero'] ?? 'f') === 'm') ? 'o' : 'a';
        $prefijo = trim((string) ($datos['prefijo'] ?? 'Colegiatura CPL'));
        $etiquetaRef = trim((string) ($datos['etiquetaRef'] ?? 'N.° de expediente'));

        $reemplazar = static fn(string $t): string => str_replace(['{obj}', '{o}'], [$objeto, $o], $t);
        $explicacion = $reemplazar($explicacion);
        $titulo = $evento === 'comentario'
            ? 'Nuevo comentario en tu ' . mb_strtolower($objetoCorto, 'UTF-8')
            : $objetoCorto . ' ' . $reemplazar($frase);

        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $expediente = trim((string) ($datos['expediente'] ?? ''));
        $comentario = trim((string) ($datos['comentario'] ?? ''));
        $adjuntos = is_array($datos['adjuntos'] ?? null) ? $datos['adjuntos'] : [];

        $asunto = $prefijo . ' - ' . $titulo . ($expediente !== '' ? ' (' . $expediente . ')' : '');

        // Logo institucional embebido (cid:cpllogo) para que se vea en el correo.
        $logo = self::logoPath();
        $tieneLogo = $logo !== null;
        $imagenesInline = $tieneLogo ? [['cid' => 'cpllogo', 'path' => $logo]] : [];

        // Boton opcional (por ejemplo «Volver a subir el documento»). Solo se acepta un enlace http(s).
        $enlaceUrl = trim((string) ($datos['enlace_url'] ?? ''));
        $enlaceTexto = trim((string) ($datos['enlace_texto'] ?? ''));
        if (!preg_match('#^https?://#i', $enlaceUrl)) {
            $enlaceUrl = '';
        }

        $html = self::plantilla($titulo, $color, $explicacion, $nombre, $expediente, $comentario, $tieneLogo, $etiquetaRef, $enlaceUrl, $enlaceTexto);

        return CorreoCola::enviar((string) ($datos['para'] ?? ''), $asunto, $html, $adjuntos, $imagenesInline, $prefijo . ' ' . $expediente);
    }

    /**
     * Aviso que no es un cambio de estado de trámite (pago registrado, recordatorio, aviso de seguridad...), con el mismo diseño.
     *
     * @param array{
     *   para:string, titulo:string, texto:string, color?:string, nombre?:string, referencia?:string, etiqueta_ref?:string,
     *   detalle?:string, etiqueta_detalle?:string, prefijo?:string, enlace_url?:string, enlace_texto?:string, referencia_cola?:string
     * } $d
     * @return array{ok:bool, modo:string, error:string}
     */
    public static function aviso(array $d): array
    {
        $titulo = trim((string) ($d['titulo'] ?? 'Aviso'));
        $prefijo = trim((string) ($d['prefijo'] ?? 'CPL'));
        $referencia = trim((string) ($d['referencia'] ?? ''));
        $enlaceUrl = trim((string) ($d['enlace_url'] ?? ''));
        $logo = self::logoPath();

        $html = self::plantilla(
            $titulo,
            (string) ($d['color'] ?? '#2563EB'),
            trim((string) ($d['texto'] ?? '')),
            trim((string) ($d['nombre'] ?? '')),
            $referencia,
            trim((string) ($d['detalle'] ?? '')),
            $logo !== null,
            trim((string) ($d['etiqueta_ref'] ?? 'Referencia')),
            preg_match('#^https?://#i', $enlaceUrl) ? $enlaceUrl : '',
            trim((string) ($d['enlace_texto'] ?? '')),
            trim((string) ($d['etiqueta_detalle'] ?? 'Detalle'))
        );

        return CorreoCola::enviar(
            (string) ($d['para'] ?? ''),
            $prefijo . ' - ' . $titulo . ($referencia !== '' ? ' (' . $referencia . ')' : ''),
            $html,
            [],
            $logo !== null ? [['cid' => 'cpllogo', 'path' => $logo]] : [],
            (string) ($d['referencia_cola'] ?? ($prefijo . ' ' . $referencia))
        );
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

    private static function plantilla(string $titulo, string $color, string $explicacion, string $nombre, string $expediente, string $comentario, bool $tieneLogo, string $etiquetaRef, string $enlaceUrl = '', string $enlaceTexto = '', string $etiquetaDetalle = 'Observación / comentario'): string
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
              . '<p style="margin:0 0 4px;color:#64748B;font-size:12px;text-transform:uppercase;letter-spacing:.5px;">' . $e($etiquetaRef) . '</p>'
              . '<p style="margin:0;font-size:20px;font-weight:700;color:' . self::CPL_ROJO . ';letter-spacing:1px;font-family:\'Courier New\',monospace;">' . $e($expediente) . '</p>'
              . '</td></tr></table>'
            : '';

        $bloqueComentario = $comentario !== ''
            ? '<div style="margin:18px 0;padding:14px 16px;background:#FFFBEB;border-left:4px solid ' . self::CPL_ORO . ';border-radius:6px;">'
              . '<p style="margin:0 0 4px;font-size:12px;font-weight:700;color:#92400E;text-transform:uppercase;letter-spacing:.5px;">' . $e($etiquetaDetalle) . '</p>'
              . '<p style="margin:0;font-size:14px;color:#334155;line-height:1.5;">' . nl2br($e($comentario)) . '</p>'
              . '</div>'
            : '';

        $bloqueEnlace = $enlaceUrl !== ''
            ? '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 18px;"><tr><td style="background:' . self::CPL_ROJO . ';border-radius:8px;">'
              . '<a href="' . $e($enlaceUrl) . '" style="display:inline-block;padding:12px 22px;color:#FFFFFF;font-size:14px;font-weight:700;text-decoration:none;">' . $e($enlaceTexto !== '' ? $enlaceTexto : 'Abrir') . '</a>'
              . '</td></tr></table>'
              . '<p style="margin:0 0 18px;font-size:12px;color:#64748B;line-height:1.5;">Si el botón no funciona, copia y pega este enlace en tu navegador:<br><span style="word-break:break-all;">' . $e($enlaceUrl) . '</span></p>'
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
            . '<p style="margin:4px 0 0;color:' . self::CPL_ORO . ';font-size:12px;letter-spacing:.5px;text-transform:uppercase;">Sistema de trámites</p>'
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
            . $bloqueEnlace
            . '<p style="margin:18px 0 0;font-size:13px;color:#64748B;line-height:1.6;">Puedes hacer seguimiento con este correo. Si tienes alguna duda, escribe a <a href="mailto:' . self::CPL_EMAIL . '" style="color:' . self::CPL_ROJO . ';text-decoration:none;font-weight:600;">' . self::CPL_EMAIL . '</a>.</p>'
            . '</td></tr>'
            // Pie gris institucional
            . '<tr><td style="background:' . self::CPL_GRIS . ';padding:18px 24px;">'
            . '<p style="margin:0 0 4px;color:#FFFFFF;font-size:13px;font-weight:700;">Colegio de Periodistas de Lambayeque</p>'
            . '<p style="margin:0 0 2px;color:#D1D5DB;font-size:12px;">Atención: ' . self::CPL_HORARIO . '</p>'
            . '<p style="margin:0;color:#D1D5DB;font-size:12px;">Correo: <a href="mailto:' . self::CPL_EMAIL . '" style="color:' . self::CPL_ORO . ';text-decoration:none;">' . self::CPL_EMAIL . '</a></p>'
            . '<p style="margin:10px 0 0;color:#9CA3AF;font-size:11px;">Este es un mensaje automático del sistema de trámites. Por favor, no compartas este correo.</p>'
            . '</td></tr>'
            . '</table>'
            . '<p style="text-align:center;color:#94A3B8;font-size:11px;margin:16px 0 0;">&copy; ' . date('Y') . ' Colegio de Periodistas de Lambayeque</p>'
            . '</div></body></html>';
    }
}
