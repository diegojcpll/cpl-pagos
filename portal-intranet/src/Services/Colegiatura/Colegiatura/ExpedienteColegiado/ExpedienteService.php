<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\ExpedienteColegiado;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\ExpedienteColegiado\ExpedienteRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Migrado desde api/gestion_colegiado/expediente.php. */
final class ExpedienteService
{
    public function __construct(private readonly ExpedienteRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listarColegiados(): array
    {
        $filas = $this->repositorio->listarColegiados();

        $data = [];
        foreach ($filas as $fila) {
            $data[] = [
                'col_id' => (int) $fila['col_id'],
                'num_colegiatura' => trim((string) ($fila['col_nro_registro_cpp'] ?? (string) $fila['col_id'])),
                'nombre_colegiado' => $this->nombreCompletoPersona($fila),
            ];
        }

        return $data;
    }

    /** @return array<string,mixed> */
    public function obtenerExpediente(int $colId): array
    {
        if ($colId <= 0) {
            throw new ValidationException('Identificador de colegiado no válido.');
        }

        $cabecera = $this->repositorio->buscarCabecera($colId);

        if ($cabecera === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        $ubicacion = implode(', ', array_filter([
            trim((string) ($cabecera['ubigeo_dep'] ?? '')),
            trim((string) ($cabecera['ubigeo_prov'] ?? '')),
            trim((string) ($cabecera['ubigeo_dis'] ?? '')),
        ]));

        $formaciones = [];
        foreach ($this->repositorio->listarFormaciones($colId) as $f) {
            $formaciones[] = [
                'centro' => trim((string) ($f['ceu_nombre'] ?? '-')) ?: '-',
                'facultad' => trim((string) ($f['fp_facultad'] ?? '')) ?: '-',
                'especialidad' => trim((string) ($f['fp_especialidad'] ?? '')) ?: '-',
                'grado' => trim((string) ($f['ga_nombre'] ?? '-')) ?: '-',
                'fecha_titulo' => $this->formatearFecha($f['fp_fecha_reg_titulo'] ?? null) ?: '-',
            ];
        }

        $experienciaLaboral = [];
        foreach ($this->repositorio->listarExperienciaLaboral($colId) as $l) {
            $experienciaLaboral[] = [
                'centro_laboral' => trim((string) ($l['cl_nombre'] ?? '-')) ?: '-',
                'cargo' => trim((string) ($l['il_cargo'] ?? '')) ?: '-',
                'fecha_inicio' => $this->formatearFecha($l['il_fecha_inicio'] ?? null) ?: '-',
                'fecha_fin' => (int) $l['il_centro_laboral_actual'] === 1 ? 'Actualidad' : ($this->formatearFecha($l['il_fecha_fin'] ?? null) ?: '-'),
            ];
        }

        $familiares = [];
        foreach ($this->repositorio->listarFamiliares($colId) as $fm) {
            $familiares[] = [
                'nombre' => trim((string) ($fm['fam_apenom'] ?? '-')) ?: '-',
                'vinculo' => trim((string) ($fm['vf_nombre'] ?? '-')) ?: '-',
                'documento' => trim((string) ($fm['fam_nro_dociden'] ?? '-')) ?: '-',
                'contacto' => trim(implode(' / ', array_filter([
                    trim((string) ($fm['fam_celular'] ?? '')),
                    trim((string) ($fm['fam_email'] ?? '')),
                ]))) ?: '-',
                'estado' => (int) $fm['fam_estado'] === 1,
            ];
        }

        $sanciones = [];
        foreach ($this->repositorio->listarSanciones($colId) as $s) {
            $sanciones[] = [
                'tipo' => (string) $s['sanc_tipo'],
                'motivo' => (string) $s['sanc_motivo'],
                'organo' => (string) $s['sanc_organo'],
                'fecha_inicio' => $this->formatearFecha($s['sanc_fecha_inicio']) ?: '-',
                'fecha_fin' => $this->formatearFecha($s['sanc_fecha_fin']) ?: '-',
                'vigente' => (int) $s['sanc_estado'] === 1,
            ];
        }

        $cambiosDatos = [];
        foreach ($this->repositorio->listarCambiosDatos((int) $cabecera['per_id']) as $c) {
            $cambiosDatos[] = [
                'fecha' => $this->formatearFechaHora($c['fecha']),
                'usuario' => $c['usuario'] !== '' ? $c['usuario'] : '-',
                'origen' => $c['origen'],
                'campo' => ucfirst($c['campo']),
                'antes' => $c['antes'] !== '' ? $c['antes'] : '-',
                'despues' => $c['despues'] !== '' ? $c['despues'] : '-',
            ];
        }

        $requisitos = [];
        $cumplidos = 0;
        foreach ($this->repositorio->listarRequisitos($colId) as $r) {
            $cumplido = (int) $r['rc_estado'] === 1;

            if ($cumplido) {
                $cumplidos++;
            }

            $requisitos[] = ['nombre' => (string) $r['req_nombre_app'], 'cumplido' => $cumplido];
        }

        return [
            'col_id' => (int) $cabecera['col_id'],
            'num_colegiatura' => trim((string) ($cabecera['col_nro_registro_cpp'] ?? (string) $cabecera['col_id'])),
            'nombre_completo' => $this->nombreCompletoPersona($cabecera),
            'nro_documento' => trim((string) ($cabecera['per_nro_dociden'] ?? '')) ?: '-',
            'nacionalidad' => trim((string) ($cabecera['nac_nombre'] ?? '')) ?: '-',
            'genero' => ((string) ($cabecera['per_genero'] ?? '')) === 'F' ? 'Femenino' : (((string) ($cabecera['per_genero'] ?? '')) === 'M' ? 'Masculino' : '-'),
            'fecha_nacimiento' => $this->formatearFecha($cabecera['per_fecha_nacimiento'] ?? null) ?: '-',
            'direccion' => trim((string) ($cabecera['per_direccion'] ?? '')) ?: '-',
            'ubicacion' => $ubicacion ?: '-',
            'telefono' => trim((string) ($cabecera['per_telefono'] ?? '')) ?: '-',
            'celular' => trim((string) ($cabecera['per_celular'] ?? '')) ?: '-',
            'email' => trim((string) ($cabecera['per_email'] ?? '')) ?: '-',
            'categoria' => trim((string) ($cabecera['cat_nombre'] ?? '')) ?: 'Sin categoría',
            'estado_habilitacion' => trim((string) ($cabecera['esthab_nombre'] ?? '')) ?: 'Sin estado',
            'fecha_registro' => $this->formatearFecha($cabecera['col_fecha_registro'] ?? null) ?: '-',
            'fecha_vigencia' => $this->formatearFecha($cabecera['col_fecha_vigencia'] ?? null) ?: '-',
            'fecha_vencimiento_habilidad' => $this->formatearFecha($cabecera['col_fecha_vencimiento_habilidad'] ?? null) ?: '-',
            'formaciones' => $formaciones,
            'experiencia_laboral' => $experienciaLaboral,
            'familiares' => $familiares,
            'sanciones' => $sanciones,
            'cambios_datos' => $cambiosDatos,
            'requisitos' => $requisitos,
            'requisitos_cumplidos' => $cumplidos,
            'requisitos_total' => count($requisitos),
        ];
    }

    private function formatearFechaHora(string $fecha): string
    {
        $t = strtotime($fecha);

        return $t === false ? $fecha : date('d/m/Y H:i', $t);
    }

    private function formatearFecha(?string $fecha): string
    {
        if (empty($fecha)) {
            return '';
        }

        $timestamp = strtotime($fecha);

        return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
    }

    /** @param array<string,mixed> $p */
    private function nombreCompletoPersona(array $p): string
    {
        $nombre = trim(($p['per_nombres'] ?? '') . ' ' . ($p['per_ape_paterno'] ?? '') . ' ' . ($p['per_ape_materno'] ?? ''));

        if ($nombre === '') {
            $nombre = trim((string) ($p['per_razon_social'] ?? ''));
        }

        return $nombre !== '' ? $nombre : '(Sin nombre registrado)';
    }
}
