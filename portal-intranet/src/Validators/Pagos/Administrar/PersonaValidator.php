<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos\Administrar;

/** Reglas de validación de PERSONA. */
final class PersonaValidator
{
    private const TIPOS_PERSONA = ['N', 'C', 'E'];
    private const GENEROS = ['', 'M', 'F'];

    /**
     * @param array<string,mixed> $datos claves: tipo_persona, tipo_dociden_id, nro_dociden,
     *   ape_paterno, ape_materno, nombres, razon_social, genero, email
     * @return array<string,string> errores por campo; vacío si es válido
     */
    public static function validar(array $datos): array
    {
        $errores = [];

        $tipoPersona = (string) ($datos['tipo_persona'] ?? '');
        if (!in_array($tipoPersona, self::TIPOS_PERSONA, true)) {
            $errores['per_tipo_persona'] = 'Selecciona el tipo de persona.';
        }

        if ((string) ($datos['tipo_dociden_id'] ?? '') === '') {
            $errores['tipo_dociden_id'] = 'Selecciona el tipo de documento.';
        }

        $nroDociden = trim((string) ($datos['nro_dociden'] ?? ''));
        $tipoDocumento = (string) ($datos['tipo_dociden_id'] ?? '');
        if ($nroDociden === '') {
            $errores['per_nro_dociden'] = 'Ingresa el número de documento.';
        } elseif ($tipoDocumento !== '') {
            // Largo y caracteres según el tipo (mantenimiento «Tipo de documento de identidad»).
            require_once PROJECT_ROOT . '/core/lib/DocumentoIdentidad.php';
            $errorDocumento = \DocumentoIdentidad::validar($tipoDocumento, $nroDociden);
            if ($errorDocumento !== null) {
                $errores['per_nro_dociden'] = $errorDocumento;
            }
        } elseif (mb_strlen($nroDociden, 'UTF-8') > 15) {
            $errores['per_nro_dociden'] = 'El número de documento admite como máximo 15 caracteres.';
        }

        // Persona jurídica: su documento es el RUC. Persona natural o colegiado: no usa RUC.
        if ($tipoDocumento !== '' && in_array($tipoPersona, self::TIPOS_PERSONA, true)) {
            require_once PROJECT_ROOT . '/core/lib/DocumentoIdentidad.php';
            $regla = \DocumentoIdentidad::regla($tipoDocumento);
            $esRuc = $regla !== null && strcasecmp((string) $regla['abreviatura'], 'RUC') === 0;

            if ($tipoPersona === 'E' && !$esRuc) {
                $errores['tipo_dociden_id'] = 'Una persona jurídica se identifica con RUC.';
            } elseif ($tipoPersona !== 'E' && $esRuc) {
                $errores['tipo_dociden_id'] = 'Una persona natural no usa RUC: elige DNI, carnet de extranjería u otro documento personal.';
            }
        }

        // RUC: además del largo, el dígito verificador (módulo 11 de SUNAT)
        if (!isset($errores['per_nro_dociden']) && $tipoDocumento !== '' && $nroDociden !== '') {
            require_once PROJECT_ROOT . '/core/lib/DocumentoIdentidad.php';
            $reglaDoc = \DocumentoIdentidad::regla($tipoDocumento);
            if ($reglaDoc !== null && strcasecmp((string) $reglaDoc['abreviatura'], 'RUC') === 0 && !self::rucValido($nroDociden)) {
                $errores['per_nro_dociden'] = 'El RUC no es válido: el dígito verificador no coincide.';
            }
        }

        // Persona jurídica (E): exige razón social. Natural/colegiado (N/C): nombres, apellido
        // paterno y apellido materno son obligatorios (cada uno con su propio mensaje) y solo
        // admiten letras. La razón social de una persona natural se descarta en PersonaService.
        $razonSocial = trim((string) ($datos['razon_social'] ?? ''));

        if ($tipoPersona === 'E') {
            if ($razonSocial === '') {
                $errores['per_razon_social'] = 'Ingresa la razón social.';
            } elseif (mb_strlen($razonSocial, 'UTF-8') < 3) {
                $errores['per_razon_social'] = 'La razón social debe tener al menos 3 caracteres.';
            }
        } elseif ($tipoPersona !== '') {
            $campos = [
                'per_ape_paterno' => ['ape_paterno', 'el apellido paterno'],
                'per_ape_materno' => ['ape_materno', 'el apellido materno'],
                'per_nombres' => ['nombres', 'los nombres'],
            ];
            foreach ($campos as $clave => [$campo, $etiqueta]) {
                $valor = trim((string) ($datos[$campo] ?? ''));
                if ($valor === '') {
                    $errores[$clave] = 'Ingresa ' . $etiqueta . '.';
                } elseif (mb_strlen($valor, 'UTF-8') < 2 || mb_strlen($valor, 'UTF-8') > 100) {
                    $errores[$clave] = 'Debe tener entre 2 y 100 caracteres.';
                } elseif (!preg_match('/^\p{L}[\p{L}\p{M}\s\'.\-]*$/u', $valor)) {
                    $errores[$clave] = 'Solo se permiten letras, espacios, apóstrofo, guion y punto.';
                }
            }
        }

        $telefono = trim((string) ($datos['telefono'] ?? ''));
        if ($telefono !== '') {
            $digitos = preg_replace('/\D/', '', $telefono) ?? '';
            if (!preg_match('/^[0-9+()\s\-]+$/', $telefono) || strlen($digitos) < 6 || strlen($digitos) > 15) {
                $errores['per_telefono'] = 'Ingresa un teléfono válido (de 6 a 15 dígitos).';
            }
        }

        $celular = trim((string) ($datos['celular'] ?? ''));
        if ($celular !== '' && !preg_match('/^(\+?51)?9\d{8}$/', preg_replace('/[\s\-]/', '', $celular) ?? '')) {
            $errores['per_celular'] = 'Ingresa un celular válido: 9 dígitos que empiecen con 9.';
        }

        // Fecha de nacimiento: obligatoria para personas naturales y colegiados (la jurídica no tiene).
        if ($tipoPersona !== 'E' && $tipoPersona !== '') {
            $nacimiento = trim((string) ($datos['fecha_nacimiento'] ?? ''));
            $fecha = $nacimiento !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $nacimiento) : false;

            if ($nacimiento === '') {
                $errores['per_fecha_nacimiento'] = 'Ingresa la fecha de nacimiento.';
            } elseif ($fecha === false || $fecha->format('Y-m-d') !== $nacimiento) {
                $errores['per_fecha_nacimiento'] = 'Ingresa una fecha de nacimiento válida.';
            } elseif ($fecha > new \DateTimeImmutable('today')) {
                $errores['per_fecha_nacimiento'] = 'La fecha de nacimiento no puede ser futura.';
            } elseif ($fecha < new \DateTimeImmutable('-120 years')) {
                $errores['per_fecha_nacimiento'] = 'Revisa la fecha de nacimiento: es de hace más de 120 años.';
            }
        }

        $genero = (string) ($datos['genero'] ?? '');
        if (!in_array($genero, self::GENEROS, true)) {
            $errores['per_genero'] = 'Selecciona un género válido.';
        }

        $email = trim((string) ($datos['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores['per_email'] = 'Ingresa un correo electrónico válido.';
        }

        return $errores;
    }

    /** Dígito verificador del RUC (módulo 11 de SUNAT). */
    public static function rucValido(string $ruc): bool
    {
        if (!preg_match('/^\d{11}$/', $ruc)) {
            return false;
        }
        $suma = 0;
        foreach ([5, 4, 3, 2, 7, 6, 5, 4, 3, 2] as $i => $peso) {
            $suma += (int) $ruc[$i] * $peso;
        }
        $digito = 11 - ($suma % 11);
        $digito = $digito === 10 ? 0 : ($digito === 11 ? 1 : $digito);

        return $digito === (int) $ruc[10];
    }
}
