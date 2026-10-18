<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de TIPO_DOC_IDENTIDAD (tipo_dociden_id es la PK manual, código SUNAT de 1 carácter). */
final class TipoDocumentoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura, tipo_dociden_estado,
                    tipo_dociden_long_min, tipo_dociden_long_max, tipo_dociden_solo_numeros
             FROM TIPO_DOC_IDENTIDAD ORDER BY tipo_dociden_estado DESC, tipo_dociden_nombre ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(string $id): ?array
    {
        return $this->consultarUna(
            'SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura, tipo_dociden_estado,
                    tipo_dociden_long_min, tipo_dociden_long_max, tipo_dociden_solo_numeros
             FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_id = ? LIMIT 1',
            [$id]
        );
    }

    public function crear(string $id, string $nombre, string $abreviatura, int $min = 1, int $max = 20, bool $soloNumeros = false): void
    {
        $this->ejecutar(
            'INSERT INTO TIPO_DOC_IDENTIDAD (tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura, tipo_dociden_estado, tipo_dociden_long_min, tipo_dociden_long_max, tipo_dociden_solo_numeros) VALUES (?, ?, ?, 1, ?, ?, ?)',
            [$id, $nombre, $abreviatura !== '' ? $abreviatura : null, $min, $max, $soloNumeros ? 1 : 0]
        );
    }

    public function actualizar(string $id, string $nombre, string $abreviatura, int $min = 1, int $max = 20, bool $soloNumeros = false): void
    {
        $this->ejecutar(
            'UPDATE TIPO_DOC_IDENTIDAD SET tipo_dociden_nombre = ?, tipo_dociden_abreviatura = ?, tipo_dociden_long_min = ?, tipo_dociden_long_max = ?, tipo_dociden_solo_numeros = ? WHERE tipo_dociden_id = ?',
            [$nombre, $abreviatura !== '' ? $abreviatura : null, $min, $max, $soloNumeros ? 1 : 0, $id]
        );
    }

    public function cambiarEstado(string $id, string $estado): void
    {
        $this->ejecutar('UPDATE TIPO_DOC_IDENTIDAD SET tipo_dociden_estado = ? WHERE tipo_dociden_id = ?', [$estado, $id]);
    }

    public function eliminar(string $id): void
    {
        $this->ejecutar('DELETE FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_id = ?', [$id]);
    }

    /**
     * PERSONA.tipo_dociden_id y FAMILIAR.tipo_dociden_id referencian esta
     * tabla. Devuelve [nombreTabla => cantidad] solo con las que tienen
     * relaciones (para armar un mensaje claro).
     *
     * @return array<string,int>
     */
    public function contarTodasLasRelaciones(string $id): array
    {
        $tablas = ['persona' => 'PERSONA', 'familiar' => 'FAMILIAR'];
        $relaciones = [];

        foreach ($tablas as $etiqueta => $tabla) {
            $cantidad = $this->contarRelaciones($tabla, 'tipo_dociden_id', $id);

            if ($cantidad > 0) {
                $relaciones[$etiqueta] = $cantidad;
            }
        }

        return $relaciones;
    }
}
