<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\MiembrosVitalicios;

use DateTime;
use PortalIntranet\Repositories\Colegiatura\Colegiado\MiembrosVitalicios\MiembroVitalicioRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Migrado desde api/gestion_colegiado/miembros_vitalicios.php. */
final class MiembroVitalicioService
{
    /**
     * Órganos que, según el Estatuto, intervienen en calificar/aprobar
     * expedientes de los colegiados. "Decanato" no existe como órgano en
     * el Estatuto -- el Decano es un cargo, no una instancia de aprobación.
     */
    private const ORGANOS_APROBACION = ['Comisión Calificadora', 'Consejo Directivo Departamental', 'Consejo Directivo Nacional'];

    public function __construct(private readonly MiembroVitalicioRepository $repositorio)
    {
    }

    /** @return array{colegiados:array<int,array<string,mixed>>,organos:array<int,string>} */
    public function listar(string $basePath): array
    {
        $catVitalicioId = $this->repositorio->idCategoriaVitalicio();
        $filas = $this->repositorio->listarElegibles($catVitalicioId);

        $colegiados = [];
        foreach ($filas as $fila) {
            $nombreCompleto = trim((string) ($fila['per_nombres'] ?? '') . ' ' . (string) ($fila['per_ape_paterno'] ?? '') . ' ' . (string) ($fila['per_ape_materno'] ?? ''));
            $fechaNacimiento = $fila['per_fecha_nacimiento'] ?? null;
            $edad = $this->calcularEdad($fechaNacimiento);
            $deudaCuota = (float) ($fila['deuda_cuota_ordinaria'] ?? 0);
            $esVitalicio = $catVitalicioId !== null && (int) $fila['cat_id'] === $catVitalicioId;
            $documentoRuta = trim((string) ($fila['col_documento_ruta'] ?? ''));

            $colegiados[] = [
                'id' => (int) $fila['col_id'],
                'per_id' => (int) $fila['per_id'],
                'dni' => trim((string) ($fila['per_nro_dociden'] ?? '')),
                'nombre' => $nombreCompleto !== '' ? $nombreCompleto : '(Sin nombre registrado)',
                'nro_registro_cpp' => trim((string) ($fila['col_nro_registro_cpp'] ?? '')),
                'fecha_registro' => $fila['col_fecha_registro'] ?? null,
                'email' => trim((string) ($fila['per_email'] ?? '')),
                'telefono' => trim((string) ($fila['per_telefono'] ?? '')),
                'celular' => trim((string) ($fila['per_celular'] ?? '')),
                'fecha_nacimiento' => $fechaNacimiento,
                'edad' => $edad,
                'cat_id' => (int) $fila['cat_id'],
                'categoria' => trim((string) ($fila['cat_nombre'] ?? 'Sin categoría')),
                'es_vitalicio' => $esVitalicio,
                'deuda_cuota_ordinaria' => $deudaCuota,
                'al_dia_cotizaciones' => $deudaCuota <= 0,
                // Cumple el requisito de edad del Art. 17 (70 años) -- null
                // si no se conoce la fecha de nacimiento.
                'cumple_edad_vitalicio' => $edad === null ? null : $edad >= 70,
                'documento_ruta' => $documentoRuta !== '' ? ($basePath . $documentoRuta) : '',
                'documento_nombre' => trim((string) ($fila['col_documento_nombre'] ?? '')),
                'estado_solicitud' => trim((string) ($fila['col_estado_solicitud_vitalicio'] ?? '')) ?: 'pendiente',
                'observacion' => trim((string) ($fila['col_observacion_vitalicio'] ?? '')),
                'documento_aprobacion' => trim((string) ($fila['col_resolucion_vitalicio'] ?? '')),
                'aprobado_por' => trim((string) ($fila['col_aprobado_por'] ?? '')),
                'fecha_resolucion' => $fila['col_fecha_vitalicio'] ?? null,
            ];
        }

        return ['colegiados' => $colegiados, 'organos' => self::ORGANOS_APROBACION];
    }

    /** @param array{name:string,tmp_name:string,error:int,size:int}|null $archivo @return array{ruta_relativa:string,nombre:string} */
    public function subirDocumento(?array $archivo, string $projectRoot): array
    {
        if ($archivo === null || $archivo['error'] !== UPLOAD_ERR_OK) {
            throw new ValidationException('No se recibió ningún archivo.');
        }

        $extension = strtolower(pathinfo((string) $archivo['name'], PATHINFO_EXTENSION));
        $permitidas = ['pdf', 'jpg', 'jpeg', 'png'];

        if (!in_array($extension, $permitidas, true)) {
            throw new ValidationException('Formato no permitido. Sube un PDF, JPG o PNG.');
        }

        if ($archivo['size'] > 8 * 1024 * 1024) {
            throw new ValidationException('El archivo supera los 8MB permitidos.');
        }

        $carpeta = $projectRoot . '/assets/uploads/miembros_vitalicios/';

        if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true) && !is_dir($carpeta)) {
            throw new ValidationException('No se pudo preparar la carpeta de destino.');
        }

        $nombreArchivo = 'solicitud_' . uniqid() . '.' . $extension;
        $rutaDestino = $carpeta . $nombreArchivo;

        if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
            throw new ValidationException('No se pudo guardar el archivo en el servidor.');
        }

        return [
            'ruta_relativa' => '/assets/uploads/miembros_vitalicios/' . $nombreArchivo,
            'nombre' => trim((string) $archivo['name']),
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{col_id:int,decision:string,mensaje:string}
     */
    public function actualizar(array $input): array
    {
        $colId = (int) ($input['col_id'] ?? 0);
        $decision = trim((string) ($input['decision'] ?? ''));
        $fechaNacimiento = trim((string) ($input['per_fecha_nacimiento'] ?? ''));
        $documentoAprobacion = trim((string) ($input['documento_aprobacion'] ?? ''));
        $aprobadoPor = trim((string) ($input['aprobado_por'] ?? ''));
        $observacion = trim((string) ($input['observacion'] ?? ''));
        $fechaResolucionInput = trim((string) ($input['fecha_resolucion'] ?? ''));
        $documentoRutaRelativa = trim((string) ($input['documento_ruta_relativa'] ?? ''));
        $documentoNombre = trim((string) ($input['documento_nombre'] ?? ''));

        if ($colId <= 0) {
            throw new ValidationException('El colegiado seleccionado no es válido.', ['col_id' => 'No se recibió un identificador válido.']);
        }

        if (!in_array($decision, ['aprobado', 'rechazado'], true)) {
            throw new ValidationException('Indica si la solicitud se aprueba o se rechaza.', ['decision' => 'Decisión no válida.']);
        }

        $colegiado = $this->repositorio->buscarColegiadoPorId($colId);

        if ($colegiado === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        $fechaNacimientoSql = null;

        if ($fechaNacimiento !== '') {
            $fecha = DateTime::createFromFormat('Y-m-d', $fechaNacimiento);

            if (!$fecha || $fecha->format('Y-m-d') !== $fechaNacimiento) {
                throw new ValidationException('La fecha de nacimiento no es válida.', ['per_fecha_nacimiento' => 'Usa el formato AAAA-MM-DD.']);
            }

            if ($fecha > new DateTime('today')) {
                throw new ValidationException('La fecha de nacimiento no puede ser futura.', ['per_fecha_nacimiento' => 'Revisa la fecha ingresada.']);
            }

            $fechaNacimientoSql = $fechaNacimiento;
        }

        // Quién aprueba/rechaza es obligatorio en ambos casos -- toda
        // decisión debe quedar atribuida a un órgano.
        if ($aprobadoPor === '') {
            throw new ValidationException('Selecciona qué órgano toma la decisión.', ['aprobado_por' => 'Este campo es obligatorio.']);
        }

        $catVitalicioId = $this->repositorio->idCategoriaVitalicio();

        if ($decision === 'aprobado') {
            // Art. 17 del Estatuto: 70 años + al día en cotizaciones +
            // documento/resolución que lo sustente.
            $edad = $this->calcularEdad($fechaNacimientoSql);

            if ($edad === null) {
                throw new ValidationException('Para aprobar la solicitud se necesita la fecha de nacimiento del colegiado (Art. 17: exige 70 años cumplidos).', ['per_fecha_nacimiento' => 'Ingresa la fecha de nacimiento.']);
            }

            if ($edad < 70) {
                throw new ValidationException("El colegiado tiene {$edad} años. El Art. 17 del Estatuto exige 70 años cumplidos para aprobar la condición de Miembro Vitalicio.", ['per_fecha_nacimiento' => 'No cumple el requisito de edad.']);
            }

            $deudaCuota = $this->repositorio->saldoDeudaCuotaOrdinaria((int) $colegiado['per_id']);

            if ($deudaCuota > 0) {
                throw new ValidationException('El colegiado tiene cuotas ordinarias pendientes. El Art. 17 exige estar al día en las cotizaciones para aprobar la condición de Miembro Vitalicio.', ['decision' => 'No está al día en sus cotizaciones.']);
            }

            if ($documentoAprobacion === '') {
                throw new ValidationException('Indica el documento de aprobación (ej. el artículo del Estatuto y/o el N.° de resolución).', ['documento_aprobacion' => 'Este campo es obligatorio para aprobar.']);
            }

            if ($catVitalicioId === null) {
                throw new ValidationException('No se encontró la categoría "Vitalicio" en el catálogo.');
            }
        } else {
            // Rechazar: se exige al menos la observación, como sustento de
            // por qué no procede la solicitud.
            if ($observacion === '') {
                throw new ValidationException('Ingresa una observación indicando el motivo del rechazo.', ['observacion' => 'Este campo es obligatorio para rechazar.']);
            }
        }

        $fechaResolucionSql = $fechaResolucionInput !== '' ? $fechaResolucionInput : (new DateTime('today'))->format('Y-m-d');

        $this->repositorio->transaccion(function () use ($fechaNacimientoSql, $colegiado, $documentoRutaRelativa, $documentoNombre, $decision, $observacion, $documentoAprobacion, $aprobadoPor, $fechaResolucionSql, $colId, $catVitalicioId) {
            if ($fechaNacimientoSql !== null) {
                $this->repositorio->actualizarFechaNacimiento((int) $colegiado['per_id'], $fechaNacimientoSql);
            }

            $this->repositorio->actualizarSolicitud($colId, [
                'col_documento_ruta' => $documentoRutaRelativa !== '' ? $documentoRutaRelativa : null,
                'col_documento_nombre' => $documentoNombre !== '' ? $documentoNombre : null,
                'decision' => $decision,
                'observacion' => $observacion !== '' ? $observacion : null,
                'documento_aprobacion' => $documentoAprobacion !== '' ? $documentoAprobacion : null,
                'aprobado_por' => $aprobadoPor,
                'fecha_resolucion' => $fechaResolucionSql,
            ], $catVitalicioId);

            // Los vitalicios están exonerados de la cuota mensual (Art. 17): las ya generadas sin pagos de meses siguientes se quitan.
            if ($decision === 'aprobado') {
                \PortalIntranet\Services\Pagos\LiberarCuotas::desdePersona($this->repositorio->conexion(), (int) $colegiado['per_id'], $fechaResolucionSql, 'miembro vitalicio');
            }

            return null;
        });

        return [
            'col_id' => $colId,
            'decision' => $decision,
            'mensaje' => $decision === 'aprobado'
                ? 'Solicitud aprobada: el colegiado queda acreditado como Miembro Vitalicio.'
                : 'Solicitud rechazada correctamente.',
        ];
    }

    /** @return array<int,array<string,mixed>> Filas listas para el CSV (mismas columnas que "listar", ya filtradas). */
    public function listarParaExportar(string $busqueda, string $estadoFiltro): array
    {
        $catVitalicioId = $this->repositorio->idCategoriaVitalicio();
        $condicionesElegibilidad = ['TIMESTAMPDIFF(YEAR, p.per_fecha_nacimiento, CURDATE()) >= 70'];

        $where = ['1=1'];
        $params = [];

        if ($busqueda !== '') {
            $where[] = '(p.per_nombres LIKE ? OR p.per_ape_paterno LIKE ? OR p.per_ape_materno LIKE ? OR p.per_nro_dociden LIKE ?)';
            array_push($params, "%{$busqueda}%", "%{$busqueda}%", "%{$busqueda}%", "%{$busqueda}%");
        }

        if ($estadoFiltro !== '') {
            $where[] = 'col.cat_id = ?';
            $params[] = (int) $estadoFiltro;
        }

        if ($catVitalicioId !== null) {
            $condicionesElegibilidad[] = 'col.cat_id = ?';
        }

        $where[] = '(' . implode(' OR ', $condicionesElegibilidad) . ')';

        if ($catVitalicioId !== null) {
            $params[] = $catVitalicioId;
        }

        return $this->repositorio->listarParaExportar(implode(' AND ', $where), $params);
    }

    private function calcularEdad(?string $fechaNacimiento): ?int
    {
        if (!$fechaNacimiento) {
            return null;
        }

        try {
            $nacimiento = new DateTime($fechaNacimiento);
            $hoy = new DateTime('today');

            if ($nacimiento > $hoy) {
                return null;
            }

            return (int) $nacimiento->diff($hoy)->y;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
