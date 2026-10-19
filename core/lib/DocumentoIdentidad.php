<?php
// /core/lib/DocumentoIdentidad.php
//
// Regla unica del numero de documento segun su tipo (DNI 8 digitos, RUC 11, CE, pasaporte...). Los largos y si
// admite solo numeros salen de la tabla TIPO_DOC_IDENTIDAD (mantenimiento «Tipos de documento»), de modo que
// cambiar una regla alli cambia TODOS los formularios, del intranet y del portal publico.
// Si la BD aun no tiene las columnas (migracion pendiente) se usan los valores de fabrica de abajo.

// Si el PHP del hosting no tiene mbstring, se usan los sustitutos del intranet (ver mbstring_fallback.php).
$__mbFallback = dirname(__DIR__, 2) . '/portal-intranet/src/Support/mbstring_fallback.php';
if (is_file($__mbFallback)) {
    require_once $__mbFallback;
}
unset($__mbFallback);

final class DocumentoIdentidad
{
    /** Valores de respaldo por abreviatura: [minimo, maximo, solo numeros]. */
    private const RESPALDO = [
        'DNI' => [8, 8, true],
        'CE'  => [9, 12, false],
        'RUC' => [11, 11, true],
        'PAS' => [6, 12, false],
        'TAM' => [9, 15, false],
        'PTP' => [9, 15, false],
    ];

    /** @var array<string,array<string,mixed>>|null */
    private static ?array $cache = null;

    /**
     * Reglas de todos los tipos activos, indexadas por id.
     *
     * @return array<string,array{id:string,nombre:string,abreviatura:string,min:int,max:int,soloNumeros:bool}>
     */
    public static function reglas(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $reglas = [];

        try {
            if (!class_exists('DB')) {
                require_once dirname(__DIR__) . '/db.php';
            }

            $pdo = \DB::connect();

            try {
                $filas = $pdo->query(
                    'SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura, tipo_dociden_long_min, tipo_dociden_long_max, tipo_dociden_solo_numeros
                       FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_estado = 1 ORDER BY tipo_dociden_id'
                )->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
                // Columnas nuevas aun no creadas: se leen solo los datos basicos y se usa el respaldo.
                $filas = $pdo->query(
                    'SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_estado = 1 ORDER BY tipo_dociden_id'
                )->fetchAll(\PDO::FETCH_ASSOC);
            }

            foreach ($filas as $f) {
                $abrev = (string) ($f['tipo_dociden_abreviatura'] ?? '');
                [$min, $max, $num] = self::RESPALDO[$abrev] ?? [1, 20, false];

                $reglas[(string) $f['tipo_dociden_id']] = [
                    'id' => (string) $f['tipo_dociden_id'],
                    'nombre' => (string) ($f['tipo_dociden_nombre'] ?? ''),
                    'abreviatura' => $abrev,
                    'min' => isset($f['tipo_dociden_long_min']) ? (int) $f['tipo_dociden_long_min'] : $min,
                    'max' => isset($f['tipo_dociden_long_max']) ? (int) $f['tipo_dociden_long_max'] : $max,
                    'soloNumeros' => isset($f['tipo_dociden_solo_numeros']) ? (int) $f['tipo_dociden_solo_numeros'] === 1 : $num,
                ];
            }
        } catch (\Throwable $e) {
            error_log('[DocumentoIdentidad] ' . $e->getMessage());
        }

        return self::$cache = $reglas;
    }

    /** Busca la regla por id («1») o por abreviatura («DNI»). @return array<string,mixed>|null */
    public static function regla(string $tipo): ?array
    {
        $tipo = trim($tipo);
        $reglas = self::reglas();

        if (isset($reglas[$tipo])) {
            return $reglas[$tipo];
        }

        foreach ($reglas as $r) {
            if (strcasecmp($r['abreviatura'], $tipo) === 0) {
                return $r;
            }
        }

        return null;
    }

    /**
     * Valida el numero de documento contra la regla de su tipo.
     *
     * @return string|null mensaje de error en español, o null si es valido (o si el tipo no tiene regla cargada)
     */
    public static function validar(string $tipo, string $numero): ?string
    {
        $numero = trim($numero);
        $regla = self::regla($tipo);

        if ($regla === null) {
            return null;
        }

        $etiqueta = $regla['abreviatura'] !== '' ? $regla['abreviatura'] : $regla['nombre'];
        $largo = mb_strlen($numero, 'UTF-8');

        if ($numero === '') {
            return 'Ingresa el número de ' . $etiqueta . '.';
        }

        if ($regla['soloNumeros'] && !ctype_digit($numero)) {
            return 'El ' . $etiqueta . ' solo admite números.';
        }

        if (!$regla['soloNumeros'] && !preg_match('/^[A-Za-z0-9]+$/', $numero)) {
            return 'El ' . $etiqueta . ' solo admite letras y números, sin espacios ni símbolos.';
        }

        if ($largo < $regla['min'] || $largo > $regla['max']) {
            $esperado = $regla['min'] === $regla['max'] ? (string) $regla['min'] : $regla['min'] . ' a ' . $regla['max'];

            return 'El ' . $etiqueta . ' debe tener ' . $esperado . ($regla['soloNumeros'] ? ' dígitos' : ' caracteres') . '.';
        }

        return null;
    }
}
