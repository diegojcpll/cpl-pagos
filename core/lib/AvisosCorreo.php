<?php
// /core/lib/AvisosCorreo.php
//
// Avisos por correo que no son un cambio de estado de un trámite (esos ya los envía NotificadorEstadoService):
//   - pago registrado (al registrar un pago en Pagos, en caja o al aceptar un voucher),
//   - constancia lista (al emitirla en oficina),
//   - deudas por vencer (recordatorio diario, una sola vez por deuda),
//   - cambio de correo (aviso de seguridad al correo ANTERIOR, por si alguien ajeno lo cambió).
// Usan el mismo diseño institucional y la misma cola de correo que el resto (ColegiaturaMailer -> CorreoCola). Nunca lanzan:
// un fallo del correo jamás debe impedir el pago, la constancia o el cambio que lo originó. Los envíos van al final de la
// petición para no hacer esperar a quien está usando la pantalla.

require_once __DIR__ . '/ColegiaturaMailer.php';

final class AvisosCorreo
{
    private const DIAS_RECORDATORIO = 3;
    private const MAX_DEUDAS_POR_CORREO = 8;

    /** Ejecuta $tarea cuando la petición ya respondió (si el servidor lo permite). Nunca lanza. */
    public static function diferir(callable $tarea): void
    {
        register_shutdown_function(static function () use ($tarea): void {
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }

            try {
                $tarea();
            } catch (\Throwable $e) {
                error_log('[Avisos correo] ' . $e->getMessage());
            }
        });
    }

    /** @return array{correo:string,nombre:string}|null persona con un correo válido */
    public static function destinatario(PDO $pdo, int $perId): ?array
    {
        $stmt = $pdo->prepare('SELECT per_email, per_nombres, per_razon_social FROM PERSONA WHERE per_id = ? LIMIT 1');
        $stmt->execute([$perId]);
        $f = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$f || !filter_var(trim((string) $f['per_email']), FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return ['correo' => trim((string) $f['per_email']), 'nombre' => trim((string) ($f['per_nombres'] ?: $f['per_razon_social']))];
    }

    // ------------------------------------------------------------------ pago registrado

    /**
     * Comprobante simple del pago por correo (no reemplaza al comprobante de pago SUNAT). Antes de enviar verifica que el pago
     * siga vigente: si se extornó o la operación que lo contenía se revirtió, no se avisa.
     *
     * @param array<int,array{descripcion:string,monto:float,saldo:float}> $lineas
     */
    public static function pagoRegistrado(PDO $pdo, int $pagoId, int $perId, float $total, string $fpCodigo, ?string $referencia, array $lineas): void
    {
        self::diferir(static function () use ($pdo, $pagoId, $perId, $total, $fpCodigo, $referencia, $lineas): void {
            $vigente = $pdo->prepare("SELECT 1 FROM PAGO WHERE pago_id = ? AND pago_estado = 'A'");
            $vigente->execute([$pagoId]);
            $destino = $vigente->fetchColumn() ? self::destinatario($pdo, $perId) : null;

            if ($destino === null) {
                return;
            }

            $forma = $pdo->prepare('SELECT fp_nombre FROM FORMA_DE_PAGO WHERE fp_codigo = ?');
            $forma->execute([$fpCodigo]);
            $formaNombre = (string) ($forma->fetchColumn() ?: $fpCodigo);

            $detalle = [];
            foreach ($lineas as $l) {
                $detalle[] = '• ' . $l['descripcion'] . ': S/ ' . number_format($l['monto'], 2)
                    . ($l['saldo'] > 0.004 ? ' (queda por pagar S/ ' . number_format($l['saldo'], 2) . ')' : ' (cancelado)');
            }
            $detalle[] = 'Forma de pago: ' . $formaNombre . ($referencia ? ' · Referencia: ' . $referencia : '');

            ColegiaturaMailer::aviso([
                'para' => $destino['correo'],
                'nombre' => $destino['nombre'],
                'titulo' => 'Pago registrado',
                'color' => '#16A34A',
                'texto' => 'Registramos tu pago de S/ ' . number_format($total, 2) . ' en el Colegio de Periodistas de Lambayeque. Gracias.',
                'referencia' => 'PAGO-' . str_pad((string) $pagoId, 6, '0', STR_PAD_LEFT),
                'etiqueta_ref' => 'N.° de pago',
                'detalle' => implode("\n", $detalle),
                'etiqueta_detalle' => 'Detalle del pago',
                'prefijo' => 'Pagos CPL',
                'referencia_cola' => 'Pago ' . $pagoId,
            ]);
        });
    }

    // ------------------------------------------------------------------ constancia lista

    public static function constanciaLista(PDO $pdo, int $perId, string $tipo, float $cobrado, bool $tienePortal): void
    {
        self::diferir(static function () use ($pdo, $perId, $tipo, $cobrado, $tienePortal): void {
            $destino = self::destinatario($pdo, $perId);

            if ($destino === null) {
                return;
            }

            ColegiaturaMailer::aviso([
                'para' => $destino['correo'],
                'nombre' => $destino['nombre'],
                'titulo' => 'Documento listo: ' . mb_strtolower($tipo, 'UTF-8'),
                'color' => '#16A34A',
                'texto' => $tienePortal
                    ? 'Se emitió tu ' . mb_strtolower($tipo, 'UTF-8') . ' y ya está disponible: puedes descargarlo desde tu portal del colegiado, en la sección de trámites.'
                    : 'Se emitió tu ' . mb_strtolower($tipo, 'UTF-8') . '. Acércate al Colegio para recibirlo o solicita tu acceso al portal del colegiado.',
                'detalle' => $cobrado > 0 ? 'Derecho cobrado: S/ ' . number_format($cobrado, 2) : '',
                'etiqueta_detalle' => 'Detalle',
                'prefijo' => 'Trámites CPL',
                'referencia_cola' => 'Constancia lista',
            ]);
        });
    }

    // ------------------------------------------------------------------ cambio de correo (seguridad)

    /**
     * Avisa al correo ANTERIOR que el correo de la cuenta cambió. Si el cambio no lo hizo la persona, es la alerta que le
     * permite reaccionar. El correo nuevo se muestra enmascarado para no revelarlo si el anterior fuera de otra persona.
     */
    public static function correoCambiado(string $correoAnterior, string $correoNuevo, string $nombre, string $origen): void
    {
        $correoAnterior = trim($correoAnterior);

        if (!filter_var($correoAnterior, FILTER_VALIDATE_EMAIL) || strcasecmp($correoAnterior, trim($correoNuevo)) === 0) {
            return;
        }

        self::diferir(static function () use ($correoAnterior, $correoNuevo, $nombre, $origen): void {
            $porLaPersona = stripos($origen, 'portal del colegiado') !== false;

            ColegiaturaMailer::aviso([
                'para' => $correoAnterior,
                'nombre' => $nombre,
                'titulo' => 'Cambió el correo de tu cuenta',
                'color' => '#DC2626',
                'texto' => 'El correo electrónico asociado a tu cuenta del Colegio de Periodistas de Lambayeque fue cambiado'
                    . ($porLaPersona ? ' desde tu portal del colegiado' : ' por el personal del Colegio') . '. Si fuiste tú, no necesitas hacer nada. '
                    . 'Si NO reconoces este cambio, comunícate de inmediato con el Colegio para proteger tu cuenta.',
                'detalle' => 'Nuevo correo: ' . self::enmascarar($correoNuevo) . "\nFecha: " . date('d/m/Y H:i'),
                'etiqueta_detalle' => 'Detalle del cambio',
                'prefijo' => 'Seguridad CPL',
                'referencia_cola' => 'Cambio de correo',
            ]);
        });
    }

    private static function enmascarar(string $correo): string
    {
        $correo = trim($correo);

        if (!str_contains($correo, '@')) {
            return '(sin correo)';
        }

        [$usuario, $dominio] = explode('@', $correo, 2);

        return mb_substr($usuario, 0, 1) . str_repeat('*', max(2, min(6, mb_strlen($usuario) - 1))) . '@' . $dominio;
    }

    // ------------------------------------------------------------------ deudas por vencer

    /**
     * Recordatorio de las deudas de colegiados que vencen en los próximos días. Una sola vez por deuda (se anota en la cola de
     * correo con la referencia «Recordatorio: id,id»). Un correo por persona, con hasta 8 deudas.
     *
     * @return int correos enviados
     */
    public static function recordatoriosPorVencer(PDO $pdo, int $dias = self::DIAS_RECORDATORIO): int
    {
        $enviados = 0;

        try {
            // Deudas ya recordadas (último mes) -> no se repiten.
            $yaAvisadas = [];
            foreach ($pdo->query("SELECT cor_referencia FROM correo_cola WHERE cor_referencia LIKE 'Recordatorio:%' AND cor_fecha >= (NOW() - INTERVAL 45 DAY)")->fetchAll(PDO::FETCH_COLUMN) as $ref) {
                foreach (explode(',', substr((string) $ref, strlen('Recordatorio:'))) as $id) {
                    $yaAvisadas[(int) $id] = true;
                }
            }

            $stmt = $pdo->prepare(
                "SELECT d.deu_id, d.per_id, COALESCE(NULLIF(d.deu_descripcion, ''), cc.conc_nombre) AS concepto, d.deu_saldo,
                        DATE(d.deu_fecha_vencimiento) AS vence
                   FROM DEUDA d
                   INNER JOIN PERSONA p ON p.per_id = d.per_id
                   INNER JOIN COLEGIADO c ON c.per_id = d.per_id AND c.col_id = (SELECT MIN(c2.col_id) FROM COLEGIADO c2 WHERE c2.per_id = d.per_id)
                   LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
                   LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
                  WHERE d.deu_saldo > 0 AND d.deu_fecha_vencimiento >= CURDATE() AND d.deu_fecha_vencimiento < (CURDATE() + INTERVAL ? DAY)
                    AND p.per_email IS NOT NULL AND p.per_email <> ''
                    AND COALESCE(c.cat_id, 0) <> 3
                    AND (eh.esthab_abreviatura IS NULL OR eh.esthab_abreviatura NOT IN ('RET', 'TRL', 'EXP'))
                  ORDER BY d.per_id, d.deu_fecha_vencimiento, d.deu_id"
            );
            $stmt->execute([max(1, $dias) + 1]);

            $porPersona = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
                if (!isset($yaAvisadas[(int) $f['deu_id']])) {
                    $porPersona[(int) $f['per_id']][] = $f;
                }
            }

            foreach ($porPersona as $perId => $deudas) {
                $destino = self::destinatario($pdo, $perId);

                if ($destino === null) {
                    continue;
                }

                $deudas = array_slice($deudas, 0, self::MAX_DEUDAS_POR_CORREO);
                $total = array_sum(array_map(static fn (array $d): float => (float) $d['deu_saldo'], $deudas));
                $lineas = array_map(static fn (array $d): string => '• ' . $d['concepto'] . ': S/ ' . number_format((float) $d['deu_saldo'], 2) . ' — vence el ' . date('d/m/Y', strtotime((string) $d['vence'])), $deudas);

                $resultado = ColegiaturaMailer::aviso([
                    'para' => $destino['correo'],
                    'nombre' => $destino['nombre'],
                    'titulo' => count($deudas) === 1 ? 'Tienes un pago por vencer' : 'Tienes pagos por vencer',
                    'color' => '#D97706',
                    'texto' => 'Te recordamos que próximamente vence' . (count($deudas) === 1 ? ' un pago pendiente' : 'n tus pagos pendientes') . ' con el Colegio (total S/ ' . number_format($total, 2)
                        . '). Mantenerlos al día conserva tu habilitación. Si ya pagaste, ignora este mensaje.',
                    'detalle' => implode("\n", $lineas),
                    'etiqueta_detalle' => 'Pagos pendientes',
                    'prefijo' => 'Pagos CPL',
                    'referencia_cola' => 'Recordatorio:' . implode(',', array_map(static fn (array $d): int => (int) $d['deu_id'], $deudas)),
                ]);

                $enviados += $resultado['ok'] ? 1 : 0;
            }
        } catch (\Throwable $e) {
            error_log('[Avisos correo] recordatorios: ' . $e->getMessage());
        }

        return $enviados;
    }

    /** Una vez al día. Devuelve cuántos recordatorios se enviaron. */
    public static function corridaDiaria(): int
    {
        $marca = (defined('PROJECT_ROOT') ? PROJECT_ROOT . '/storage' : sys_get_temp_dir()) . '/recordatorios_ultima_corrida.txt';

        try {
            if (is_file($marca) && trim((string) @file_get_contents($marca)) === date('Y-m-d')) {
                return 0;
            }

            if (!is_dir(dirname($marca))) {
                @mkdir(dirname($marca), 0775, true);
            }
            // Se anota primero: si dos personas entran a la vez, solo una hace el trabajo.
            @file_put_contents($marca, date('Y-m-d'), LOCK_EX);

            if (!class_exists('DB')) {
                require_once dirname(__DIR__) . '/db.php';
            }

            return self::recordatoriosPorVencer(\DB::connect());
        } catch (\Throwable $e) {
            error_log('[Avisos correo] ' . $e->getMessage());

            return 0;
        }
    }
}
