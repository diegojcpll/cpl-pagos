<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de Identidad visual: CDL_DATOS_GENERALES (contacto +
 * logos), CDL_REDES_SOCIALES/REDES_SOCIALES, SIMBOLOGIA, CDL_COLORES y
 * PREGUNTAS_FRECUENTES. Cada método es una sola operación de BD; la
 * orquestación completa (transacción, subida de archivos, diffs de
 * qué crear/actualizar/eliminar) vive en IdentidadVisualService, igual
 * que ya hacía api/configuracion.php.
 */
final class IdentidadVisualRepository extends Repository
{
    // ── Contacto + logos (CDL_DATOS_GENERALES) ──────────────

    /** @return array<string,mixed>|null */
    public function obtenerContacto(): ?array
    {
        return $this->consultarUna('SELECT * FROM CDL_DATOS_GENERALES LIMIT 1');
    }

    public function crearContacto(
        string $direccion,
        string $email,
        string $telefono,
        string $celular,
        string $horario,
        string $logoPrincipal,
        string $logoOscuro,
        string $favicon
    ): int {
        $this->ejecutar(
            'INSERT INTO CDL_DATOS_GENERALES (cdl_direccion_fiscal, cdl_email, cdl_telefono, cdl_celular, cdl_horario_atencion, cdl_logo_principal, cdl_logo_oscuro, cdl_favicon, cdl_estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [$direccion, $email, $telefono, $celular, $horario, $logoPrincipal, $logoOscuro, $favicon]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizarContacto(
        int $cdlId,
        string $direccion,
        string $email,
        string $telefono,
        string $celular,
        string $horario,
        string $logoPrincipal,
        string $logoOscuro,
        string $favicon
    ): void {
        $this->ejecutar(
            'UPDATE CDL_DATOS_GENERALES
             SET cdl_direccion_fiscal = ?, cdl_email = ?, cdl_telefono = ?, cdl_celular = ?,
                 cdl_horario_atencion = ?, cdl_logo_principal = ?, cdl_logo_oscuro = ?, cdl_favicon = ?
             WHERE cdl_id = ?',
            [$direccion, $email, $telefono, $celular, $horario, $logoPrincipal, $logoOscuro, $favicon, $cdlId]
        );
    }

    // ── Redes sociales ───────────────────────────────────────

    /** @return array<int,array<string,mixed>> */
    public function obtenerRedes(): array
    {
        return $this->consultar('
            SELECT crs.*, rs.rs_nombre as nombre, rs.rs_icono_ruta as icono_ruta
            FROM CDL_REDES_SOCIALES crs
            JOIN REDES_SOCIALES rs ON crs.rs_id = rs.rs_id
            ORDER BY crs.cdlrs_orden ASC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerRedesDisponibles(): array
    {
        return $this->consultar('
            SELECT rs_id, rs_nombre AS nombre, rs_abreviatura AS abreviatura, rs_uso AS uso, rs_icono_ruta AS icono_ruta, rs_estado AS estado
            FROM REDES_SOCIALES
            ORDER BY rs_nombre ASC
        ');
    }

    /** @return array<string,array{cdlrs_id:int,rs_id:int}> mapa por nombre en minúsculas */
    public function obtenerRedesActualesPorCdlId(int $cdlId): array
    {
        $filas = $this->consultar('
            SELECT crs.cdlrs_id, rs.rs_nombre, rs.rs_id
            FROM CDL_REDES_SOCIALES crs
            JOIN REDES_SOCIALES rs ON crs.rs_id = rs.rs_id
            WHERE crs.cdl_id = ?
        ', [$cdlId]);

        $actuales = [];

        foreach ($filas as $fila) {
            $actuales[strtolower(trim((string) $fila['rs_nombre']))] = [
                'cdlrs_id' => (int) $fila['cdlrs_id'],
                'rs_id' => (int) $fila['rs_id'],
            ];
        }

        return $actuales;
    }

    public function buscarRedSocialIdPorNombre(string $nombreKey): ?int
    {
        $fila = $this->consultarUna('SELECT rs_id FROM REDES_SOCIALES WHERE LOWER(TRIM(rs_nombre)) = ? LIMIT 1', [$nombreKey]);

        return $fila !== null ? (int) $fila['rs_id'] : null;
    }

    public function crearRedSocial(string $nombre, string $iconoRuta): int
    {
        $this->ejecutar('INSERT INTO REDES_SOCIALES (rs_nombre, rs_icono_ruta, rs_estado) VALUES (?, ?, 1)', [$nombre, $iconoRuta]);

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizarIconoRedSocial(int $rsId, string $iconoRuta): void
    {
        $this->ejecutar('UPDATE REDES_SOCIALES SET rs_icono_ruta = ? WHERE rs_id = ?', [$iconoRuta, $rsId]);
    }

    public function actualizarCdlRedSocial(int $cdlrsId, int $rsId, string $url, int $orden, int $visible): void
    {
        $this->ejecutar(
            'UPDATE CDL_REDES_SOCIALES SET rs_id = ?, cdlrs_enlace = ?, cdlrs_orden = ?, cdlrs_estado = ? WHERE cdlrs_id = ?',
            [$rsId, $url, $orden, $visible, $cdlrsId]
        );
    }

    public function crearCdlRedSocial(int $cdlId, int $rsId, string $url, int $orden, int $visible): void
    {
        $this->ejecutar(
            'INSERT INTO CDL_REDES_SOCIALES (cdl_id, rs_id, cdlrs_enlace, cdlrs_orden, cdlrs_estado) VALUES (?, ?, ?, ?, ?)',
            [$cdlId, $rsId, $url, $orden, $visible]
        );
    }

    public function eliminarCdlRedSocial(int $cdlrsId): void
    {
        $this->ejecutar('DELETE FROM CDL_REDES_SOCIALES WHERE cdlrs_id = ?', [$cdlrsId]);
    }

    // ── Simbología ───────────────────────────────────────────

    /** @return array<int,array<string,mixed>> */
    public function obtenerSimbologiaRaw(): array
    {
        return $this->consultar('SELECT * FROM SIMBOLOGIA ORDER BY sim_id ASC');
    }

    /** @return array<int,array{sim_id:int,sim_ruta_imagen:?string}> mapa por sim_id */
    public function obtenerSimbologiaActual(): array
    {
        $filas = $this->consultar('SELECT sim_id, sim_ruta_imagen FROM SIMBOLOGIA');
        $actuales = [];

        foreach ($filas as $fila) {
            $actuales[(int) $fila['sim_id']] = $fila;
        }

        return $actuales;
    }

    public function actualizarSimbolo(int $simId, string $nombre, string $descripcion, string $abreviatura, string $rutaImagen, int $estado, string $valorHex): void
    {
        $this->ejecutar(
            'UPDATE SIMBOLOGIA SET sim_nombre = ?, sim_descripcion = ?, sim_abreviatura = ?, sim_ruta_imagen = ?, sim_estado = ?, sim_valor_hex = ? WHERE sim_id = ?',
            [$nombre, $descripcion, $abreviatura, $rutaImagen, $estado, $valorHex, $simId]
        );
    }

    public function crearSimbolo(string $nombre, string $descripcion, string $abreviatura, string $rutaImagen, int $estado, string $valorHex): int
    {
        $this->ejecutar(
            'INSERT INTO SIMBOLOGIA (sim_nombre, sim_descripcion, sim_abreviatura, sim_ruta_imagen, sim_estado, sim_valor_hex) VALUES (?, ?, ?, ?, ?, ?)',
            [$nombre, $descripcion, $abreviatura, $rutaImagen, $estado, $valorHex]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function eliminarSimbolo(int $simId): void
    {
        $this->ejecutar('DELETE FROM SIMBOLOGIA WHERE sim_id = ?', [$simId]);
    }

    // ── Colores ──────────────────────────────────────────────

    /** @return array<int,array<string,mixed>> */
    public function obtenerColores(): array
    {
        return $this->consultar('SELECT * FROM CDL_COLORES');
    }

    /** @return array<string,int> mapa "seccion|campo" => color_id */
    public function obtenerColoresActuales(int $cdlId): array
    {
        $filas = $this->consultar('SELECT color_id, seccion, campo FROM CDL_COLORES WHERE cdl_id = ?', [$cdlId]);
        $actuales = [];

        foreach ($filas as $fila) {
            $actuales[$fila['seccion'] . '|' . $fila['campo']] = (int) $fila['color_id'];
        }

        return $actuales;
    }

    public function actualizarColor(int $colorId, string $valor): void
    {
        $this->ejecutar('UPDATE CDL_COLORES SET valor_hex = ? WHERE color_id = ?', [$valor, $colorId]);
    }

    public function crearColor(int $cdlId, string $seccion, string $campo, string $valor): void
    {
        $this->ejecutar('INSERT INTO CDL_COLORES (cdl_id, seccion, campo, valor_hex) VALUES (?, ?, ?, ?)', [$cdlId, $seccion, $campo, $valor]);
    }

    // ── Preguntas frecuentes ─────────────────────────────────

    /** @return array<int,array<string,mixed>> */
    public function obtenerFaqs(): array
    {
        return $this->consultar('SELECT * FROM PREGUNTAS_FRECUENTES ORDER BY pf_id ASC');
    }

    /** @return array<int,bool> mapa pf_id => true, para saber cuáles borrar */
    public function obtenerFaqsActuales(): array
    {
        $filas = $this->consultar('SELECT pf_id FROM PREGUNTAS_FRECUENTES');
        $actuales = [];

        foreach ($filas as $fila) {
            $actuales[(int) $fila['pf_id']] = true;
        }

        return $actuales;
    }

    public function actualizarFaq(int $pfId, string $pregunta, string $respuesta, int $estado): void
    {
        $this->ejecutar(
            'UPDATE PREGUNTAS_FRECUENTES SET pf_nombre_pregunta = ?, pf_nombre_respuesta = ?, pf_estado = ? WHERE pf_id = ?',
            [$pregunta, $respuesta, $estado, $pfId]
        );
    }

    public function crearFaq(string $pregunta, string $respuesta, int $estado): int
    {
        $this->ejecutar(
            'INSERT INTO PREGUNTAS_FRECUENTES (pf_nombre_pregunta, pf_nombre_respuesta, pf_estado) VALUES (?, ?, ?)',
            [$pregunta, $respuesta, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function eliminarFaq(int $pfId): void
    {
        $this->ejecutar('DELETE FROM PREGUNTAS_FRECUENTES WHERE pf_id = ?', [$pfId]);
    }
}
