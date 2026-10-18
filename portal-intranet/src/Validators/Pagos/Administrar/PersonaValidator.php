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

        // Persona jurídica (E): exige razón social. Natural/colegiado (N/C):
        // exige al menos apellido paterno + nombres.
        $razonSocial = trim((string) ($datos['razon_social'] ?? ''));
        $apePaterno = trim((string) ($datos['ape_paterno'] ?? ''));
        $nombres = trim((string) ($datos['nombres'] ?? ''));

        if ($tipoPersona === 'E') {
            if ($razonSocial === '') {
                $errores['per_razon_social'] = 'Ingresa la razón social.';
            }
        } elseif ($tipoPersona !== '') {
            if ($apePaterno === '' || $nombres === '') {
                $errores['per_ape_paterno'] = 'Ingresa al menos el apellido paterno y los nombres.';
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
}
