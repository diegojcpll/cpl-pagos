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

        if (!in_array($dto->tipo, ['O', 'E', 'C'], true)) {
            throw new ValidationException('El tipo de convocatoria no es válido');
        }

        if (!in_array($dto->modalidad, ['P', 'V', 'M'], true)) {
            throw new ValidationException('La modalidad no es válida');
        }

        if (!in_array($dto->estadoRegistro, ['C', 'E', 'R', 'A'], true)) {
            throw new ValidationException('El estado de registro no es válido');
        }

        if ($dto->numero !== null && !preg_match('/^C?\d{3,6}-\d{4}$/', $dto->numero)) {
            throw new ValidationException('El N° de convocatoria debe tener el formato 001-2026 (C001-2026 en las ceremonias)');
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

    /**
     * Reglas del Estatuto (Art. 54 y 58) y del Reglamento (Art. 18) sobre la convocatoria.
     *
     * @param array<string,mixed>|null $extraordinariaCercana otra extraordinaria a menos de 30 días, si la hay
     */
    public function validarEstatuto(AsambleaDto $dto, bool $esNueva, ?array $extraordinariaCercana): void
    {
        // Una ceremonia oficial (Reglamento Art. 22 y 23) no tiene convocatoria con plazos, citaciones ni quórum.
        if ($dto->tipo === 'C') {
            return;
        }

        if (!in_array($dto->citacionRealizada, [1, 2, 3], true)) {
            throw new ValidationException('La citación en que se realiza debe ser la 1.ª, 2.ª o 3.ª');
        }

        if ($dto->quorumMinimo !== null && ($dto->quorumMinimo < 0 || $dto->quorumMinimo > 100000)) {
            throw new ValidationException('El quórum mínimo no es válido');
        }

        foreach (['La segunda citación' => $dto->fechaSegunda, 'La tercera citación' => $dto->fechaTercera] as $nombre => $valor) {
            if ($valor !== null && !$this->esFechaHora($valor)) {
                throw new ValidationException($nombre . ' no es válida');
            }
        }

        if ($dto->fechaSegunda !== null && $dto->fecha !== null && $dto->fechaSegunda <= $dto->fecha) {
            throw new ValidationException('La segunda citación debe ser posterior a la primera (Reglamento Art. 18)');
        }

        if ($dto->fechaTercera !== null) {
            if ($dto->fechaSegunda === null) {
                throw new ValidationException('La tercera citación requiere una segunda citación');
            }

            if ($dto->fechaTercera <= $dto->fechaSegunda) {
                throw new ValidationException('La tercera citación debe ser posterior a la segunda (Reglamento Art. 18)');
            }
        }

        $this->maximo($dto->actaNumero, 50, 'El N° de acta');

        if ($dto->actaEnlace !== null) {
            $this->maximo($dto->actaEnlace, 255, 'El enlace del acta');
            $esquema = strtolower((string) parse_url($dto->actaEnlace, PHP_URL_SCHEME));

            if (!in_array($esquema, ['http', 'https'], true) || filter_var($dto->actaEnlace, FILTER_VALIDATE_URL) === false) {
                throw new ValidationException('El enlace del acta debe ser una dirección http:// o https:// válida');
            }
        }

        // Art. 54 y 58: la convocatoria se hace con no menos de 8 días (ordinaria) o 5 días (extraordinaria) de
        // anticipación; solo en situaciones excepcionales puede ser el mismo día y con un único punto de agenda.
        // Solo se exige mientras la asamblea está «Convocada»; al editar una antigua sin fecha de convocatoria no se
        // inventa una.
        if ($dto->estadoRegistro === 'C' && $dto->fecha !== null) {
            $convocatoria = $dto->fechaConvocatoria ?? ($esNueva ? date('Y-m-d H:i:s') : null);

            if ($convocatoria !== null) {
                $dias = (int) (new DateTimeImmutable(substr($convocatoria, 0, 10)))->diff(new DateTimeImmutable(substr($dto->fecha, 0, 10)))->format('%r%a');
                $minimo = $dto->tipo === 'O' ? 8 : 5;

                if ($dias < $minimo && !($dias === 0 && count($dto->agenda) === 1)) {
                    throw new ValidationException(
                        'La convocatoria debe hacerse con no menos de ' . $minimo . ' días de anticipación (Estatuto Art. 58): '
                        . 'entre la convocatoria y la asamblea hay ' . max($dias, 0) . '. Solo en situaciones excepcionales puede '
                        . 'convocarse el mismo día y con un único punto de agenda.'
                    );
                }
            }
        }

        // Reglamento Art. 18: entre una asamblea extraordinaria y otra, un margen de 30 días.
        if ($extraordinariaCercana !== null) {
            throw new ValidationException(
                'Entre una asamblea extraordinaria y otra debe haber un margen de 30 días (Reglamento Art. 18): «'
                . (string) $extraordinariaCercana['asam_titulo'] . '» es el ' . date('d/m/Y', strtotime((string) $extraordinariaCercana['asam_fecha']))
                . ', a ' . (int) $extraordinariaCercana['dias'] . ' día(s).'
            );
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
