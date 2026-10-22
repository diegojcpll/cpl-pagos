<?php
// /core/lib/CambiosPersona.php
//
// Deja constancia de quién cambió los datos personales de alguien (correo, celular, dirección, estado civil, foto...) y
// desde dónde: el portal del colegiado, Pagos > Personas o Usuarios. PERSONA es una sola tabla que escriben varias
// pantallas, así que no hay datos distintos en dos sitios, pero antes tampoco quedaba rastro de quién los tocó.
// Un registro en BITACORA por cada campo que cambió: «per_id=12 · correo: «a@x.pe» → «b@x.pe» [Portal del colegiado]».
// Nunca lanza: anotar el cambio no debe impedirlo.

require_once __DIR__ . '/AvisosCorreo.php';

final class CambiosPersona
{
    public const MODULO = 'datos_persona';

    private const CAMPOS = [
        'per_email' => 'correo',
        'per_celular' => 'celular',
        'per_telefono' => 'teléfono',
        'per_direccion' => 'dirección',
        'per_nombres' => 'nombres',
        'per_ape_paterno' => 'apellido paterno',
        'per_ape_materno' => 'apellido materno',
        'per_razon_social' => 'razón social',
        'per_nro_dociden' => 'documento',
        'tipo_dociden_id' => 'tipo de documento',
        'nac_nombre' => 'nacionalidad',
        'per_genero' => 'género',
        'col_estciv' => 'estado civil',
        'contacto_emergencia' => 'contacto de emergencia',
        'per_foto' => 'foto',
    ];

    /**
     * @param array<string,mixed> $antes   valores antes del cambio (claves de CAMPOS)
     * @param array<string,mixed> $despues valores después del cambio
     * @return int campos que cambiaron
     */
    public static function registrar(PDO $pdo, ?int $usuId, int $perId, array $antes, array $despues, string $origen): int
    {
        $registrados = 0;

        try {
            $stmt = $pdo->prepare('INSERT INTO BITACORA (usu_id, bit_modulo, bit_accion, bit_descripcion) VALUES (?, ?, ?, ?)');

            foreach (self::CAMPOS as $clave => $etiqueta) {
                if (!array_key_exists($clave, $antes) || !array_key_exists($clave, $despues)) {
                    continue;
                }

                $a = trim((string) ($antes[$clave] ?? ''));
                $d = trim((string) ($despues[$clave] ?? ''));

                if ($a === $d) {
                    continue;
                }

                $detalle = $clave === 'per_foto'
                    ? 'actualizada'
                    : '«' . self::corto($a) . '» → «' . self::corto($d) . '»';

                $stmt->execute([$usuId, self::MODULO, 'actualizar', mb_substr('per_id=' . $perId . ' · ' . $etiqueta . ': ' . $detalle . ' [' . $origen . ']', 0, 255)]);
                $registrados++;

                // Cambió el correo: se avisa al ANTERIOR (alerta de seguridad por si el cambio no lo hizo la persona).
                if ($clave === 'per_email' && $a !== '') {
                    $nombre = trim((string) ($despues['per_nombres'] ?? $antes['per_nombres'] ?? ''));
                    if ($nombre === '') {
                        $q = $pdo->prepare('SELECT per_nombres FROM PERSONA WHERE per_id = ?');
                        $q->execute([$perId]);
                        $nombre = trim((string) $q->fetchColumn());
                    }
                    AvisosCorreo::correoCambiado($a, $d, $nombre, $origen);
                }
            }
        } catch (Throwable $e) {
            error_log('[Cambios de persona] ' . $e->getMessage());
        }

        return $registrados;
    }

    /**
     * Cambios de datos de una persona, del más reciente al más antiguo.
     *
     * @return array<int,array{fecha:string,usuario:string,campo:string,antes:string,despues:string,origen:string}>
     */
    public static function historial(PDO $pdo, int $perId, int $limite = 100): array
    {
        try {
            $stmt = $pdo->prepare(
                'SELECT b.bit_fecha, b.bit_descripcion, u.usu_nombre_usuario
                   FROM BITACORA b
                   LEFT JOIN usuario u ON u.usu_id = b.usu_id
                  WHERE b.bit_modulo = ? AND b.bit_descripcion LIKE ?
                  ORDER BY b.bit_fecha DESC, b.bit_id DESC
                  LIMIT ' . max(1, min(500, $limite))
            );
            $stmt->execute([self::MODULO, 'per_id=' . $perId . ' ·%']);
        } catch (Throwable $e) {
            return [];
        }

        $filas = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $d = (string) $f['bit_descripcion'];
            $m = [];

            if (!preg_match('/^per_id=\d+ · (.+?): (?:«(.*)» → «(.*)»|(actualizada)) \[(.+)\]$/su', $d, $m)) {
                continue;
            }

            $filas[] = [
                'fecha' => (string) $f['bit_fecha'],
                'usuario' => (string) ($f['usu_nombre_usuario'] ?? ''),
                'campo' => $m[1],
                'antes' => ($m[4] ?? '') !== '' ? '' : ($m[2] ?? ''),
                'despues' => ($m[4] ?? '') !== '' ? 'Foto actualizada' : ($m[3] ?? ''),
                'origen' => $m[5],
            ];
        }

        return $filas;
    }

    private static function corto(string $valor): string
    {
        $valor = preg_replace('/\s+/u', ' ', $valor) ?? $valor;

        return $valor === '' ? '(vacío)' : (mb_strlen($valor) > 50 ? mb_substr($valor, 0, 49) . '…' : $valor);
    }
}
