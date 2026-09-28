<?php
/**
 * PROPOSITO: Reglas de validación de una asamblea (Convocatoria).
 * Lanza ValidationException con el mensaje que ve el usuario. Como la base
 * no está en modo estricto (recortaría textos largos en silencio), los
 * límites de longitud se aplican aquí.
 */
declare(strict_types=1);

namespace PortalIntranet\Validators\Eventos\Asamblea;

use DateTimeImmutable;
use PortalIntranet\Dto\Eventos\Asamblea\AsambleaDto;
use PortalIntranet\Validators\ValidationException;

final class AsambleaValidator
{
    private const MAX_AGENDA = 50;

    /** @param array<int,int> $conceptosPermitidos ids de CONCEPTO_COBRO válidos para multa */
    public function validar(AsambleaDto $dto, array $conceptosPermitidos): void
    {
        if ($dto->titulo === '') {
            throw new ValidationException('El título de la asamblea es requerido');
        }
        $this->maximo($dto->titulo, 255, 'El título');

        if (!in_array($dto->tipo, ['O', 'E'], true)) {
            throw new ValidationException('El tipo de asamblea no es válido');
        }

        if (!in_array($dto->modalidad, ['P', 'V', 'M'], true)) {
            throw new ValidationException('La modalidad no es válida');
        }

        if (!in_array($dto->estadoRegistro, ['C', 'E', 'R', 'A'], true)) {
            throw new ValidationException('El estado de registro no es válido');
        }

        if ($dto->numero !== null && !preg_match('/^\d{3,6}-\d{4}$/', $dto->numero)) {
            throw new ValidationException('El N° de convocatoria debe tener el formato 001-2026');
        }

        $this->maximo($dto->descripcion, 5000, 'La descripción');
        $this->maximo($dto->lugar, 255, 'El lugar');
        $this->maximo($dto->observacion, 255, 'La observación');
        $this->validarEnlace($dto->enlace);
        $this->validarFechas($dto);
        $this->validarAgenda($dto->agenda);

        if (!in_array($dto->concId, $conceptosPermitidos, true)) {
            throw new ValidationException('El concepto de cobro de la multa no es válido');
        }

        if ($dto->montoMulta < 0 || $dto->montoMulta > 99999999.99) {
            throw new ValidationException('El monto de la multa no es válido');
        }

        if ($dto->diasVencimiento < 0 || $dto->diasVencimiento > 3650) {
            throw new ValidationException('Los días para pagar la multa no son válidos');
        }
    }

    /** @param array<int,int> $ids */
    public function validarIds(array $ids, string $mensajeVacio): void
    {
        if ($ids === []) {
            throw new ValidationException($mensajeVacio);
        }
    }

    private function validarFechas(AsambleaDto $dto): void
    {
        if ($dto->fecha === null) {
            throw new ValidationException('La fecha de realización es requerida');
        }

        foreach ([
            'La fecha de realización' => $dto->fecha,
            'La fecha de convocatoria' => $dto->fechaConvocatoria,
            'La hora de inicio' => $dto->horaInicio,
            'La hora de fin' => $dto->horaFin,
        ] as $nombre => $valor) {
            if ($valor !== null && !$this->esFechaHora($valor)) {
                throw new ValidationException($nombre . ' no es válida');
            }
        }

        if ($dto->horaFin !== null && $dto->horaInicio !== null && $dto->horaFin <= $dto->horaInicio) {
            throw new ValidationException('La fecha/hora de fin debe ser posterior al inicio');
        }
    }

    /** @param array<int,array{hora:string,descripcion:string}> $agenda */
    private function validarAgenda(array $agenda): void
    {
        if (count($agenda) > self::MAX_AGENDA) {
            throw new ValidationException('La agenda admite hasta ' . self::MAX_AGENDA . ' ítems');
        }

        foreach ($agenda as $item) {
            if ($item['hora'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $item['hora'])) {
                throw new ValidationException('Una hora de la agenda no es válida');
            }

            $this->maximo($item['descripcion'], 255, 'La descripción de un ítem de la agenda');
        }
    }

    private function validarEnlace(?string $enlace): void
    {
        if ($enlace === null) {
            return;
        }

        $this->maximo($enlace, 255, 'El enlace');

        $esquema = strtolower((string) parse_url($enlace, PHP_URL_SCHEME));

        if (!in_array($esquema, ['http', 'https'], true) || filter_var($enlace, FILTER_VALIDATE_URL) === false) {
            throw new ValidationException('El enlace debe ser una dirección http:// o https:// válida');
        }
    }

    private function esFechaHora(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $valor);
        $errores = DateTimeImmutable::getLastErrors();

        return $fecha !== false
            && $fecha->format('Y-m-d H:i:s') === $valor
            && ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0));
    }

    private function maximo(?string $texto, int $largo, string $nombre): void
    {
        if ($texto !== null && mb_strlen($texto) > $largo) {
            throw new ValidationException($nombre . ' no puede superar los ' . $largo . ' caracteres');
        }
    }
}
