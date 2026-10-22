<?php
/**
 * PROPOSITO: Reglas de la asistencia a cursos y eventos y de la emisión de sus certificados (Estatuto Art. 43.b, 95.a y 99.h).
 * A diferencia de la asamblea y las ceremonias (obligatorias, con multa), aquí la asistencia es la condición para
 * certificar: se controla por inscripción, no por padrón. Reutiliza las reglas de InscripcionService.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Eventos;

use PortalIntranet\Repositories\Eventos\Eventos\InscripcionRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

final class AsistenciaEventoService
{
    public function __construct(
        private readonly InscripcionRepository $repositorio,
        private readonly InscripcionService $inscripciones
    ) {
    }

    /** @return array<int,array<string,mixed>> cursos y eventos que tienen inscritos, con su avance */
    public function cursos(): array
    {
        return array_map(static fn (array $f): array => [
            'id' => (int) $f['ce_id'],
            'nombre' => trim((string) $f['ce_nombre']),
            'inicio' => $f['ce_fecha_inicio'],
            'fin' => $f['ce_fecha_fin'],
            'inscritos' => (int) $f['inscritos'],
            'asistieron' => (int) $f['asistieron'],
            'certificados' => (int) $f['certificados'],
        ], $this->repositorio->cursosConResumen());
    }

    /** @return array<string,mixed> */
    public function inscritos(int $ceId): array
    {
        $curso = $this->cursoExistente($ceId);
        $filas = $this->repositorio->inscritosDeCurso($ceId);

        $inscritos = [];
        $asistieron = 0;
        $certificados = 0;
        foreach ($filas as $f) {
            $costo = (float) $f['ins_costo'];
            $pago = $costo <= 0 ? 'Gratis' : ((int) $f['deudas'] > 0 && (int) $f['pendientes'] === 0 ? 'Pagado' : 'Pendiente');
            $asistio = (int) $f['ins_asistio'] === 1;
            $asistieron += $asistio ? 1 : 0;
            $certificados += $f['cer_codigo'] !== null ? 1 : 0;

            $inscritos[] = [
                'id' => (int) $f['ins_id'],
                'persona' => $this->nombre($f),
                'documento' => $f['per_nro_dociden'],
                'costo' => $costo,
                'pago' => $pago,
                'asistio' => $asistio,
                'certificado' => $f['cer_codigo'] !== null ? (string) $f['cer_codigo'] : null,
            ];
        }

        $termino = $curso['ce_fecha_fin'] ?? $curso['ce_fecha_inicio'];

        return [
            'curso' => [
                'id' => (int) $curso['ce_id'],
                'nombre' => trim((string) $curso['ce_nombre']),
                'inicio' => $curso['ce_fecha_inicio'],
                'fin' => $curso['ce_fecha_fin'],
                'terminado' => $termino === null || strtotime((string) $termino) <= time(),
            ],
            'inscritos' => $inscritos,
            'resumen' => ['inscritos' => count($inscritos), 'asistieron' => $asistieron, 'certificados' => $certificados],
        ];
    }

    public function marcar(int $insId, bool $asistio): string
    {
        $this->convertir(fn () => $this->inscripciones->marcarAsistencia($insId, $asistio));

        if ($asistio && CertificadoAutomatico::porInscripcion($this->repositorio->conexion(), $insId)) {
            return 'Asistencia registrada. El certificado se emitió automáticamente (curso terminado y pago al día).';
        }

        return $asistio ? 'Asistencia registrada.' : 'Asistencia quitada.';
    }

    /**
     * Marca (o quita) la asistencia de todos los inscritos del curso, salvo los que ya tienen certificado.
     *
     * @param array<int,int> $ids si se indican, solo esos inscritos
     */
    public function marcarTodos(int $ceId, bool $asistio, array $ids = []): string
    {
        $this->cursoExistente($ceId);
        $n = $this->repositorio->marcarAsistenciaCurso($ceId, $asistio, $ids);

        if ($n === 0) {
            return 'Sin cambios: los inscritos ya estaban así (los que tienen certificado no se modifican).';
        }

        if (!$asistio) {
            return "Asistencia quitada a {$n} inscrito(s).";
        }

        // Los que ya cumplen (curso terminado y pago al día) reciben su certificado en el acto.
        $emitidos = CertificadoAutomatico::pendientes($this->repositorio->conexion(), $ceId);

        return "Asistencia registrada a {$n} inscrito(s)." . ($emitidos > 0 ? " Certificados emitidos automáticamente: {$emitidos}." : '');
    }

    /** @return array{codigo:string,nuevo:bool} */
    public function emitir(int $insId, ?string $usuario): array
    {
        return $this->convertir(fn () => $this->inscripciones->emitirCertificado($insId, $usuario));
    }

    /**
     * Emite el certificado de todos los inscritos del curso que asistieron y cumplen las reglas (curso terminado y
     * pago al día). Informa cuántos se emitieron y por qué se omitieron los demás.
     *
     * @return array{msg:string,emitidos:int,omitidos:int}
     */
    public function emitirTodos(int $ceId, ?string $usuario): array
    {
        $this->cursoExistente($ceId);

        $emitidos = 0;
        $omitidos = 0;
        $motivos = [];

        foreach ($this->repositorio->inscritosDeCurso($ceId) as $f) {
            if ($f['cer_codigo'] !== null || (int) $f['ins_asistio'] !== 1) {
                continue;
            }

            try {
                $this->inscripciones->emitirCertificado((int) $f['ins_id'], $usuario);
                $emitidos++;
            } catch (ValidationException $e) {
                $omitidos++;
                $motivos[$e->getMessage()] = ($motivos[$e->getMessage()] ?? 0) + 1;
            }
        }

        if ($emitidos === 0 && $omitidos === 0) {
            throw new ValidationException('No hay inscritos con asistencia marcada y sin certificado.');
        }

        $msg = "Certificados emitidos: {$emitidos}.";
        if ($omitidos > 0) {
            $detalle = [];
            foreach ($motivos as $motivo => $cantidad) {
                $detalle[] = "{$cantidad}: " . rtrim($motivo, '.');
            }
            $msg .= " Omitidos {$omitidos} (" . implode('; ', $detalle) . ').';
        }

        return ['msg' => $msg, 'emitidos' => $emitidos, 'omitidos' => $omitidos];
    }

    /** @return array<string,mixed> datos listos para dibujar el certificado */
    public function datosCertificado(int $insId): array
    {
        return $this->convertir(fn () => $this->inscripciones->datosCertificado($insId));
    }

    /** @return array<string,mixed> */
    private function cursoExistente(int $ceId): array
    {
        $curso = $ceId > 0 ? $this->repositorio->cursoParaInscripcion($ceId) : null;

        if ($curso === null) {
            throw new ValidationException('Selecciona un curso o evento.');
        }

        return $curso;
    }

    /** Las reglas de InscripcionService lanzan «no encontrado»; aquí se responden como regla incumplida (422). */
    private function convertir(callable $accion): mixed
    {
        try {
            return $accion();
        } catch (RegistroNoEncontradoException $e) {
            throw new ValidationException($e->getMessage());
        }
    }

    /** @param array<string,mixed> $f */
    private function nombre(array $f): string
    {
        $apellidos = trim(((string) ($f['per_ape_paterno'] ?? '')) . ' ' . ((string) ($f['per_ape_materno'] ?? '')));

        return trim($apellidos !== '' ? $apellidos . ', ' . ((string) ($f['per_nombres'] ?? '')) : (string) ($f['per_nombres'] ?? ''));
    }
}
