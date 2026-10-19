<?php
// /core/lib/CorreoCola.php
//
// Registro y reintento de correos. Envuelve a Mailer: cada envio queda anotado en la tabla
// correo_cola (estado Enviado / Sin configurar / Fallido). Un correo que falla guarda su contenido y se
// reintenta (hasta 5 veces) en el siguiente envio o desde core/procesar_correos.php (programable con cron).
// Un fallo del correo o de la tabla NUNCA debe romper el tramite que lo origino: todo se atrapa aqui.

require_once __DIR__ . '/Mailer.php';

// Si el PHP del hosting no tiene mbstring, se usan los sustitutos del intranet (ver mbstring_fallback.php).
$__mbFallback = dirname(__DIR__, 2) . '/portal-intranet/src/Support/mbstring_fallback.php';
if (is_file($__mbFallback)) {
    require_once $__mbFallback;
}
unset($__mbFallback);

final class CorreoCola
{
    private const MAX_INTENTOS = 5;
    private const ESPERA_REINTENTO_MIN = 10;

    /**
     * @param array<int,string> $adjuntos
     * @param array<int,array{cid:string,path:string}> $imagenesInline
     * @return array{ok:bool, modo:string, error:string}
     */
    public static function enviar(string $para, string $asunto, string $html, array $adjuntos = [], array $imagenesInline = [], string $referencia = ''): array
    {
        $resultado = Mailer::enviar($para, $asunto, $html, $adjuntos, $imagenesInline);

        $estado = !$resultado['ok'] ? 'Fallido' : ($resultado['modo'] === 'smtp' ? 'Enviado' : 'Sin configurar');

        self::anotar($para, $asunto, $referencia, $estado, $resultado['error'], $estado === 'Fallido' ? [$html, $adjuntos, $imagenesInline] : null);

        // Aprovecha el envio para reintentar lo que quedo pendiente de antes.
        if ($estado === 'Enviado') {
            self::reintentar(3);
        }

        return $resultado;
    }

    /** Reintenta correos fallidos con menos de 5 intentos y mas de 10 minutos desde el ultimo. Devuelve cuantos se enviaron. */
    public static function reintentar(int $limite = 20): int
    {
        $enviados = 0;

        try {
            $pdo = self::conexion();
            $stmt = $pdo->prepare(
                "SELECT cor_id, cor_para, cor_asunto, cor_contenido FROM correo_cola
                  WHERE cor_estado = 'Fallido' AND cor_intentos < ? AND cor_contenido IS NOT NULL
                    AND cor_ultimo_intento < (NOW() - INTERVAL " . self::ESPERA_REINTENTO_MIN . " MINUTE)
                  ORDER BY cor_id LIMIT " . max(1, $limite)
            );
            $stmt->execute([self::MAX_INTENTOS]);

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $datos = json_decode((string) $fila['cor_contenido'], true);
                if (!is_array($datos)) {
                    continue;
                }

                $r = Mailer::enviar((string) $fila['cor_para'], (string) $fila['cor_asunto'], (string) ($datos['html'] ?? ''), (array) ($datos['adjuntos'] ?? []), (array) ($datos['inline'] ?? []));
                $ok = $r['ok'] && $r['modo'] === 'smtp';

                $pdo->prepare(
                    "UPDATE correo_cola SET cor_intentos = cor_intentos + 1, cor_ultimo_intento = NOW(), cor_error = ?,
                            cor_estado = ?, cor_contenido = ? WHERE cor_id = ?"
                )->execute([$ok ? null : mb_substr($r['error'], 0, 250), $ok ? 'Enviado' : 'Fallido', $ok ? null : $fila['cor_contenido'], $fila['cor_id']]);

                $enviados += $ok ? 1 : 0;
            }
        } catch (\Throwable $e) {
            error_log('[CorreoCola] reintentar: ' . $e->getMessage());
        }

        return $enviados;
    }

    /** @param array{0:string,1:array<int,string>,2:array<int,array<string,string>>}|null $contenido */
    private static function anotar(string $para, string $asunto, string $referencia, string $estado, string $error, ?array $contenido): void
    {
        try {
            $json = $contenido === null ? null : json_encode(['html' => $contenido[0], 'adjuntos' => $contenido[1], 'inline' => $contenido[2]], JSON_UNESCAPED_UNICODE);

            self::conexion()->prepare(
                'INSERT INTO correo_cola (cor_para, cor_asunto, cor_referencia, cor_estado, cor_intentos, cor_error, cor_contenido, cor_fecha, cor_ultimo_intento)
                 VALUES (?, ?, ?, ?, 1, ?, ?, NOW(), NOW())'
            )->execute([mb_substr($para, 0, 190), mb_substr($asunto, 0, 250), mb_substr($referencia, 0, 60), $estado, $error !== '' ? mb_substr($error, 0, 250) : null, $json]);
        } catch (\Throwable $e) {
            // Tabla aun no creada (migracion pendiente) o BD no disponible: el correo ya se envio/registro en log.
            error_log('[CorreoCola] no se pudo anotar el correo: ' . $e->getMessage());
        }
    }

    private static function conexion(): PDO
    {
        if (!class_exists('DB')) {
            require_once dirname(__DIR__) . '/db.php';
        }

        return \DB::connect();
    }
}
