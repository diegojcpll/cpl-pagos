<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos\Administrar;

/** Representa una fila de PERSONA (con datos de TIPO_DOC_IDENTIDAD/UBIGEO) para el JSON de la API. */
final class PersonaDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $tipoPersona,
        public readonly string $tipoDocidenId,
        public readonly string $nroDociden,
        public readonly string $apePaterno,
        public readonly string $apeMaterno,
        public readonly string $nombres,
        public readonly string $razonSocial,
        public readonly string $nacionalidad,
        public readonly string $genero,
        public readonly string $fechaNacimiento,
        public readonly string $direccion,
        public readonly string $ubigeoId,
        public readonly string $telefono,
        public readonly string $celular,
        public readonly string $email,
        public readonly bool $activo,
        public readonly string $documentoTexto = '',
        public readonly string $nombreTexto = '',
        public readonly string $ubigeoTexto = '',
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        $abreviatura = trim((string) ($fila['tipo_dociden_abreviatura'] ?? ''));
        $nroDociden = trim((string) ($fila['per_nro_dociden'] ?? ''));
        $razonSocial = trim((string) ($fila['per_razon_social'] ?? ''));
        $apePaterno = trim((string) ($fila['per_ape_paterno'] ?? ''));
        $apeMaterno = trim((string) ($fila['per_ape_materno'] ?? ''));
        $nombres = trim((string) ($fila['per_nombres'] ?? ''));

        $nombreTexto = $razonSocial !== ''
            ? $razonSocial
            : trim(trim($apePaterno . ' ' . $apeMaterno) . ', ' . $nombres, ', ');

        $ubigeoTexto = implode(', ', array_filter([
            trim((string) ($fila['ubigeo_dis'] ?? '')),
            trim((string) ($fila['ubigeo_prov'] ?? '')),
        ], static fn (string $v): bool => $v !== ''));

        return new self(
            id: (int) $fila['per_id'],
            tipoPersona: trim((string) ($fila['per_tipo_persona'] ?? '')),
            tipoDocidenId: trim((string) ($fila['tipo_dociden_id'] ?? '')),
            nroDociden: $nroDociden,
            apePaterno: $apePaterno,
            apeMaterno: $apeMaterno,
            nombres: $nombres,
            razonSocial: $razonSocial,
            nacionalidad: trim((string) ($fila['nac_nombre'] ?? '')),
            genero: trim((string) ($fila['per_genero'] ?? '')),
            fechaNacimiento: trim((string) ($fila['per_fecha_nacimiento'] ?? '')),
            direccion: trim((string) ($fila['per_direccion'] ?? '')),
            ubigeoId: trim((string) ($fila['ubigeo_id'] ?? '')),
            telefono: trim((string) ($fila['per_telefono'] ?? '')),
            celular: trim((string) ($fila['per_celular'] ?? '')),
            email: trim((string) ($fila['per_email'] ?? '')),
            activo: (string) ($fila['per_estado'] ?? '0') === '1',
            documentoTexto: ($abreviatura !== '' ? $abreviatura . ' ' : '') . ($nroDociden !== '' ? $nroDociden : '-'),
            nombreTexto: $nombreTexto !== '' ? $nombreTexto : ('Persona #' . $fila['per_id']),
            ubigeoTexto: $ubigeoTexto,
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'per_id' => $this->id,
            'per_tipo_persona' => $this->tipoPersona,
            'tipo_dociden_id' => $this->tipoDocidenId,
            'per_nro_dociden' => $this->nroDociden,
            'per_ape_paterno' => $this->apePaterno,
            'per_ape_materno' => $this->apeMaterno,
            'per_nombres' => $this->nombres,
            'per_razon_social' => $this->razonSocial,
            'nac_nombre' => $this->nacionalidad,
            'per_genero' => $this->genero,
            'per_fecha_nacimiento' => $this->fechaNacimiento,
            'per_direccion' => $this->direccion,
            'ubigeo_id' => $this->ubigeoId,
            'per_telefono' => $this->telefono,
            'per_celular' => $this->celular,
            'per_email' => $this->email,
            'per_estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
            'documento_texto' => $this->documentoTexto,
            'nombre_texto' => $this->nombreTexto,
            'ubigeo_texto' => $this->ubigeoTexto,
        ];
    }
}
