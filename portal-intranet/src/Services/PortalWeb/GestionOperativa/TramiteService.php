<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\PortalWeb\GestionOperativa\TramiteRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Orquesta tramite + TRAMITE_COLEGIATURA. Migrado desde api/tramites.php. */
final class TramiteService
{
    public function __construct(private readonly TramiteRepository $repositorio)
    {
    }

    /** @return array{data:array<int,array<string,mixed>>,stats:array<string,int>} */
    public function listar(): array
    {
        $this->repositorio->autoObservarVencidos();

        $filas = $this->repositorio->listar();

        $stats = ['Pendiente' => 0, 'En revisión' => 0, 'Observados' => 0, 'Rechazados' => 0, 'Aprobados' => 0];

        $data = array_map(function (array $item) use (&$stats): array {
            $estado = (string) ($item['tra_estado'] ?? 'Pendiente');
            if (isset($stats[$estado])) {
                $stats[$estado]++;
            }

            $costo = !empty($item['tra_costo']) && (float) $item['tra_costo'] > 0
                ? number_format((float) $item['tra_costo'], 2, '.', '')
                : (str_contains(mb_strtolower((string) ($item['tipo_tramite'] ?? ''), 'UTF-8'), 'colegiatura')
                    ? '1000.00'
                    : number_format((float) ($item['tit_monto'] ?? 0), 2, '.', ''));

            return [
                'id' => (int) $item['tra_id'],
                'usuario_id' => (int) $item['tra_usuario_id'],
                'es_postulante' => empty($item['tra_usuario_id']) && !empty($item['tc_id']),
                'solicitante' => $item['solicitante'] ?? '',
                'documento_identidad' => $item['documento_identidad'] ?? '-',
                'direccion' => $item['direccion'] ?? '-',
                'tipo_tramite' => $item['tipo_tramite'] ?? '',
                'grupo' => $item['tit_grupo'] ?? '',
                'titulo' => $item['tra_titulo'] ?? '',
                'asunto' => $item['asunto'] ?? '',
                'estado' => $estado,
                'costo' => $costo,
                'archivo_path' => $item['tra_archivo_path'] ?? '',
                'comentarios' => $item['tra_comentarios'] ?? '',
                'fecha_creacion' => $item['tra_fecha_creacion'] ?? '',
                'fecha_actualizacion' => $item['tra_fecha_actualizacion'] ?? '',
                'fecha_limite' => $item['fecha_limite'] ?? '',
            ];
        }, $filas);

        return [
            'data' => $data,
            'stats' => [
                'total' => count($filas),
                'pendientes' => $stats['Pendiente'],
                'en_revision' => $stats['En revisión'],
                'observados' => $stats['Observados'],
                'rechazados' => $stats['Rechazados'],
                'aprobados' => $stats['Aprobados'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    public function detalle(int $id): array
    {
        if ($id <= 0) {
            throw new ValidationException('ID de trámite inválido.');
        }

        $tramite = $this->repositorio->buscarPorId($id);

        if ($tramite === null) {
            throw new RegistroNoEncontradoException('Trámite no encontrado.');
        }

        $usuarioId = (int) ($tramite['tra_usuario_id'] ?? 0);
        $archivoPathGeneral = (string) ($tramite['tra_archivo_path'] ?? '');

        $colegiatura = $this->repositorio->buscarColegiaturaPorTramite($id, $archivoPathGeneral);
        $esColegiatura = $colegiatura !== null;

        $colegiado = null;
        if (!$esColegiatura && $usuarioId > 0) {
            $colegiado = $this->repositorio->buscarColegiadoPorUsuario($usuarioId);

            if ($colegiado === null) {
                $colegiado = $this->repositorio->buscarClientePorId($usuarioId);
            }
        }

        $solicitanteNombre = 'Postulante Público';
        $docIdentidad = '-';
        $direccionGen = '-';

        if ($esColegiatura) {
            $nombreComp = trim(($colegiatura['per_nombres'] ?? '') . ' ' . ($colegiatura['per_ape_paterno'] ?? '') . ' ' . ($colegiatura['per_ape_materno'] ?? ''));
            if ($nombreComp !== '') {
                $solicitanteNombre = $nombreComp;
            }
            $docIdentidad = $colegiatura['per_nro_dociden'] ?? '-';
            $direccionGen = $colegiatura['per_direccion'] ?? '-';
        } elseif ($colegiado !== null) {
            $solicitanteNombre = trim($colegiado['solicitante'] ?? '') !== '' ? $colegiado['solicitante'] : 'Cliente #' . $usuarioId;
            $docIdentidad = $colegiado['per_nro_dociden'] ?? $colegiado['cli_nro_dociden'] ?? '-';
            $direccionGen = $colegiado['per_direccion'] ?? $colegiado['cli_direccion'] ?? '-';
        }

        $costoFmt = !empty($tramite['tra_costo']) && (float) $tramite['tra_costo'] > 0
            ? number_format((float) $tramite['tra_costo'], 2, '.', '')
            : ($esColegiatura || str_contains(mb_strtolower((string) ($tramite['tipo_tramite'] ?? ''), 'UTF-8'), 'colegiatura')
                ? '1000.00'
                : number_format((float) ($tramite['tit_monto'] ?? 0), 2, '.', ''));

        return [
            'id' => (int) $tramite['tra_id'],
            'solicitante' => $solicitanteNombre,
            'documento_identidad' => $docIdentidad,
            'direccion' => $direccionGen,
            'titulo' => $tramite['tra_titulo'] ?? '',
            'tipo_tramite' => $tramite['tipo_tramite'] ?? '',
            'asunto' => $tramite['asunto'] ?? '',
            'grupo' => $tramite['tit_grupo'] ?? '',
            'estado' => $tramite['tra_estado'] ?? 'Pendiente',
            'costo' => $costoFmt,
            'fecha_creacion_fmt' => !empty($tramite['tra_fecha_creacion']) ? date('d/m/Y H:i', strtotime($tramite['tra_fecha_creacion'])) : '',
            'fecha_actualizacion_fmt' => !empty($tramite['tra_fecha_actualizacion']) ? date('d/m/Y H:i', strtotime($tramite['tra_fecha_actualizacion'])) : '',
            'fecha_limite_fmt' => !empty($tramite['fecha_limite']) ? date('d/m/Y H:i', strtotime($tramite['fecha_limite'])) : '',
            'comentarios' => $tramite['tra_comentarios'] ?? '',
            'archivo_path' => $tramite['tra_archivo_path'] ?? '',
            'es_colegiatura' => $esColegiatura,
            'colegiatura_detalle' => $esColegiatura ? [
                'email' => !empty($colegiatura['per_email']) ? $colegiatura['per_email'] : '-',
                'celular' => !empty($colegiatura['per_celular']) ? $colegiatura['per_celular'] : '-',
                'telefono' => !empty($colegiatura['per_telefono']) ? $colegiatura['per_telefono'] : '-',
                'direccion' => !empty($colegiatura['per_direccion']) ? $colegiatura['per_direccion'] : '-',
                'ubicacion' => !empty($colegiatura['ubicacion']) ? $colegiatura['ubicacion'] : '-',
                'genero' => ($colegiatura['per_genero'] ?? '') === 'M' ? 'Masculino' : (($colegiatura['per_genero'] ?? '') === 'F' ? 'Femenino' : (!empty($colegiatura['per_genero']) ? $colegiatura['per_genero'] : '-')),
                'estado_civil' => match ($colegiatura['per_estciv'] ?? '') {
                    'S' => 'Soltero(a)',
                    'C' => 'Casado(a)',
                    'D' => 'Divorciado(a)',
                    'V' => 'Viudo(a)',
                    default => (!empty($colegiatura['per_estciv']) ? $colegiatura['per_estciv'] : '-'),
                },
                'num_hijos' => (isset($colegiatura['per_num_hijos']) && $colegiatura['per_num_hijos'] !== '') ? $colegiatura['per_num_hijos'] : '-',
                'fecha_nacimiento' => (!empty($colegiatura['per_fecnac']) && $colegiatura['per_fecnac'] !== '0000-00-00') ? date('d/m/Y', strtotime($colegiatura['per_fecnac'])) : '-',
                'nacionalidad' => !empty($colegiatura['nac_nombre']) ? $colegiatura['nac_nombre'] : '-',
                'grado_academico' => !empty($colegiatura['grado_academico']) ? $colegiatura['grado_academico'] : '-',
                'aseguradora' => !empty($colegiatura['aseguradora']) ? $colegiatura['aseguradora'] : '-',
                'situacion_laboral' => !empty($colegiatura['situacion_laboral']) ? $colegiatura['situacion_laboral'] : '-',
                'rutas_pdf' => $colegiatura['rutas_pdf'] ?? '',
            ] : null,
            'colegiado_datos' => ($colegiado !== null && !$esColegiatura) ? [
                'solicitante' => $colegiado['solicitante'] ?? '-',
                'documento' => $colegiado['per_nro_dociden'] ?? $colegiado['cli_nro_dociden'] ?? '-',
                'email' => !empty($colegiado['per_email']) ? $colegiado['per_email'] : '-',
                'celular' => !empty($colegiado['per_celular']) ? $colegiado['per_celular'] : '-',
                'telefono' => !empty($colegiado['per_telefono']) ? $colegiado['per_telefono'] : '-',
                'ubicacion' => !empty($colegiado['ubicacion']) ? $colegiado['ubicacion'] : '-',
                'direccion' => !empty($colegiado['per_direccion']) ? $colegiado['per_direccion'] : (!empty($colegiado['cli_direccion']) ? $colegiado['cli_direccion'] : '-'),
            ] : null,
        ];
    }

    /**
     * Archivos adjuntos de un trámite (los del trámite general y los del expediente de colegiatura), como rutas
     * físicas dentro de las carpetas de subidas permitidas.
     *
     * @return array{id:int, titulo:string, archivos:array<int,string>}
     */
    public function archivosParaDescarga(int $id): array
    {
        $tramite = $this->repositorio->buscarPorId($id);

        if ($tramite === null) {
            throw new RegistroNoEncontradoException('Trámite no encontrado.');
        }

        $general = (string) ($tramite['tra_archivo_path'] ?? '');
        $colegiatura = $this->repositorio->buscarColegiaturaPorTramite($id, $general);

        return [
            'id' => $id,
            'titulo' => (string) ($tramite['tra_titulo'] ?? ''),
            'archivos' => \PortalIntranet\Support\AdjuntosFisicos::resolver([(string) ($colegiatura['rutas_pdf'] ?? ''), $general]),
        ];
    }

    /** @return string nuevo estado */
    public function gestionar(int $id, string $accion, string $comentario): string
    {
        $permisoPorAccion = [
            'en_revision' => 'review',
            'aceptar' => 'approve',
            'rechazar' => 'reject',
            'observar' => 'observe',
        ];

        if (!isset($permisoPorAccion[$accion])) {
            throw new ValidationException('Acción no reconocida.');
        }

        if (!hasPermission('tramites', $permisoPorAccion[$accion])) {
            throw new ValidationException('No tienes permisos para realizar esta acción.');
        }

        if ($id <= 0 || $this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El trámite no fue encontrado.');
        }

        $estadosPorAccion = [
            'en_revision' => ['estado' => 'En revisión', 'obsPorDefecto' => 'Trámite puesto en revisión.'],
            'aceptar' => ['estado' => 'Aprobados', 'obsPorDefecto' => 'Trámite aceptado.'],
            'rechazar' => ['estado' => 'Rechazados', 'obsPorDefecto' => 'Trámite rechazado.'],
            'observar' => ['estado' => 'Observados', 'obsPorDefecto' => 'Trámite observado.'],
        ];

        $nuevoEstado = $estadosPorAccion[$accion]['estado'];
        $obs = $comentario !== '' ? $comentario : $estadosPorAccion[$accion]['obsPorDefecto'];

        $this->repositorio->actualizarEstado($id, $nuevoEstado, $obs);

        return $nuevoEstado;
    }

    public function eliminar(int $id, string $projectRoot): void
    {
        if (!$id) {
            throw new ValidationException('ID requerido.');
        }

        $rutasColegiatura = $this->repositorio->listarRutasColegiaturaPorTramite($id);

        $tramite = $this->repositorio->buscarPorId($id);

        if ($tramite === null) {
            throw new RegistroNoEncontradoException('El trámite no fue encontrado.');
        }

        $filePath = trim((string) ($tramite['tra_archivo_path'] ?? ''));
        $filesToDelete = [];
        if ($filePath !== '') {
            $jsonFiles = json_decode($filePath, true);
            $filesToDelete = is_array($jsonFiles) ? $jsonFiles : array_map('trim', explode(',', $filePath));
        }

        $this->repositorio->eliminarColegiaturaPorTramite($id);

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new ValidationException('El trámite ya no existe; puede que haya sido eliminado por otra persona.');
        }

        // Borrar los archivos físicos del servidor, solo dentro de la
        // carpeta de subidas esperada (contención por realpath(), mismo
        // patrón que resolverRutaPdfSegura() en MesaPartesService). Los
        // archivos de trámites se guardan en uploads/tramites/ y
        // uploads/tramites_colegiado/ (raíz del proyecto, no
        // assets/uploads/).
        $allFiles = array_unique(array_merge($filesToDelete, $rutasColegiatura));
        $carpetaPermitida = realpath($projectRoot . '/uploads');

        foreach ($allFiles as $f) {
            $f = trim((string) $f);
            if ($f === '' || preg_match('/^https?:\/\//i', $f)) {
                continue;
            }

            $rutaCompleta = realpath($projectRoot . '/' . ltrim($f, '/'));
            if (
                $rutaCompleta !== false
                && $carpetaPermitida !== false
                && strncmp($rutaCompleta, $carpetaPermitida, strlen($carpetaPermitida)) === 0
                && is_file($rutaCompleta)
            ) {
                @unlink($rutaCompleta);
            }
        }
    }
}
