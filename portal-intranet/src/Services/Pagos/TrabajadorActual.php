<?php
/**
 * PROPOSITO: «Registrado por» de un pago es siempre quien tiene la sesión abierta (si entra Roxana, el pago lo registra
 * Roxana), sin elegirlo a mano. TRABAJADOR no se enlaza a USUARIO, así que se resuelve en este orden:
 *   1. el trabajador con el mismo N.° de documento que la persona del usuario;
 *   2. el trabajador cuyo nombre coincide con el de esa persona (mismos apellidos y nombres, sin importar tildes ni orden);
 *   3. si no existe, se crea con los datos de la persona, para que el pago nunca quede sin responsable.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

final class TrabajadorActual
{
    /** @return array{tra_id:int,nombre:string}|null null solo si el usuario no existe */
    public static function deUsuario(\PDO $pdo, int $usuId): ?array
    {
        if ($usuId <= 0) {
            return null;
        }

        $stmt = $pdo->prepare(
            'SELECT p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
               FROM usuario u INNER JOIN PERSONA p ON p.per_id = u.per_id
              WHERE u.usu_id = ? LIMIT 1'
        );
        $stmt->execute([$usuId]);
        $persona = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($persona === false) {
            return null;
        }

        $documento = trim((string) ($persona['per_nro_dociden'] ?? ''));
        $nombre = trim(preg_replace('/\s+/u', ' ', ($persona['per_ape_paterno'] ?? '') . ' ' . ($persona['per_ape_materno'] ?? '') . ' ' . ($persona['per_nombres'] ?? '')) ?? '');

        $trabajadores = $pdo->query('SELECT tra_id, tra_nro_dociden, tra_apellidos_nombres, tra_estado FROM TRABAJADOR ORDER BY tra_estado DESC, tra_id ASC')->fetchAll(\PDO::FETCH_ASSOC);

        if ($documento !== '') {
            foreach ($trabajadores as $t) {
                if (trim((string) $t['tra_nro_dociden']) === $documento) {
                    return ['tra_id' => (int) $t['tra_id'], 'nombre' => trim((string) $t['tra_apellidos_nombres'])];
                }
            }
        }

        $palabras = self::palabras($nombre);
        foreach ($trabajadores as $t) {
            $deTrabajador = self::palabras((string) $t['tra_apellidos_nombres']);
            if ($deTrabajador !== [] && $palabras !== [] && (array_diff($deTrabajador, $palabras) === [] || array_diff($palabras, $deTrabajador) === [])) {
                return ['tra_id' => (int) $t['tra_id'], 'nombre' => trim((string) $t['tra_apellidos_nombres'])];
            }
        }

        $ins = $pdo->prepare('INSERT INTO TRABAJADOR (tra_nro_dociden, tra_apellidos_nombres, tra_estado) VALUES (?, ?, 1)');
        $ins->execute([$documento !== '' ? $documento : null, $nombre !== '' ? $nombre : 'Usuario #' . $usuId]);

        return ['tra_id' => (int) $pdo->lastInsertId(), 'nombre' => $nombre !== '' ? $nombre : 'Usuario #' . $usuId];
    }

    /** @return string[] palabras en minúscula, sin tildes ni signos, ordenadas y sin repetir */
    private static function palabras(string $texto): array
    {
        $texto = strtr(mb_strtolower($texto, 'UTF-8'), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        $partes = preg_split('/[^a-z0-9]+/', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $partes = array_values(array_unique($partes));
        sort($partes);

        return $partes;
    }
}
