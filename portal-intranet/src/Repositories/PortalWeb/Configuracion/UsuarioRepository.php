<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;
use PDOException;
use Throwable;

/**
 * Acceso a datos de usuario/PERSONA/usuario_cargo. Devuelve filas
 * crudas tal cual las espera usuarios.js -- sin normalizar.
 */
final class UsuarioRepository extends Repository
{
    /**
     * @param array{estado?:string,q?:string,rol?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        // Auto-reactiva a quien ya cumplió su suspensión -- mismo
        // efecto colateral que ya tenía api/usuarios.php en esta acción.
        $this->ejecutar('UPDATE usuario SET usu_estado = 1, usu_suspension_fin = NULL WHERE usu_estado = 2 AND usu_suspension_fin <= CURDATE()');

        $where = ['u.usu_estado != -1'];
        $parametros = [];
        $having = '';

        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'u.usu_estado = ?';
            $parametros[] = $filtros['estado'];
        }

        if (!empty($filtros['q'])) {
            $where[] = '(p.per_nombres LIKE ? OR p.per_ape_paterno LIKE ? OR p.per_ape_materno LIKE ? OR p.per_email LIKE ? OR p.per_nro_dociden LIKE ?)';
            $comodin = '%' . $filtros['q'] . '%';
            array_push($parametros, $comodin, $comodin, $comodin, $comodin, $comodin);
        }

        if (!empty($filtros['rol'])) {
            $having = ' HAVING rol LIKE ?';
            $parametros[] = '%' . $filtros['rol'] . '%';
        }

        $sql = '
            SELECT
                u.usu_id, u.usu_nombre_usuario, u.usu_estado, u.usu_ultimo_acceso, u.usu_suspension_fin,
                p.per_id, p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_email, p.per_celular, p.per_nro_dociden, p.per_foto,
                GROUP_CONCAT(c.cargo_nombre SEPARATOR \', \') AS rol
            FROM usuario u
            JOIN PERSONA p ON p.per_id = u.per_id
            LEFT JOIN usuario_cargo uc ON uc.usu_id = u.usu_id
            LEFT JOIN CARGO c ON c.cargo_id = uc.cargo_id
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY u.usu_id, p.per_id
            ' . $having . '
            ORDER BY u.usu_id DESC
        ';

        return $this->consultar($sql, $parametros);
    }

    /**
     * @param array{estado?:string,q?:string,rol?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function exportarFilas(array $filtros): array
    {
        $where = ['1=1'];
        $parametros = [];
        $having = '';

        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'u.usu_estado = ?';
            $parametros[] = $filtros['estado'];
        }

        if (!empty($filtros['q'])) {
            $where[] = '(p.per_nombres LIKE ? OR p.per_ape_paterno LIKE ? OR p.per_email LIKE ? OR p.per_nro_dociden LIKE ?)';
            $comodin = '%' . $filtros['q'] . '%';
            array_push($parametros, $comodin, $comodin, $comodin, $comodin);
        }

        if (!empty($filtros['rol'])) {
            $having = ' HAVING GROUP_CONCAT(c.cargo_nombre) LIKE ?';
            $parametros[] = '%' . $filtros['rol'] . '%';
        }

        $sql = 'SELECT p.per_nro_dociden, p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_email, p.per_celular, p.per_direccion,
            u.usu_nombre_usuario, GROUP_CONCAT(c.cargo_nombre) as roles
            FROM usuario u
            JOIN PERSONA p ON p.per_id = u.per_id
            LEFT JOIN usuario_cargo uc ON uc.usu_id = u.usu_id
            LEFT JOIN CARGO c ON c.cargo_id = uc.cargo_id
            WHERE ' . implode(' AND ', $where) . ' GROUP BY u.usu_id' . $having;

        return $this->consultar($sql, $parametros);
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        $usuario = $this->consultarUna('
            SELECT u.usu_id, u.usu_nombre_usuario, u.usu_estado, u.usu_ultimo_acceso, u.usu_suspension_fin,
                   p.per_id, p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_nro_dociden,
                   p.per_direccion, p.ubigeo_id, p.per_telefono, p.per_celular, p.per_email, p.per_genero, p.nac_nombre,
                   ub.ubigeo_dep, ub.ubigeo_prov, ub.ubigeo_dis,
                   td.tipo_dociden_nombre, td.tipo_dociden_abreviatura
            FROM usuario u
            JOIN PERSONA p ON p.per_id = u.per_id
            LEFT JOIN UBIGEO ub ON ub.ubigeo_id = p.ubigeo_id
            LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
            WHERE u.usu_id = ?
        ', [$id]);

        if ($usuario === null) {
            return null;
        }

        $cargosDetalles = $this->consultar('
            SELECT c.cargo_id, c.cargo_nombre, uc.uc_vigente_desde AS vigente_desde, uc.uc_vigente_hasta AS vigente_hasta
            FROM usuario_cargo uc
            JOIN CARGO c ON c.cargo_id = uc.cargo_id
            WHERE uc.usu_id = ?
        ', [$id]);

        $usuario['cargos_detalles'] = $cargosDetalles;
        $usuario['cargos'] = array_column($cargosDetalles, 'cargo_id');

        return $usuario;
    }

    /**
     * @param array<string,mixed> $persona
     * @param array<int,int|string> $cargos
     */
    public function crear(array $persona, string $username, string $passwordHash, int $estado, array $cargos, array $vigencias = []): int
    {
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('
                INSERT INTO PERSONA (
                    tipo_dociden_id, per_nro_dociden, per_ape_paterno, per_ape_materno, per_nombres,
                    nac_nombre, per_genero, per_direccion, ubigeo_id, per_telefono, per_celular, per_email, per_estado
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $persona['tipo_doc'],
                $persona['num_doc'],
                $persona['ape_paterno'],
                $persona['ape_materno'],
                $persona['nombres'],
                $persona['nacionalidad'],
                $persona['genero'],
                $persona['direccion'],
                $persona['ubigeo_id'],
                $persona['telefono'],
                $persona['celular'],
                $persona['email'],
                $estado,
            ]);
            $perId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare('INSERT INTO usuario (per_id, usu_nombre_usuario, usu_password, usu_estado) VALUES (?, ?, ?, ?)');
            $stmt->execute([$perId, $username, $passwordHash, $estado]);
            $usuId = (int) $pdo->lastInsertId();

            $stmtUc = $pdo->prepare('INSERT INTO usuario_cargo (usu_id, cargo_id, uc_vigente_desde, uc_vigente_hasta) VALUES (?, ?, ?, ?)');

            foreach ($cargos as $cargoId) {
                $v = $vigencias[(int) $cargoId] ?? [];
                $stmtUc->execute([$usuId, $cargoId, $v['desde'] ?? null, $v['hasta'] ?? null]);
            }

            $pdo->commit();

            return $usuId;
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }

    /**
     * Elimina un usuario. Si tiene registros vinculados (FK), hace
     * borrado lógico (usu_estado = -1) en vez de fallar -- mismo
     * criterio que ya tenía api/usuarios.php.
     */
    public function eliminar(int $id): void
    {
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT per_id FROM usuario WHERE usu_id = ?');
            $stmt->execute([$id]);
            $perId = $stmt->fetchColumn();

            if (!$perId) {
                throw new \RuntimeException('No se encontraron los datos del usuario a eliminar.');
            }

            $this->ejecutar('DELETE FROM usuario_cargo WHERE usu_id = ?', [$id]);

            $usuarioEliminado = false;

            try {
                $this->ejecutar('DELETE FROM usuario WHERE usu_id = ?', [$id]);
                $usuarioEliminado = true;
            } catch (PDOException $error) {
                if ($error->getCode() !== '23000') {
                    throw $error;
                }

                // Tiene trámites u otros registros vinculados a la
                // cuenta -- borrado lógico y se deshabilita el acceso.
                $this->ejecutar(
                    "UPDATE usuario SET usu_estado = -1, usu_password = 'DELETED_ACCOUNT' WHERE usu_id = ?",
                    [$id]
                );
            }

            if ($usuarioEliminado) {
                try {
                    $this->ejecutar('DELETE FROM PERSONA WHERE per_id = ?', [$perId]);
                } catch (PDOException $error) {
                    if ($error->getCode() !== '23000') {
                        throw $error;
                    }

                    // Está en COLEGIADO u otras tablas asociadas -- se
                    // queda la persona, sin lanzar excepción.
                }
            }

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }

    /**
     * @param array<string,mixed> $persona
     * @param array<int,int|string> $cargos
     */
    public function actualizar(int $usuId, array $persona, array $cargos, ?string $passwordHash, array $vigencias = []): void
    {
        $pdo = $this->conexion();
        $antesPersona = $this->consultarUna('SELECT p.* FROM PERSONA p INNER JOIN usuario u ON u.per_id = p.per_id WHERE u.usu_id = ?', [$usuId]) ?? [];
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('
                UPDATE PERSONA SET
                    per_direccion = ?, ubigeo_id = ?, per_telefono = ?, per_celular = ?, per_email = ?
                WHERE per_id = (SELECT per_id FROM usuario WHERE usu_id = ?)
            ');
            $stmt->execute([
                $persona['direccion'],
                $persona['ubigeo_id'],
                $persona['telefono'],
                $persona['celular'],
                $persona['email'],
                $usuId,
            ]);

            $this->ejecutar('DELETE FROM usuario_cargo WHERE usu_id = ?', [$usuId]);

            $stmtRol = $pdo->prepare('INSERT INTO usuario_cargo (usu_id, cargo_id, uc_vigente_desde, uc_vigente_hasta) VALUES (?, ?, ?, ?)');

            foreach ($cargos as $cargoId) {
                $v = $vigencias[(int) $cargoId] ?? [];
                $stmtRol->execute([$usuId, $cargoId, $v['desde'] ?? null, $v['hasta'] ?? null]);
            }

            if ($passwordHash !== null) {
                $this->ejecutar('UPDATE usuario SET usu_password = ? WHERE usu_id = ?', [$passwordHash, $usuId]);
            }

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }

        // Constancia de los datos personales que cambiaron (ver core/lib/CambiosPersona.php).
        if ($antesPersona !== []) {
            require_once PROJECT_ROOT . '/core/lib/CambiosPersona.php';
            $despuesPersona = $this->consultarUna('SELECT * FROM PERSONA WHERE per_id = ?', [(int) $antesPersona['per_id']]) ?? [];
            \CambiosPersona::registrar($pdo, \PortalIntranet\Services\Colegiatura\HabilitacionColegiado::usuarioActual(), (int) $antesPersona['per_id'], $antesPersona, $despuesPersona, 'Usuarios');
        }
    }

    public function suspender(int $id, string $fechaFin): void
    {
        $this->ejecutar('UPDATE usuario SET usu_estado = 2, usu_suspension_fin = ? WHERE usu_id = ?', [$fechaFin, $id]);
    }

    public function cambiarEstado(int $id, int $estado): void
    {
        if ($estado !== 2) {
            $this->ejecutar('UPDATE usuario SET usu_estado = ?, usu_suspension_fin = NULL WHERE usu_id = ?', [$estado, $id]);

            return;
        }

        $this->ejecutar('UPDATE usuario SET usu_estado = ? WHERE usu_id = ?', [$estado, $id]);
    }

    /** @return array{tipo_docs:array,nacionalidades:array,cargos:array,departamentos:array} */
    public function opciones(): array
    {
        return [
            'tipo_docs' => $this->consultar('SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_estado = 1'),
            'nacionalidades' => $this->consultar('SELECT nac_nombre FROM NACIONALIDAD WHERE nac_estado = 1'),
            'cargos' => $this->consultar('SELECT cargo_id, cargo_nombre FROM CARGO WHERE cargo_estado = 1'),
            'departamentos' => $this->consultar('SELECT DISTINCT ubigeo_dep FROM UBIGEO ORDER BY ubigeo_dep'),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function provincias(string $departamento): array
    {
        return $this->consultar('SELECT DISTINCT ubigeo_prov FROM UBIGEO WHERE ubigeo_dep = ? ORDER BY ubigeo_prov', [$departamento]);
    }

    /** @return array<int,array<string,mixed>> */
    public function distritos(string $departamento, string $provincia): array
    {
        return $this->consultar('SELECT ubigeo_id, ubigeo_dis FROM UBIGEO WHERE ubigeo_dep = ? AND ubigeo_prov = ? ORDER BY ubigeo_dis', [$departamento, $provincia]);
    }
}
