<?php
// /core/lib/Mailer.php
//
// Envio de correo con PHPMailer (vendor/phpmailer/phpmailer). Lee la
// configuracion de las variables MAIL_* del .env:
//   MAIL_HOST, MAIL_PORT, MAIL_SECURE (ssl | tls | none), MAIL_USER, MAIL_PASS,
//   MAIL_FROM, MAIL_FROM_NAME y, opcional, MAIL_VERIFY_TLS (0 = no verificar
//   el certificado; solo para un hosting con certificado desajustado).
//
// Si el SMTP no esta configurado o el envio falla, NO rompe el flujo: guarda el
// correo como .eml.txt en storage/mail/ (modo "log") para revisar que se habria
// enviado. El resto del sistema se puede probar sin credenciales reales.

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

$__phpmailerDir = dirname(__DIR__, 2) . '/vendor/phpmailer/phpmailer';
require_once $__phpmailerDir . '/src/Exception.php';
require_once $__phpmailerDir . '/src/PHPMailer.php';
require_once $__phpmailerDir . '/src/SMTP.php';
unset($__phpmailerDir);

final class Mailer
{
    /**
     * Envia (o registra en log) un correo.
     *
     * @param string               $para           Destinatario
     * @param string               $asunto         Asunto
     * @param string               $cuerpoHtml     Cuerpo en HTML
     * @param array<int,string>    $adjuntos       Rutas FISICAS absolutas de archivos a adjuntar
     * @param array<int,array{cid:string,path:string}> $imagenesInline Imagenes embebidas (se referencian con cid:<cid> en el HTML)
     * @return array{ok:bool, modo:string, error:string} modo: 'smtp' | 'log'
     */
    public static function enviar(string $para, string $asunto, string $cuerpoHtml, array $adjuntos = [], array $imagenesInline = []): array
    {
        $cfg = self::config();
        $para = trim($para);

        if ($para === '' || !filter_var($para, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'modo' => 'log', 'error' => 'Destinatario invalido: ' . $para];
        }

        // Sin configuracion SMTP: modo desarrollo, el correo queda en storage/mail/.
        if ($cfg['host'] === '' || $cfg['user'] === '' || $cfg['pass'] === '') {
            self::registrarEnLog($para, $asunto, $cuerpoHtml, $adjuntos, 'SMTP no configurado (.env MAIL_*)');
            return ['ok' => true, 'modo' => 'log', 'error' => ''];
        }

        try {
            self::enviarPorSmtp($cfg, $para, $asunto, $cuerpoHtml, $adjuntos, $imagenesInline);
            return ['ok' => true, 'modo' => 'smtp', 'error' => ''];
        } catch (\Throwable $e) {
            // Fallo el envio (credenciales, puerto bloqueado...): queda constancia
            // en el log y se informa, pero no se rompe el tramite.
            self::registrarEnLog($para, $asunto, $cuerpoHtml, $adjuntos, 'Fallo SMTP: ' . $e->getMessage());
            error_log('[Mailer] Fallo el envio SMTP a ' . $para . ': ' . $e->getMessage());
            return ['ok' => false, 'modo' => 'log', 'error' => $e->getMessage()];
        }
    }

    /** @return array{host:string,port:int,secure:string,user:string,pass:string,from:string,from_name:string,verify_tls:bool} */
    private static function config(): array
    {
        $get = static fn(string $k, string $def = ''): string => trim((string) ($_ENV[$k] ?? getenv($k) ?: $def));

        $user = $get('MAIL_USER');

        return [
            'host'       => $get('MAIL_HOST'),
            'port'       => (int) ($get('MAIL_PORT', '465') ?: 465),
            'secure'     => strtolower($get('MAIL_SECURE', 'ssl')), // ssl | tls | none
            'user'       => $user,
            'pass'       => $get('MAIL_PASS'),
            'from'       => $get('MAIL_FROM', $user),
            'from_name'  => $get('MAIL_FROM_NAME', 'Colegio de Periodistas de Lambayeque'),
            'verify_tls' => $get('MAIL_VERIFY_TLS', '1') !== '0',
        ];
    }

    /**
     * @param array<string,mixed> $cfg
     * @param array<int,string>   $adjuntos
     * @param array<int,array{cid:string,path:string}> $imagenesInline
     * @throws MailException
     */
    private static function enviarPorSmtp(array $cfg, string $para, string $asunto, string $cuerpoHtml, array $adjuntos, array $imagenesInline): void
    {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->setLanguage('es', dirname(__DIR__, 2) . '/vendor/phpmailer/phpmailer/language/');

        $mail->isSMTP();
        $mail->Host = (string) $cfg['host'];
        $mail->Port = (int) $cfg['port'];
        $mail->SMTPAuth = true;
        $mail->Username = (string) $cfg['user'];
        $mail->Password = (string) $cfg['pass'];
        $mail->Timeout = 20;

        if ($cfg['secure'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($cfg['secure'] === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        // Por defecto se verifica el certificado del servidor (PHPMailer lo hace solo).
        if (!$cfg['verify_tls']) {
            $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        }

        $mail->setFrom((string) $cfg['from'], (string) $cfg['from_name']);
        $mail->addAddress($para);

        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $cuerpoHtml;
        $mail->AltBody = trim(preg_replace('/[ \t]+/', ' ', strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $cuerpoHtml))));

        foreach ($imagenesInline as $img) {
            $cid = (string) ($img['cid'] ?? '');
            $ruta = (string) ($img['path'] ?? '');
            if ($cid !== '' && is_file($ruta) && is_readable($ruta)) {
                $mail->addEmbeddedImage($ruta, $cid, basename($ruta));
            }
        }

        foreach ($adjuntos as $ruta) {
            if (is_string($ruta) && is_file($ruta) && is_readable($ruta)) {
                $mail->addAttachment($ruta, basename($ruta));
            }
        }

        $mail->send();
    }

    /** @param array<int,string> $adjuntos */
    private static function registrarEnLog(string $para, string $asunto, string $cuerpoHtml, array $adjuntos, string $motivo): void
    {
        $dir = dirname(__DIR__, 2) . '/storage/mail';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            error_log('[Mailer] No se pudo escribir el log de correo en ' . $dir);
            return;
        }

        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\n");
        }

        $listaAdjuntos = array_values(array_filter($adjuntos, static fn($r) => is_string($r) && is_file($r)));
        $nombreArchivo = date('Ymd_His') . '_' . substr(md5($para . $asunto . microtime()), 0, 8) . '.eml.txt';

        $contenido = "=== CORREO (modo log, NO enviado) ===\n"
            . 'Motivo: ' . $motivo . "\n"
            . 'Fecha:  ' . date('Y-m-d H:i:s') . "\n"
            . 'Para:   ' . $para . "\n"
            . 'Asunto: ' . $asunto . "\n"
            . 'Adjuntos (' . count($listaAdjuntos) . "):\n"
            . (empty($listaAdjuntos) ? "  (ninguno)\n" : implode("\n", array_map(static fn($r) => '  - ' . $r, $listaAdjuntos)) . "\n")
            . "--- Cuerpo HTML ---\n"
            . $cuerpoHtml . "\n";

        @file_put_contents($dir . '/' . $nombreArchivo, $contenido);
    }
}
