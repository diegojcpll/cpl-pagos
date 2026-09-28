<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\InformacionColegiado;

use DateTimeImmutable;
use PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralRepository;

/** Migrado desde api/gestion_colegiado/informaciones_laborales.php. */
final class InformacionLaboralValidator
{
    /**
     * @param array<string,mixed> $input
     * @return array{errores:array<string,string>,datos:array<string,mixed>}
     */
    public static function validar(InformacionLaboralRepository $repositorio, array $input): array
    {
        $errores = [];

        $colId = (int) ($input['col_id'] ?? 0);
        $clId = (int) ($input['cl_id'] ?? 0);
        $ruc = self::normalizarTextoNullable($input['il_ruc'] ?? null);
        $cargo = self::normalizarTextoNullable($input['il_cargo'] ?? null);
        $ubigeoId = self::normalizarTextoNullable($input['ubigeo_id'] ?? null);
        $telefono = self::normalizarTextoNullable($input['il_telefono'] ?? null);
        $correo = self::normalizarTextoNullable($input['il_correo_corporativo'] ?? null);
        $esActual = filter_var($input['il_centro_laboral_actual'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;

        if ($colId <= 0) {
            $errores['col_id'] = 'Selecciona un colegiado válido.';
        } elseif (!$repositorio->existeColegiado($colId)) {
            $errores['col_id'] = 'El colegiado seleccionado no existe.';
        }

        if ($clId <= 0) {
            $errores['cl_id'] = 'Selecciona un centro laboral.';
        } elseif (!$repositorio->existeCentroLaboral($clId)) {
            $errores['cl_id'] = 'El centro laboral seleccionado no existe.';
        }

        if ($ruc !== null && !preg_match('/^\d{11}$/', $ruc)) {
            $errores['il_ruc'] = 'El RUC debe contener exactamente 11 dígitos.';
        }

        if ($cargo !== null && mb_strlen($cargo, 'UTF-8') > 255) {
            $errores['il_cargo'] = 'El cargo admite como máximo 255 caracteres.';
        }

        if ($telefono !== null && mb_strlen($telefono, 'UTF-8') > 255) {
            $errores['il_telefono'] = 'El teléfono admite como máximo 255 caracteres.';
        }

        if ($correo !== null && (mb_strlen($correo, 'UTF-8') > 255 || !filter_var($correo, FILTER_VALIDATE_EMAIL))) {
            $errores['il_correo_corporativo'] = 'Ingresa un correo corporativo válido.';
        }

        $fechaInicio = self::validarFechaNullable($input['il_fecha_inicio'] ?? null, 'il_fecha_inicio', $errores);
        $fechaFin = self::validarFechaNullable($input['il_fecha_fin'] ?? null, 'il_fecha_fin', $errores);

        if ($fechaInicio !== null && $fechaFin !== null && $fechaFin < $fechaInicio) {
            $errores['il_fecha_fin'] = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
        }

        if ($ubigeoId !== null) {
            if (!preg_match('/^\d{6}$/', $ubigeoId)) {
                $errores['ubigeo_id'] = 'El ubigeo seleccionado no es válido.';
            } elseif (!$repositorio->existeUbigeo($ubigeoId)) {
                $errores['ubigeo_id'] = 'El ubigeo seleccionado no existe.';
            }
        }

        return [
            'errores' => $errores,
            'datos' => [
                'col_id' => $colId,
                'cl_id' => $clId,
                'ruc' => $ruc,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'cargo' => $cargo,
                'ubigeo_id' => $ubigeoId,
                'telefono' => $telefono,
                'correo' => $correo,
                'es_actual' => $esActual,
            ],
        ];
    }

    private static function normalizarTextoNullable(mixed $valor): ?string
    {
        $texto = trim((string) $valor);

        return $texto === '' ? null : $texto;
    }

    /** @param array<string,string> $errores */
    private static function validarFechaNullable(mixed $valor, string $campo, array &$errores): ?string
    {
        $fecha = trim((string) $valor);

        if ($fecha === '') {
            return null;
        }

        $objetoFecha = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $erroresFecha = DateTimeImmutable::getLastErrors();

        $esValida = $objetoFecha !== false
            && ($erroresFecha === false || ($erroresFecha['warning_count'] === 0 && $erroresFecha['error_count'] === 0))
            && $objetoFecha->format('Y-m-d') === $fecha;

        if (!$esValida) {
            $errores[$campo] = 'La fecha ingresada no es válida.';

            return null;
        }

        return $fecha;
    }
}
