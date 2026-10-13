<?php

/**
 * Sustitutos mínimos de las funciones mb_* que usa el intranet, para cuando el PHP del servidor no
 * tiene la extensión mbstring (pasa al cambiar de versión de PHP en el hosting: las extensiones se
 * activan por versión). Sin ella, pantallas como Agenda terminaban en un HTTP 500 en blanco.
 *
 * Solo se definen si la función NO existe, así que con mbstring instalada no hacen nada. Funcionan
 * sobre UTF-8 con PCRE (/u) y cubren el español (acentos, ñ, ü); no pretenden reemplazar a mbstring
 * para otros alfabetos.
 */

if (!defined('MB_CASE_UPPER')) {
    define('MB_CASE_UPPER', 0);
    define('MB_CASE_LOWER', 1);
    define('MB_CASE_TITLE', 2);
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $string, ?string $encoding = null): string
    {
        return strtr(strtolower($string), [
            'Á' => 'á', 'É' => 'é', 'Í' => 'í', 'Ó' => 'ó', 'Ú' => 'ú', 'Ü' => 'ü', 'Ñ' => 'ñ',
            'À' => 'à', 'È' => 'è', 'Ì' => 'ì', 'Ò' => 'ò', 'Ù' => 'ù', 'Â' => 'â', 'Ê' => 'ê',
            'Î' => 'î', 'Ô' => 'ô', 'Û' => 'û', 'Ä' => 'ä', 'Ë' => 'ë', 'Ï' => 'ï', 'Ö' => 'ö',
            'Ç' => 'ç', 'Ã' => 'ã', 'Õ' => 'õ',
        ]);
    }
}

if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper(string $string, ?string $encoding = null): string
    {
        return strtr(strtoupper($string), [
            'á' => 'Á', 'é' => 'É', 'í' => 'Í', 'ó' => 'Ó', 'ú' => 'Ú', 'ü' => 'Ü', 'ñ' => 'Ñ',
            'à' => 'À', 'è' => 'È', 'ì' => 'Ì', 'ò' => 'Ò', 'ù' => 'Ù', 'â' => 'Â', 'ê' => 'Ê',
            'î' => 'Î', 'ô' => 'Ô', 'û' => 'Û', 'ä' => 'Ä', 'ë' => 'Ë', 'ï' => 'Ï', 'ö' => 'Ö',
            'ç' => 'Ç', 'ã' => 'Ã', 'õ' => 'Õ',
        ]);
    }
}

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int
    {
        $n = @preg_match_all('/./su', $string);

        return $n === false ? strlen($string) : $n;
    }
}

if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        $caracteres = @preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY);

        if ($caracteres === false) {
            return $length === null ? substr($string, $start) : substr($string, $start, $length);
        }

        return implode('', $length === null ? array_slice($caracteres, $start) : array_slice($caracteres, $start, $length));
    }
}

if (!function_exists('mb_convert_case')) {
    function mb_convert_case(string $string, int $mode, ?string $encoding = null): string
    {
        if ($mode === MB_CASE_UPPER) {
            return mb_strtoupper($string);
        }

        if ($mode === MB_CASE_LOWER) {
            return mb_strtolower($string);
        }

        // MB_CASE_TITLE: primera letra de cada palabra en mayúscula, el resto en minúscula.
        $minusculas = mb_strtolower($string);

        return (string) preg_replace_callback(
            '/(^|[^\p{L}\p{N}\']+)(\p{L})/u',
            static fn (array $m): string => $m[1] . mb_strtoupper($m[2]),
            $minusculas
        );
    }
}
