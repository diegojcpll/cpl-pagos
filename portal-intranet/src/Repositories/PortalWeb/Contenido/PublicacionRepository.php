<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Contenido;

use PortalIntranet\Shared\Repository;

/**
 * Publicaciones del portal (noticias, eventos, convenios, cursos,
 * reconocimientos, misión/visión institucional, junta directiva,
 * galería de decanos, etc. -- 14 tipos vía tipo_contenido). Migrado
 * desde api/publicaciones.php.
 *
 * Cada tipo de publicación (pub_tc_id) tiene sus propios "campos"
 * dinámicos (tipo_campo/publicacion_campo_valor) además de las
 * columnas fijas de `publicacion`; los tipos 9 (misión/visión) y 10
 * (junta directiva) además tienen tablas satélite propias.
 */
final class PublicacionRepository extends Repository
{
    /**
     * @param array{tipo?:string,estado?:string,q?:string,orden?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        $where = ['1=1'];
        $parametros = [];

        if (!empty($filtros['tipo'])) {
            $where[] = 'tc.tc_nombre = ?';
            $parametros[] = $filtros['tipo'];
        }
        if (!empty($filtros['estado'])) {
            $where[] = 'p.pub_estado = ?';
            $parametros[] = $filtros['estado'];
        }
        if (!empty($filtros['q'])) {
            $where[] = 'p.pub_titulo LIKE ?';
            $parametros[] = '%' . $filtros['q'] . '%';
        }

        $orden = match ($filtros['orden'] ?? 'fecha-desc') {
            'fecha-asc' => 'p.pub_fecha_pub ASC',
            'titulo-asc' => 'p.pub_titulo ASC',
            'titulo-desc' => 'p.pub_titulo DESC',
            'vistas-desc' => 'p.pub_vistas DESC',
            default => 'COALESCE(p.pub_fecha_pub, p.pub_created_at) DESC',
        };

        $filas = $this->consultar(
            "SELECT
                p.pub_id, p.pub_titulo, p.pub_extracto, p.pub_estado,
                p.pub_destacado, p.pub_publico, p.pub_vistas,
                p.pub_fecha_pub, p.pub_created_at,
                tc.tc_id AS tipo_id, tc.tc_nombre AS tipo_nombre, tc.tc_slug,
                COALESCE(u.usu_nombre_usuario, 'Administrador') AS autor_nombre
             FROM publicacion p
             JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
             LEFT JOIN usuario u ON u.usu_id = p.pub_autor_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY $orden",
            $parametros
        );

        if ($filas === []) {
            return $filas;
        }

        $ids = array_column($filas, 'pub_id');
        $marcadores = implode(',', array_fill(0, count($ids), '?'));

        $etiquetasPorPub = [];
        foreach ($this->consultar(
            "SELECT pe.pe_pub_id, e.eti_id, e.eti_nombre
             FROM publicacion_etiqueta pe
             JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
             WHERE pe.pe_pub_id IN ($marcadores)",
            $ids
        ) as $eti) {
            $etiquetasPorPub[$eti['pe_pub_id']][] = ['eti_id' => $eti['eti_id'], 'eti_nombre' => $eti['eti_nombre']];
        }

        foreach ($filas as &$fila) {
            $fila['etiquetas'] = $etiquetasPorPub[$fila['pub_id']] ?? [];
        }
        unset($fila);

        return $filas;
    }

    /** @return array<string,mixed>|null */
    public function obtenerBase(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT p.*, tc.tc_nombre AS tipo_nombre, tc.tc_id AS tipo_id, tc.tc_slug
             FROM publicacion p
             JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
             WHERE p.pub_id = ?',
            [$id]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerCampos(int $pubId, int $tcId): array
    {
        return $this->consultar(
            'SELECT tc.tcam_id, tc.tcam_nombre, tc.tcam_tipo, tc.tcam_requerido, tc.tcam_orden,
                    pcv.pcv_valor, pcv.col_id
             FROM tipo_campo tc
             LEFT JOIN publicacion_campo_valor pcv
                    ON pcv.pcv_tcam_id = tc.tcam_id AND pcv.pcv_pub_id = ?
             WHERE tc.tcam_tc_id = ?
             ORDER BY tc.tcam_orden',
            [$pubId, $tcId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerEtiquetas(int $pubId): array
    {
        return $this->consultar(
            'SELECT e.eti_id, e.eti_nombre
             FROM publicacion_etiqueta pe
             JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
             WHERE pe.pe_pub_id = ?',
            [$pubId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerMultimedia(int $pubId): array
    {
        $portada = $this->consultarUna(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'publicacion_multimedia' AND COLUMN_NAME = 'pm_portada' LIMIT 1"
        ) !== null;

        return $this->consultar(
            'SELECT m.*' . ($portada ? ', pm.pm_portada' : ', 0 AS pm_portada') . '
             FROM publicacion_multimedia pm
             JOIN multimedia m ON m.med_id = pm.pm_med_id
             WHERE pm.pm_pub_id = ?',
            [$pubId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerJuntaMiembros(int $pubId): array
    {
        return $this->consultar(
            'SELECT jdm_id, col_id, cargo_id, jdm_nombre, jdm_cargo, jdm_foto_ruta, jdm_orden
             FROM junta_directiva_miembro
             WHERE jdm_pub_id = ?
             ORDER BY jdm_orden',
            [$pubId]
        );
    }

    /** @return array<int,array<string,mixed>> con 'periodos' anidado */
    public function obtenerGaleriaDecanos(int $pubId): array
    {
        $decanos = $this->consultar(
            'SELECT gd_id, col_id, gd_nombre, gd_foto_ruta, gd_orden
             FROM galeria_decano
             WHERE gd_pub_id = ?
             ORDER BY gd_orden',
            [$pubId]
        );

        foreach ($decanos as &$decano) {
            $decano['periodos'] = $this->consultar(
                'SELECT gdp_id, gdp_periodo, gdp_orden
                 FROM galeria_decano_periodo
                 WHERE gdp_gd_id = ?
                 ORDER BY gdp_orden',
                [$decano['gd_id']]
            );
        }
        unset($decano);

        return $decanos;
    }

    public function obtenerNombrePeriodo(int $perioId): string
    {
        $fila = $this->consultarUna('SELECT perio_nombre FROM PERIODO WHERE perio_id = ?', [$perioId]);

        return $fila['perio_nombre'] ?? '';
    }

    /** @return array<string,mixed>|null */
    public function obtenerContenidoInstitucional(int $pubId): ?array
    {
        return $this->consultarUna(
            'SELECT ci.*, mm.med_ruta AS mision_foto, mv.med_ruta AS vision_foto
             FROM contenido_institucional ci
             LEFT JOIN multimedia mm ON ci.ci_mision_med_id = mm.med_id
             LEFT JOIN multimedia mv ON ci.ci_vision_med_id = mv.med_id
             WHERE ci.ci_pub_id = ?',
            [$pubId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerValoresInstitucionales(int $pubId): array
    {
        return $this->consultar(
            'SELECT * FROM VALOR_INSTITUCIONAL WHERE vi_pub_id = ? AND vi_activo = 1 ORDER BY vi_orden ASC',
            [$pubId]
        );
    }

    /** @param array{pub_tc_id:int,pub_titulo:string,pub_extracto:string,pub_contenido:string,pub_estado:string,pub_destacado:int,pub_publico:int,pub_fecha_pub:?string,ce_id:?int} $datos */
    public function crear(array $datos): int
    {
        $this->ejecutar(
            'INSERT INTO publicacion
                (pub_tc_id, pub_titulo, pub_extracto, pub_contenido,
                 pub_estado, pub_destacado, pub_publico, pub_fecha_pub, ce_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $datos['pub_tc_id'], $datos['pub_titulo'], $datos['pub_extracto'], $datos['pub_contenido'],
                $datos['pub_estado'], $datos['pub_destacado'], $datos['pub_publico'], $datos['pub_fecha_pub'], $datos['ce_id'],
            ]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    /** @param array{pub_id:int,pub_tc_id:int,pub_titulo:string,pub_extracto:string,pub_contenido:string,pub_estado:string,pub_destacado:int,pub_publico:int,pub_fecha_pub:?string,ce_id:?int} $datos */
    public function actualizar(array $datos): void
    {
        $this->ejecutar(
            'UPDATE publicacion SET
                pub_tc_id = ?, pub_titulo = ?, pub_extracto = ?, pub_contenido = ?,
                pub_estado = ?, pub_destacado = ?, pub_publico = ?, pub_fecha_pub = ?, ce_id = ?
             WHERE pub_id = ?',
            [
                $datos['pub_tc_id'], $datos['pub_titulo'], $datos['pub_extracto'], $datos['pub_contenido'],
                $datos['pub_estado'], $datos['pub_destacado'], $datos['pub_publico'], $datos['pub_fecha_pub'], $datos['ce_id'],
                $datos['pub_id'],
            ]
        );
    }

    public function actualizarAnio(int $pubId, int $anio): void
    {
        $this->ejecutar('UPDATE publicacion SET pub_anio = ? WHERE pub_id = ?', [$anio, $pubId]);
    }

    public function actualizarPeriodo(int $pubId, int $perioId): void
    {
        $this->ejecutar('UPDATE publicacion SET perio_id = ? WHERE pub_id = ?', [$perioId, $pubId]);
    }

    public function existeOtroConAnio(int $anio, int $pubIdExcluir): bool
    {
        $fila = $this->consultarUna(
            'SELECT pub_id FROM publicacion WHERE pub_tc_id = 9 AND pub_anio = ? AND pub_id != ?',
            [$anio, $pubIdExcluir]
        );

        return $fila !== null;
    }

    public function existe(int $pubId): bool
    {
        return $this->consultarUna('SELECT pub_id FROM publicacion WHERE pub_id = ?', [$pubId]) !== null;
    }

    public function cambiarEstado(int $pubId, string $estado): void
    {
        $this->ejecutar('UPDATE publicacion SET pub_estado = ? WHERE pub_id = ?', [$estado, $pubId]);
    }

    /** @param array<int,int> $ids */
    public function cambiarEstadoMultiple(array $ids, string $estado): int
    {
        $marcadores = implode(',', array_fill(0, count($ids), '?'));

        return $this->ejecutar(
            "UPDATE publicacion SET pub_estado = ?, pub_updated_at = NOW() WHERE pub_id IN ($marcadores)",
            [$estado, ...$ids]
        )->rowCount();
    }

    public function sumarVista(int $pubId): void
    {
        $this->ejecutar('UPDATE publicacion SET pub_vistas = pub_vistas + 1 WHERE pub_id = ?', [$pubId]);
    }

    public function eliminar(int $pubId): int
    {
        return $this->ejecutar('DELETE FROM publicacion WHERE pub_id = ?', [$pubId])->rowCount();
    }

    /** @param array<int,int> $ids */
    public function eliminarMultiple(array $ids): int
    {
        $marcadores = implode(',', array_fill(0, count($ids), '?'));

        return $this->ejecutar("DELETE FROM publicacion WHERE pub_id IN ($marcadores)", $ids)->rowCount();
    }

    /** @return array<string,mixed>|null fila completa de `publicacion` */
    public function obtenerFila(int $pubId): ?array
    {
        return $this->consultarUna('SELECT * FROM publicacion WHERE pub_id = ?', [$pubId]);
    }

    /** @param array{pub_tc_id:mixed,pub_titulo:string,pub_extracto:string,pub_contenido:string,pub_destacado:int,pub_publico:int,pub_fecha_pub:?string,ce_id:?int} $original */
    public function crearCopia(array $original): int
    {
        $this->ejecutar(
            "INSERT INTO publicacion
                (pub_tc_id, pub_titulo, pub_extracto, pub_contenido,
                 pub_estado, pub_destacado, pub_publico, pub_fecha_pub, ce_id)
             VALUES (?, ?, ?, ?, 'borrador', ?, ?, ?, ?)",
            [
                $original['pub_tc_id'], '[Copia] ' . $original['pub_titulo'],
                $original['pub_extracto'], $original['pub_contenido'],
                $original['pub_destacado'], $original['pub_publico'], $original['pub_fecha_pub'], $original['ce_id'],
            ]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerCamposValor(int $pubId): array
    {
        return $this->consultar('SELECT * FROM publicacion_campo_valor WHERE pcv_pub_id = ?', [$pubId]);
    }

    public function copiarCampoValor(int $nuevoPubId, int $tcamId, ?string $valor): void
    {
        $this->ejecutar(
            'INSERT INTO publicacion_campo_valor (pcv_pub_id, pcv_tcam_id, pcv_valor) VALUES (?, ?, ?)',
            [$nuevoPubId, $tcamId, $valor]
        );
    }

    /** @return array<int,int> */
    public function obtenerEtiquetaIds(int $pubId): array
    {
        return array_map('intval', array_column($this->consultar('SELECT pe_eti_id FROM publicacion_etiqueta WHERE pe_pub_id = ?', [$pubId]), 'pe_eti_id'));
    }

    /** @return array<int,int> */
    public function obtenerMultimediaIds(int $pubId): array
    {
        return array_map('intval', array_column($this->consultar('SELECT pm_med_id FROM publicacion_multimedia WHERE pm_pub_id = ?', [$pubId]), 'pm_med_id'));
    }

    // ── Campos dinámicos (tipo_campo / publicacion_campo_valor) ──────

    /** @return array<string,int> [nombre_lower => tcam_id] */
    public function mapaCamposPorNombre(int $tcId): array
    {
        $mapa = [];
        foreach ($this->consultar('SELECT tcam_id, tcam_nombre FROM tipo_campo WHERE tcam_tc_id = ?', [$tcId]) as $fila) {
            $mapa[strtolower(trim($fila['tcam_nombre']))] = (int) $fila['tcam_id'];
        }

        return $mapa;
    }

    public function crearCampoDinamico(int $tcId, string $nombre): int
    {
        $this->ejecutar(
            "INSERT INTO tipo_campo (tcam_tc_id, tcam_nombre, tcam_tipo, tcam_requerido, tcam_orden)
             VALUES (?, ?, 'texto', 0, 99)",
            [$tcId, $nombre]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function guardarCampoValor(int $pubId, int $tcamId, string $valor, ?int $colId): void
    {
        $this->ejecutar(
            'INSERT INTO publicacion_campo_valor (pcv_pub_id, pcv_tcam_id, pcv_valor, col_id)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE pcv_valor = VALUES(pcv_valor), col_id = VALUES(col_id)',
            [$pubId, $tcamId, $valor, $colId]
        );
    }

    public function borrarCamposValor(int $pubId): void
    {
        $this->ejecutar('DELETE FROM publicacion_campo_valor WHERE pcv_pub_id = ?', [$pubId]);
    }

    // ── Etiquetas ──────────────────────────────────────────────────

    public function vincularEtiqueta(int $pubId, int $etiId): void
    {
        $this->ejecutar('INSERT IGNORE INTO publicacion_etiqueta (pe_pub_id, pe_eti_id) VALUES (?, ?)', [$pubId, $etiId]);
    }

    public function borrarEtiquetas(int $pubId): void
    {
        $this->ejecutar('DELETE FROM publicacion_etiqueta WHERE pe_pub_id = ?', [$pubId]);
    }

    // ── Multimedia (copia, usada solo al duplicar) ──────────────────

    public function vincularMultimediaIgnorar(int $pubId, int $medId): void
    {
        $this->ejecutar('INSERT IGNORE INTO publicacion_multimedia (pm_pub_id, pm_med_id) VALUES (?, ?)', [$pubId, $medId]);
    }

    // ── Junta directiva ──────────────────────────────────────────────

    public function borrarJuntaMiembros(int $pubId): void
    {
        $this->ejecutar('DELETE FROM junta_directiva_miembro WHERE jdm_pub_id = ?', [$pubId]);
    }

    public function crearJuntaMiembro(int $pubId, ?int $colId, ?int $cargoId, string $nombre, string $cargo, string $fotoRuta, int $orden): void
    {
        $this->ejecutar(
            'INSERT INTO junta_directiva_miembro
                (jdm_pub_id, col_id, cargo_id, jdm_nombre, jdm_cargo, jdm_foto_ruta, jdm_orden)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$pubId, $colId, $cargoId, $nombre, $cargo, $fotoRuta, $orden]
        );
    }

    // ── Galería de decanos ────────────────────────────────────────────

    public function borrarGaleriaDecanos(int $pubId): void
    {
        $this->ejecutar('DELETE FROM galeria_decano WHERE gd_pub_id = ?', [$pubId]);
    }

    public function crearDecano(int $pubId, ?int $colId, string $nombre, string $fotoRuta, int $orden): int
    {
        $this->ejecutar(
            'INSERT INTO galeria_decano (gd_pub_id, col_id, gd_nombre, gd_foto_ruta, gd_orden) VALUES (?, ?, ?, ?, ?)',
            [$pubId, $colId, $nombre, $fotoRuta, $orden]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function crearDecanoPeriodo(int $gdId, string $periodo, int $orden): void
    {
        $this->ejecutar(
            'INSERT INTO galeria_decano_periodo (gdp_gd_id, gdp_periodo, gdp_orden) VALUES (?, ?, ?)',
            [$gdId, $periodo, $orden]
        );
    }

    // ── Contenido institucional (tipo 9: misión/visión/valores) ──────

    /** @return array<string,mixed>|null */
    public function obtenerContenidoInstitucionalCrudo(int $pubId): ?array
    {
        return $this->consultarUna('SELECT ci_id FROM contenido_institucional WHERE ci_pub_id = ?', [$pubId]);
    }

    public function actualizarContenidoInstitucional(int $pubId, array $c): void
    {
        $this->ejecutar(
            'UPDATE contenido_institucional SET
                ci_mision_titulo = ?, ci_mision_subtitulo = ?, ci_mision_texto = ?, ci_mision_med_id = ?,
                ci_vision_titulo = ?, ci_vision_subtitulo = ?, ci_vision_texto = ?, ci_vision_med_id = ?, ci_valores_descripcion = ?
             WHERE ci_pub_id = ?',
            [
                $c['mision_titulo'], $c['mision_subtitulo'], $c['mision_texto'], $c['mision_med_id'],
                $c['vision_titulo'], $c['vision_subtitulo'], $c['vision_texto'], $c['vision_med_id'],
                $c['valores_descripcion'], $pubId,
            ]
        );
    }

    public function crearContenidoInstitucional(int $pubId, array $c): void
    {
        $this->ejecutar(
            'INSERT INTO contenido_institucional
                (ci_pub_id, ci_mision_titulo, ci_mision_subtitulo, ci_mision_texto, ci_mision_med_id,
                 ci_vision_titulo, ci_vision_subtitulo, ci_vision_texto, ci_vision_med_id, ci_valores_descripcion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $pubId,
                $c['mision_titulo'], $c['mision_subtitulo'], $c['mision_texto'], $c['mision_med_id'],
                $c['vision_titulo'], $c['vision_subtitulo'], $c['vision_texto'], $c['vision_med_id'],
                $c['valores_descripcion'],
            ]
        );
    }

    public function borrarValoresInstitucionales(int $pubId): void
    {
        $this->ejecutar('DELETE FROM VALOR_INSTITUCIONAL WHERE vi_pub_id = ?', [$pubId]);
    }

    public function crearValorInstitucional(int $pubId, string $icono, string $titulo, string $texto, int $orden): void
    {
        $this->ejecutar(
            'INSERT INTO VALOR_INSTITUCIONAL (vi_pub_id, vi_icono, vi_titulo, vi_texto, vi_orden, vi_activo)
             VALUES (?, ?, ?, ?, ?, 1)',
            [$pubId, $icono, $titulo, $texto, $orden]
        );
    }
}
