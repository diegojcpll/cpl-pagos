<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Traslados;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Traslados\TrasladoAdscripcionRepository;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/**
 * Traslado de adscripción entre Consejos Departamentales (Estatuto/Reglamento Art. 49 a 52).
 *
 *  - Saliente: un colegiado de esta sede pide pasar a otra. Se verifican los requisitos del Art. 49
 *    contra los datos del sistema (cuotas, sanciones, deudas, estado) y se completa con la declaración.
 *  - Entrante: llega un colegiado de otra sede. Al completarse se registra como colegiado de este Consejo.
 *
 * Flujo: Solicitado -> Aprobado -> Completado (o Rechazado desde Solicitado).
 */
final class TrasladoAdscripcionService
{
    /** Nombre de esta sede tal como figura en UBIGEO. */
    public const SEDE_PROPIA = 'LAMBAYEQUE';

    /** Art. 50: documentos que acompañan la solicitud. columna => [inciso, descripción]. */
    public const DOCUMENTOS = [
        'tas_doc_expediente' => ['a', 'Copia legalizada del expediente de incorporación'],
        'tas_doc_constancia' => ['b', 'Constancia de estar al día en el pago de los aportes mensuales'],
        'tas_doc_diploma' => ['c', 'Copia del diploma de colegiatura'],
        'tas_doc_dni' => ['d', 'Copia del Documento Nacional de Identidad (DNI)'],
        'tas_doc_fotos' => ['e', 'Dos fotografías recientes, tamaño pasaporte, a color y con fondo blanco'],
        'tas_doc_recibo' => ['f', 'Recibo de pago por derecho de traslado (se paga en la sede de destino)'],
        'tas_doc_declaracion' => ['g', 'Declaración jurada: sin sanción del Tribunal de Honor y sin sentencia por delito doloso'],
        'tas_doc_ficha' => ['h', 'Ficha de datos personales actualizada'],
    ];

    public function __construct(private readonly TrasladoAdscripcionRepository $repositorio)
    {
    }

    // ------------------------------------------------------------------ lectura

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map(fn (array $f): array => $this->resumen($f), $this->repositorio->listar());
    }

    /** @return array<string,mixed> */
    public function catalogos(): array
    {
        $colegiados = array_map(static function (array $f): array {
            $nombre = trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? ''), ' ,');

            return [
                'col_id' => (int) $f['col_id'],
                'etiqueta' => $nombre . ' — ' . trim((string) ($f['per_nro_dociden'] ?? '')) . ' — Reg. ' . (trim((string) ($f['col_nro_registro_cpp'] ?? '')) ?: 's/n'),
            ];
        }, $this->repositorio->listarColegiadosElegibles());

        $documentos = [];
        foreach (self::DOCUMENTOS as $campo => [$inciso, $texto]) {
            $documentos[] = ['campo' => $campo, 'inciso' => $inciso, 'texto' => $texto];
        }

        return [
            'sede_propia' => self::SEDE_PROPIA,
            'sedes' => array_values(array_filter($this->repositorio->listarSedes(), static fn (string $s): bool => $s !== self::SEDE_PROPIA)),
            'tipos_documento' => $this->repositorio->listarTiposDocumento(),
            'colegiados' => $colegiados,
            'documentos' => $documentos,
        ];
    }

    /** @return array<string,mixed> */
    public function obtener(int $id): array
    {
        $fila = $this->buscarOFalla($id);
        $datos = $this->resumen($fila);

        foreach (self::DOCUMENTOS as $campo => [$inciso, $texto]) {
            $datos['documentos'][$campo] = (int) $fila[$campo] === 1;
        }

        foreach (['tas_tipo_dociden', 'tas_nro_dociden', 'tas_ape_paterno', 'tas_ape_materno', 'tas_nombres', 'tas_email', 'tas_celular',
            'tas_nro_registro_origen', 'tas_recibo_nro', 'tas_motivo_rechazo', 'tas_fecha_solicitud', 'tas_fecha_aprobacion',
            'tas_fecha_traslado', 'tas_fecha_aviso_nacional'] as $campo) {
            $datos[$campo] = $fila[$campo] !== null ? (string) $fila[$campo] : '';
        }

        $datos['tas_recibo_fecha'] = $fila['tas_recibo_fecha'] !== null ? substr((string) $fila['tas_recibo_fecha'], 0, 10) : '';
        $datos['tas_costo'] = (float) $fila['tas_costo'];
        $datos['tas_pagos_adelantados'] = (float) $fila['tas_pagos_adelantados'];
        $datos['reparto'] = $this->reparto((float) $fila['tas_costo']);

        // Verificación del Art. 49 en vivo mientras el traslado siga abierto; un traslado cerrado ya no cambia.
        $datos['verificacion'] = $fila['tas_tipo'] === 'Saliente' && $fila['col_id'] !== null && in_array($fila['tas_estado'], ['Solicitado', 'Aprobado'], true)
            ? $this->verificar((int) $fila['col_id'])
            : null;

        return $datos;
    }

    /**
     * Art. 49: condiciones para poder trasladarse, evaluadas con los datos del sistema.
     *
     * @return array{criterios:array<int,array<string,mixed>>,cumple_todo:bool,pagos_adelantados:array{monto:float,cuotas:int}}
     */
    public function verificar(int $colId): array
    {
        $colegiado = $colId > 0 ? $this->repositorio->buscarColegiado($colId) : null;

        if ($colegiado === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        $cuotas = $this->repositorio->contarCuotasVencidas($colId);
        $sanciones = $this->repositorio->contarSanciones($colId);
        $otras = $this->repositorio->contarOtrasDeudas($colId);
        $abrev = (string) ($colegiado['esthab_abreviatura'] ?? '');

        $criterios = [
            [
                'clave' => 'aportes', 'inciso' => 'a', 'titulo' => 'Estar al día en sus aportes en el Colegio de origen',
                'cumple' => $cuotas === 0,
                'detalle' => $cuotas === 0 ? 'Sin cuotas vencidas.' : $cuotas . ' cuota(s) vencida(s) sin pagar.',
            ],
            [
                'clave' => 'sanciones', 'inciso' => 'b', 'titulo' => 'No haber sido sancionado por el Tribunal de Honor',
                'cumple' => $sanciones === 0,
                'detalle' => $sanciones === 0 ? 'Sin sanciones registradas.' : $sanciones . ' sanción(es) registrada(s).',
            ],
            [
                'clave' => 'deudas', 'inciso' => 'c', 'titulo' => 'No adeudar multas u otros pagos al Colegio de origen',
                'cumple' => $otras === 0,
                'detalle' => $otras === 0 ? 'Sin multas ni otros pagos pendientes.' : $otras . ' deuda(s) pendiente(s) (multas u otros conceptos).',
            ],
            [
                'clave' => 'inhabilitado', 'inciso' => 'e', 'titulo' => 'No haber sido depurado por su condición de inhabilitado',
                'cumple' => !in_array($abrev, ['INH', 'EXP'], true),
                'detalle' => in_array($abrev, ['INH', 'EXP'], true)
                    ? 'Su estado actual es «' . (string) $colegiado['esthab_nombre'] . '».'
                    : 'Estado actual: ' . ((string) ($colegiado['esthab_nombre'] ?? '') ?: 'sin estado') . '.',
            ],
        ];

        // Art. 49.d (sin sentencia por delito doloso) no se puede comprobar en el sistema: se acredita con la
        // declaración jurada del Art. 50.g, que se marca en la lista de documentos.
        $cumple = true;
        foreach ($criterios as $c) {
            $cumple = $cumple && $c['cumple'];
        }

        // Art. 52: lo que el colegiado ya pagó por adelantado a esta sede pasa a la nueva (se sugiere en el formulario).
        return ['criterios' => $criterios, 'cumple_todo' => $cumple, 'pagos_adelantados' => $this->repositorio->pagosAdelantados($colId)];
    }

    // ------------------------------------------------------------------ escritura

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function crear(array $input, ?int $usuId): array
    {
        $tipo = trim((string) ($input['tas_tipo'] ?? ''));

        if (!in_array($tipo, ['Saliente', 'Entrante'], true)) {
            throw new ValidationException('Selecciona el tipo de traslado.', ['tas_tipo' => 'Selecciona si el colegiado sale o llega.']);
        }

        $datos = $this->normalizar($tipo, $input, 0);
        $datos['tas_fecha_solicitud'] = date('Y-m-d');
        $datos['usu_id'] = $usuId;

        $id = $this->repositorio->crear($datos);

        return $this->obtener($id);
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function actualizar(int $id, array $input): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['tas_estado'] !== 'Solicitado') {
            throw new RegistroEnUsoException('Solo se puede editar un traslado en estado «Solicitado».', 0);
        }

        $datos = $this->normalizar((string) $fila['tas_tipo'], $input, $id);
        $this->repositorio->actualizar($id, $datos);

        return $this->obtener($id);
    }

    /** @return array<string,mixed> */
    public function aprobar(int $id): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['tas_estado'] !== 'Solicitado') {
            throw new RegistroEnUsoException('Solo se puede aprobar un traslado en estado «Solicitado».', 0);
        }

        $faltan = [];

        foreach (self::DOCUMENTOS as $campo => [$inciso, $texto]) {
            if ((int) $fila[$campo] !== 1) {
                $faltan[] = 'Art. 50.' . $inciso . ': ' . $texto;
            }
        }

        if (trim((string) ($fila['tas_recibo_nro'] ?? '')) === '') {
            $faltan[] = 'Registra el número del recibo de pago por derecho de traslado.';
        }

        if ($fila['tas_tipo'] === 'Saliente') {
            $verificacion = $this->verificar((int) $fila['col_id']);

            foreach ($verificacion['criterios'] as $c) {
                if (!$c['cumple']) {
                    $faltan[] = 'Art. 49.' . $c['inciso'] . ': ' . $c['titulo'] . ' (' . rtrim($c['detalle'], '.') . ')';
                }
            }
        }

        if ($faltan !== []) {
            throw new ValidationException('No se puede aprobar: faltan requisitos.', ['general' => implode("\n", $faltan)]);
        }

        $this->repositorio->aprobar($id, date('Y-m-d'));

        return $this->obtener($id);
    }

    /** @return array<string,mixed> */
    public function rechazar(int $id, string $motivo): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['tas_estado'] !== 'Solicitado') {
            throw new RegistroEnUsoException('Solo se puede rechazar un traslado en estado «Solicitado».', 0);
        }

        $motivo = trim(preg_replace('/\s+/u', ' ', $motivo) ?? $motivo);

        if ($motivo === '') {
            throw new ValidationException('Indica el motivo del rechazo.', ['motivo' => 'Indica el motivo del rechazo.']);
        }

        if (mb_strlen($motivo, 'UTF-8') > 255) {
            throw new ValidationException('El motivo admite como máximo 255 caracteres.', ['motivo' => 'Máximo 255 caracteres.']);
        }

        $this->repositorio->rechazar($id, $motivo);

        return $this->obtener($id);
    }

    /**
     * Cierra el traslado. Saliente: el colegiado pasa a «Trasladado». Entrante: se registra la persona y el
     * colegiado en este Consejo, con el N° de registro que ya tenía (el registro es único nacional, Art. 7 y 49).
     *
     * @return array<string,mixed>
     */
    public function completar(int $id, string $nroRegistro = ''): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['tas_estado'] !== 'Aprobado') {
            throw new RegistroEnUsoException('Solo se puede completar un traslado en estado «Aprobado».', 0);
        }

        $hoy = date('Y-m-d');

        if ($fila['tas_tipo'] === 'Saliente') {
            $trasladado = $this->repositorio->idEstadoHabilitacionPorAbreviatura('TRL');

            if ($trasladado === null) {
                throw new ValidationException('Falta el estado «Trasladado». Ejecuta migracion_traslado_adscripcion.sql.', []);
            }

            $this->repositorio->transaccion(function () use ($id, $fila, $trasladado, $hoy): void {
                $this->repositorio->actualizarEstadoColegiado((int) $fila['col_id'], $trasladado);
                $this->repositorio->completar($id, $hoy, null);
                // Ya no cotiza en este Consejo: las cuotas sin pagos de los meses siguientes no son deuda.
                \PortalIntranet\Services\Pagos\LiberarCuotas::desdeColegiado($this->repositorio->conexion(), (int) $fila['col_id'], $hoy, 'traslado completado');
            });

            return $this->obtener($id);
        }

        $nroRegistro = trim($nroRegistro) !== '' ? trim($nroRegistro) : trim((string) ($fila['tas_nro_registro_origen'] ?? ''));
        $errores = [];

        if ($nroRegistro === '') {
            $errores['nro_registro'] = 'Ingresa el número de registro CPP del colegiado.';
        } elseif ($this->repositorio->existeNumeroRegistro($nroRegistro)) {
            $errores['nro_registro'] = 'Ya existe un colegiado con ese número de registro.';
        }

        // Si la persona ya existe (p. ej. registrada en Pagos como deudor) se reutiliza en vez de duplicarla; solo se bloquea si YA es colegiada.
        $personaExistente = $this->repositorio->personaPorDocumento((string) $fila['tas_tipo_dociden'], (string) $fila['tas_nro_dociden']);

        if ($personaExistente !== null && $personaExistente['col_id'] !== null) {
            $errores['general'] = 'Esta persona ya es colegiada' . ($personaExistente['col_nro_registro_cpp'] !== null ? ' (N.° ' . $personaExistente['col_nro_registro_cpp'] . ')' : '')
                . ': no se puede recibir como traslado entrante. Revisa el documento de identidad.';
        }

        $habilitado = $this->repositorio->idEstadoHabilitacionPorAbreviatura('HAB');

        if ($habilitado === null) {
            $errores['general'] = 'Falta el estado «Habilitado» en ESTADO_HABILITACION.';
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $this->repositorio->transaccion(function () use ($id, $fila, $nroRegistro, $habilitado, $hoy, $personaExistente): void {
            $perId = $personaExistente !== null ? $personaExistente['per_id'] : $this->repositorio->crearPersonaEntrante([
                'tipo' => $fila['tas_tipo_dociden'],
                'nro' => $fila['tas_nro_dociden'],
                'ape_paterno' => $fila['tas_ape_paterno'],
                'ape_materno' => $fila['tas_ape_materno'],
                'nombres' => $fila['tas_nombres'],
                'celular' => $fila['tas_celular'],
                'email' => $fila['tas_email'],
            ]);

            $colId = $this->repositorio->crearColegiadoEntrante($perId, $nroRegistro, (int) $habilitado, $hoy);
            $this->repositorio->completar($id, $hoy, $colId);
        });

        return $this->obtener($id);
    }

    /** Art. 52: la sede de destino informa al Consejo Directivo Nacional (2 días hábiles). */
    public function registrarAviso(int $id, string $fecha = ''): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['tas_tipo'] !== 'Entrante' || $fila['tas_estado'] !== 'Completado') {
            throw new RegistroEnUsoException('El aviso al Consejo Directivo Nacional se registra en los traslados entrantes ya completados.', 0);
        }

        $fecha = trim($fecha) !== '' ? trim($fecha) : date('Y-m-d');

        if (!$this->fechaValida($fecha)) {
            throw new ValidationException('Ingresa una fecha válida.', ['fecha' => 'Ingresa una fecha válida.']);
        }

        if ($fecha < (string) $fila['tas_fecha_traslado']) {
            throw new ValidationException('El aviso no puede ser anterior al traslado.', ['fecha' => 'No puede ser anterior a la fecha del traslado.']);
        }

        $this->repositorio->registrarAvisoNacional($id, $fecha);

        return $this->obtener($id);
    }

    public function eliminar(int $id): void
    {
        $fila = $this->buscarOFalla($id);

        if (in_array($fila['tas_estado'], ['Aprobado', 'Completado'], true)) {
            throw new RegistroEnUsoException('No se puede eliminar un traslado aprobado o completado (forma parte del historial del colegiado).', 0);
        }

        $this->repositorio->eliminar($id);
    }

    // ------------------------------------------------------------------ internos

    /** @return array<string,mixed> */
    private function buscarOFalla(int $id): array
    {
        $fila = $id > 0 ? $this->repositorio->buscarPorId($id) : null;

        if ($fila === null) {
            throw new RegistroNoEncontradoException('El traslado no fue encontrado.');
        }

        return $fila;
    }

    /**
     * Valida y normaliza los datos de un traslado (alta o edición).
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private function normalizar(string $tipo, array $input, int $idActual): array
    {
        $errores = [];
        $texto = static fn (string $k, int $max): string => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($input[$k] ?? '')) ?? ''), 0, $max, 'UTF-8');

        $datos = [
            'tas_tipo' => $tipo,
            'col_id' => null,
            'tas_tipo_dociden' => null,
            'tas_nro_dociden' => null,
            'tas_ape_paterno' => null,
            'tas_ape_materno' => null,
            'tas_nombres' => null,
            'tas_email' => null,
            'tas_celular' => null,
            'tas_sede_origen' => '',
            'tas_sede_destino' => '',
            'tas_nro_registro_origen' => null,
        ];

        $sedes = $this->repositorio->listarSedes();

        if ($tipo === 'Saliente') {
            $colId = (int) ($input['col_id'] ?? 0);
            $colegiado = $colId > 0 ? $this->repositorio->buscarColegiado($colId) : null;

            if ($colegiado === null) {
                $errores['col_id'] = 'Selecciona al colegiado que se traslada.';
            } elseif ((int) ($colegiado['cat_id'] ?? 0) === 3) {
                $errores['col_id'] = 'Un miembro honorario no tiene registro que trasladar (Estatuto Art. 15).';
            } elseif (in_array((string) ($colegiado['esthab_abreviatura'] ?? ''), ['TRL', 'RET'], true)) {
                $errores['col_id'] = 'Este colegiado ya no figura en el registro (estado «' . (string) $colegiado['esthab_nombre'] . '»).';
            } elseif ($this->repositorio->existeTrasladoEnCurso($colId, $idActual)) {
                $errores['col_id'] = 'Este colegiado ya tiene un traslado en curso.';
            } else {
                $datos['col_id'] = $colId;
                $datos['tas_tipo_dociden'] = $colegiado['tipo_dociden_id'];
                $datos['tas_nro_dociden'] = $colegiado['per_nro_dociden'];
                $datos['tas_ape_paterno'] = $colegiado['per_ape_paterno'];
                $datos['tas_ape_materno'] = $colegiado['per_ape_materno'];
                $datos['tas_nombres'] = $colegiado['per_nombres'];
                $datos['tas_email'] = $colegiado['per_email'];
                $datos['tas_celular'] = $colegiado['per_celular'];
                $datos['tas_nro_registro_origen'] = $colegiado['col_nro_registro_cpp'];
            }

            $destino = $texto('tas_sede_destino', 120);

            if ($destino === '' || !in_array($destino, $sedes, true) || $destino === self::SEDE_PROPIA) {
                $errores['tas_sede_destino'] = 'Selecciona la sede a la que se traslada (distinta de ' . self::SEDE_PROPIA . ').';
            }

            $datos['tas_sede_origen'] = self::SEDE_PROPIA;
            $datos['tas_sede_destino'] = $destino;
        } else {
            $tipoDoc = $texto('tas_tipo_dociden', 1);
            $nroDoc = $texto('tas_nro_dociden', 30);

            if ($tipoDoc === '') {
                $errores['tas_tipo_dociden'] = 'Selecciona el tipo de documento.';
            }
            if ($nroDoc === '') {
                $errores['tas_nro_dociden'] = 'Ingresa el número de documento.';
            }
            if ($texto('tas_ape_paterno', 100) === '') {
                $errores['tas_ape_paterno'] = 'Ingresa el apellido paterno.';
            }
            if ($texto('tas_nombres', 150) === '') {
                $errores['tas_nombres'] = 'Ingresa los nombres.';
            }

            $email = $texto('tas_email', 150);

            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errores['tas_email'] = 'Ingresa un correo válido.';
            }

            $origen = $texto('tas_sede_origen', 120);

            if ($origen === '' || !in_array($origen, $sedes, true) || $origen === self::SEDE_PROPIA) {
                $errores['tas_sede_origen'] = 'Selecciona la sede de la que proviene (distinta de ' . self::SEDE_PROPIA . ').';
            }

            $datos['tas_tipo_dociden'] = $tipoDoc !== '' ? $tipoDoc : null;
            $datos['tas_nro_dociden'] = $nroDoc !== '' ? $nroDoc : null;
            $datos['tas_ape_paterno'] = $texto('tas_ape_paterno', 100) ?: null;
            $datos['tas_ape_materno'] = $texto('tas_ape_materno', 100) ?: null;
            $datos['tas_nombres'] = $texto('tas_nombres', 150) ?: null;
            $datos['tas_email'] = $email !== '' ? $email : null;
            $datos['tas_celular'] = $texto('tas_celular', 30) ?: null;
            $datos['tas_nro_registro_origen'] = $texto('tas_nro_registro_origen', 50) ?: null;
            $datos['tas_sede_origen'] = $origen;
            $datos['tas_sede_destino'] = self::SEDE_PROPIA;
        }

        foreach (array_keys(self::DOCUMENTOS) as $campo) {
            $datos[$campo] = filter_var($input[$campo] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }

        $reciboNro = $texto('tas_recibo_nro', 50);
        $reciboFecha = trim((string) ($input['tas_recibo_fecha'] ?? ''));

        if ($reciboFecha !== '' && !$this->fechaValida($reciboFecha)) {
            $errores['tas_recibo_fecha'] = 'Ingresa una fecha de recibo válida.';
        }

        $costo = $this->monto($input['tas_costo'] ?? 0, 'tas_costo', 'El derecho de traslado', $errores);
        $adelantados = $this->monto($input['tas_pagos_adelantados'] ?? 0, 'tas_pagos_adelantados', 'Los pagos adelantados', $errores);

        $datos['tas_recibo_nro'] = $reciboNro !== '' ? $reciboNro : null;
        $datos['tas_recibo_fecha'] = $reciboFecha !== '' ? $reciboFecha : null;
        $datos['tas_costo'] = $costo;
        $datos['tas_pagos_adelantados'] = $adelantados;

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        return $datos;
    }

    /** @param array<string,string> $errores */
    private function monto(mixed $valor, string $campo, string $etiqueta, array &$errores): float
    {
        $texto = str_replace(',', '.', trim((string) $valor));

        if ($texto === '') {
            return 0.0;
        }

        if (!is_numeric($texto) || (float) $texto < 0 || (float) $texto > 99999999.99) {
            $errores[$campo] = $etiqueta . ' debe ser un monto válido (0 o más).';

            return 0.0;
        }

        return round((float) $texto, 2);
    }

    private function fechaValida(string $fecha): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)
            && checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4));
    }

    /** Art. 51: el costo se reparte 50 % para la sede que recibe y 50 % para el Consejo Directivo Nacional. */
    private function reparto(float $costo): array
    {
        $mitad = round($costo / 2, 2);

        return ['sede_destino' => $mitad, 'consejo_nacional' => round($costo - $mitad, 2)];
    }

    /** Suma días hábiles (lunes a viernes; los feriados no se consideran). */
    private function sumarDiasHabiles(string $fecha, int $dias): string
    {
        $d = new \DateTimeImmutable($fecha);

        while ($dias > 0) {
            $d = $d->modify('+1 day');

            if ((int) $d->format('N') < 6) {
                $dias--;
            }
        }

        return $d->format('Y-m-d');
    }

    /**
     * Fila ya lista para la tabla y el detalle.
     *
     * @param array<string,mixed> $f
     * @return array<string,mixed>
     */
    private function resumen(array $f): array
    {
        $nombre = trim(($f['tas_ape_paterno'] ?? '') . ' ' . ($f['tas_ape_materno'] ?? '') . ', ' . ($f['tas_nombres'] ?? ''), ' ,');
        $limite = null;
        $avisoEstado = 'No aplica';

        if ($f['tas_tipo'] === 'Entrante' && $f['tas_estado'] === 'Completado' && $f['tas_fecha_traslado'] !== null) {
            $limite = $this->sumarDiasHabiles(substr((string) $f['tas_fecha_traslado'], 0, 10), 2);

            if ($f['tas_fecha_aviso_nacional'] !== null) {
                $avisoEstado = substr((string) $f['tas_fecha_aviso_nacional'], 0, 10) <= $limite ? 'Cumplido' : 'Cumplido fuera de plazo';
            } else {
                $avisoEstado = date('Y-m-d') > $limite ? 'Vencido' : 'Pendiente';
            }
        }

        return [
            'tas_id' => (int) $f['tas_id'],
            'tas_tipo' => (string) $f['tas_tipo'],
            'col_id' => $f['col_id'] !== null ? (int) $f['col_id'] : null,
            'solicitante' => $nombre !== '' ? $nombre : '(sin nombre)',
            'documento' => trim((string) ($f['tipo_dociden_abreviatura'] ?? '') . ' ' . (string) ($f['tas_nro_dociden'] ?? '')),
            'tas_sede_origen' => (string) $f['tas_sede_origen'],
            'tas_sede_destino' => (string) $f['tas_sede_destino'],
            'tas_estado' => (string) $f['tas_estado'],
            'tas_fecha_solicitud' => substr((string) $f['tas_fecha_solicitud'], 0, 10),
            'tas_costo' => (float) $f['tas_costo'],
            'aviso_limite' => $limite,
            'aviso_estado' => $avisoEstado,
        ];
    }
}
