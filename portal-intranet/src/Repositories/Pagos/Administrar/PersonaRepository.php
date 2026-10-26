<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de PERSONA. A diferencia de los demás catálogos de
 * Pagos, PERSONA es una tabla maestra compartida con colegiado (cada
 * COLEGIADO tiene su per_id) y con el resto del módulo de Pagos
 * (PAGO, COMPROBANTE_DE_PAGO, DEUDA, INSCRIPCION todas referencian
 * per_id) -- por eso contarRelaciones() antes de eliminar revisa las
 * 5 tablas, no solo una.
 */
final class PersonaRepository extends Repository
{
    private const SELECT_BASE = '
        p.per_id, p.per_tipo_persona, p.tipo_dociden_id, p.per_nro_dociden,
        p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
        p.nac_nombre, p.per_genero, p.per_fecha_nacimiento, p.per_direccion, p.ubigeo_id,
        p.per_telefono, p.per_celular, p.per_email, p.per_estado,
        td.tipo_dociden_abreviatura, u.ubigeo_dis, u.ubigeo_prov
    ';

    private const FROM_BASE = '
        FROM PERSONA p
        LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
        LEFT JOIN UBIGEO u ON u.ubigeo_id = p.ubigeo_id
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT ' . self::SELECT_BASE . self::FROM_BASE
            . ' ORDER BY p.per_estado DESC, p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT ' . self::SELECT_BASE . self::FROM_BASE . ' WHERE p.per_id = ? LIMIT 1',
            [$id]
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorDocumento(string $tipoDocidenId, string $nroDociden, ?int $excluirId = null): ?array
    {
        if ($excluirId !== null) {
            return $this->consultarUna(
                'SELECT per_id FROM PERSONA WHERE tipo_dociden_id = ? AND per_nro_dociden = ? AND per_id <> ? LIMIT 1',
                [$tipoDocidenId, $nroDociden, $excluirId]
            );
        }

        return $this->consultarUna(
            'SELECT per_id FROM PERSONA WHERE tipo_dociden_id = ? AND per_nro_dociden = ? LIMIT 1',
            [$tipoDocidenId, $nroDociden]
        );
    }

    public function crear(array $datos): int
    {
        $this->ejecutar(
            'INSERT INTO PERSONA (
                per_tipo_persona, tipo_dociden_id, per_nro_dociden, per_ape_paterno, per_ape_materno,
                per_nombres, per_razon_social, nac_nombre, per_genero, per_fecha_nacimiento, per_direccion, ubigeo_id,
                per_telefono, per_celular, per_email, per_estado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [
                $datos['tipo_persona'], $datos['tipo_dociden_id'], $datos['nro_dociden'],
                $datos['ape_paterno'] ?: null, $datos['ape_materno'] ?: null, $datos['nombres'] ?: null,
                $datos['razon_social'] ?: null, $datos['nacionalidad'] ?: null, $datos['genero'] ?: null,
                $datos['fecha_nacimiento'] ?: null,
                $datos['direccion'] ?: null, $datos['ubigeo_id'] ?: null,
                $datos['telefono'] ?: null, $datos['celular'] ?: null, $datos['email'] ?: null,
            ]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $antes = $this->consultarUna('SELECT * FROM PERSONA WHERE per_id = ?', [$id]) ?? [];

        $this->ejecutar(
            'UPDATE PERSONA SET
                per_tipo_persona = ?, tipo_dociden_id = ?, per_nro_dociden = ?,
                per_ape_paterno = ?, per_ape_materno = ?, per_nombres = ?, per_razon_social = ?,
                nac_nombre = ?, per_genero = ?, per_fecha_nacimiento = ?, per_direccion = ?, ubigeo_id = ?,
                per_telefono = ?, per_celular = ?, per_email = ?
             WHERE per_id = ?',
            [
                $datos['tipo_persona'], $datos['tipo_dociden_id'], $datos['nro_dociden'],
                $datos['ape_paterno'] ?: null, $datos['ape_materno'] ?: null, $datos['nombres'] ?: null,
                $datos['razon_social'] ?: null, $datos['nacionalidad'] ?: null, $datos['genero'] ?: null,
                $datos['fecha_nacimiento'] ?: null,
                $datos['direccion'] ?: null, $datos['ubigeo_id'] ?: null,
                $datos['telefono'] ?: null, $datos['celular'] ?: null, $datos['email'] ?: null,
                $id,
            ]
        );

        $this->anotarCambios($id, $antes, 'Pagos > Personas');
    }

    /** Deja constancia en la bitácora de los datos personales que cambiaron (ver core/lib/CambiosPersona.php). */
    private function anotarCambios(int $id, array $antes, string $origen): void
    {
        require_once PROJECT_ROOT . '/core/lib/CambiosPersona.php';

        $despues = $this->consultarUna('SELECT * FROM PERSONA WHERE per_id = ?', [$id]) ?? [];
        \CambiosPersona::registrar($this->pdo, \PortalIntranet\Services\Colegiatura\HabilitacionColegiado::usuarioActual(), $id, $antes, $despues, $origen);
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE PERSONA SET per_estado = ? WHERE per_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM PERSONA WHERE per_id = ?', [$id]);
    }

    /**
     * Revisa las 5 tablas que referencian PERSONA.per_id antes de
     * permitir el DELETE. Devuelve [nombreTabla => cantidad] solo con
     * las que tienen relaciones (para armar un mensaje claro).
     *
     * @return array<string,int>
     */
    public function contarTodasLasRelaciones(int $id): array
    {
        $tablas = [
            'colegiado' => 'COLEGIADO',
            'pago' => 'PAGO',
            'comprobante de pago' => 'COMPROBANTE_DE_PAGO',
            'deuda' => 'DEUDA',
            'inscripción a evento' => 'INSCRIPCION',
        ];

        $relaciones = [];

        foreach ($tablas as $etiqueta => $tabla) {
            $cantidad = $this->contarRelaciones($tabla, 'per_id', $id);

            if ($cantidad > 0) {
                $relaciones[$etiqueta] = $cantidad;
            }
        }

        return $relaciones;
    }
}
