<?php
// /core/lib/RequisitosPostulante.php
//
// Que documentos se le piden a un postulante de colegiatura. Es la UNICA fuente de esa regla: la usan el
// formulario publico (para armar un campo de archivo por requisito y validar el envio) y el intranet
// (para mostrar la revision por documento y bloquear la incorporacion mientras falte alguno).
//
// Regla:
//   - Solo requisitos ACTIVOS (el personal los enciende o apaga en Colegiatura > Administrar > Requisitos).
//   - req_cat_id NULL = se pide siempre; req_cat_id = 2 (transitorio) solo a quien no es peruano.
//   - req_solo_peruanos = 1 no se le pide a un extranjero (DNI, Certificado Unico Laboral).
//   - Honorarios (categoria 3, Estatuto Art. 15) no presentan documentos.

final class RequisitosPostulante
{
    public const CAT_ORDINARIO = 1;
    public const CAT_TRANSITORIO = 2;
    public const CAT_HONORARIO = 3;

    /** Codigo ISO numerico de Peru en NACIONALIDAD.nac_id. */
    private const NAC_PERU = '604';

    /** Nombre con el que figura Peru en NACIONALIDAD (el formulario envia el nombre, no el codigo). */
    public static function nombrePeru(PDO $pdo): string
    {
        $n = $pdo->prepare('SELECT nac_nombre FROM NACIONALIDAD WHERE nac_id = ? LIMIT 1');
        $n->execute([self::NAC_PERU]);
        $v = $n->fetchColumn();

        return $v !== false ? (string) $v : 'Perú';
    }

    /** true si la nacionalidad declarada NO es Peru. Si viene vacia se asume peruano (la valida otra regla). */
    public static function esExtranjero(PDO $pdo, ?string $nacionalidadNombre): bool
    {
        $nombre = trim((string) $nacionalidadNombre);
        if ($nombre === '') {
            return false;
        }

        $n = $pdo->prepare('SELECT nac_id FROM NACIONALIDAD WHERE nac_nombre = ? LIMIT 1');
        $n->execute([$nombre]);
        $id = $n->fetchColumn();

        return $id !== false && (string) $id !== self::NAC_PERU;
    }

    /**
     * Todos los requisitos activos con sus reglas de presentacion (para dibujar el formulario completo; el
     * navegador oculta los que no aplican segun la nacionalidad).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function catalogo(PDO $pdo): array
    {
        $filas = $pdo->query(
            'SELECT req_id, req_abreviatura, req_nombre_app, req_nombre_web, req_cat_id,
                    req_max_archivos, req_solo_imagen, req_foto_perfil, req_solo_peruanos
               FROM REQUISITO
              WHERE req_estado = 1
              ORDER BY req_id'
        )->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $f): array => [
            'req_id' => (int) $f['req_id'],
            'abreviatura' => (string) $f['req_abreviatura'],
            'nombre' => trim((string) $f['req_nombre_app']),
            'ayuda' => trim((string) $f['req_nombre_web']),
            'cat_id' => $f['req_cat_id'] !== null ? (int) $f['req_cat_id'] : null,
            'max' => max(1, (int) $f['req_max_archivos']),
            'solo_imagen' => (int) $f['req_solo_imagen'] === 1,
            'foto_perfil' => (int) $f['req_foto_perfil'] === 1,
            'solo_peruanos' => (int) $f['req_solo_peruanos'] === 1,
        ], $filas);
    }

    /**
     * Requisitos que se le piden a alguien de la categoria dada.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function paraCategoria(PDO $pdo, int $catId, bool $extranjero): array
    {
        if ($catId === self::CAT_HONORARIO) {
            return [];
        }

        return array_values(array_filter(
            self::catalogo($pdo),
            static fn(array $r): bool => ($r['cat_id'] === null || $r['cat_id'] === $catId) && !($extranjero && $r['solo_peruanos'])
        ));
    }

    /** Lo que pide el formulario publico: la categoria se deduce de la nacionalidad (extranjero = transitorio). */
    public static function paraPostulante(PDO $pdo, bool $extranjero): array
    {
        return self::paraCategoria($pdo, $extranjero ? self::CAT_TRANSITORIO : self::CAT_ORDINARIO, $extranjero);
    }
}
