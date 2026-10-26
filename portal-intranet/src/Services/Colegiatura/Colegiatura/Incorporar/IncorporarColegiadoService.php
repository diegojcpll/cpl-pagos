<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Incorporar;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar\DocumentoPostulanteRepository;
use PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadoRepository;
use PortalIntranet\Services\Colegiatura\Colegiatura\Constancias\CobroConstanciaService;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Migrado desde api/gestion_colegiado/incorporar_colegiados.php. */
final class IncorporarColegiadoService
{
    private readonly DocumentoPostulanteService $documentos;

    public function __construct(
        private readonly IncorporarColegiadoRepository $repositorio,
        ?DocumentoPostulanteService $documentos = null,
        private readonly ?CobroConstanciaService $cobro = null,
    ) {
        $this->documentos = $documentos ?? new DocumentoPostulanteService(new DocumentoPostulanteRepository());
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPendientes(): array
    {
        $filas = $this->repositorio->listarPendientes();

        $data = [];
        foreach ($filas as $f) {
            $data[] = [
                'tc_id' => (int) $f['tc_id'],
                'tra_id' => $f['tra_id'] !== null ? (int) $f['tra_id'] : null,
                'nombre_completo' => $this->nombreCompletoTramite($f) ?: '(Sin nombre registrado)',
                'tipo_documento' => trim((string) ($f['tipo_dociden_nombre'] ?? '')) ?: '-',
                'tipo_documento_abrev' => trim((string) ($f['tipo_dociden_abreviatura'] ?? '')) ?: '',
                'nro_documento' => trim((string) ($f['per_nro_dociden'] ?? '')) ?: '-',
                'email' => trim((string) ($f['per_email'] ?? '')) ?: '-',
                'celular' => trim((string) ($f['per_celular'] ?? '')) ?: '-',
                // 'tra_estado' es null cuando el tramite general quedó
                // huérfano (sin tra_id vinculado) -- se muestra igual como
                // "Sin trámite vinculado" en vez de bloquear el registro.
                'estado_tramite' => trim((string) ($f['tra_estado'] ?? '')) ?: null,
                'fecha_solicitud' => $f['tra_fecha_creacion'] ?? null,
            ];
        }

        return $data;
    }

    /** @return array{categorias:array<int,array<string,mixed>>} */
    public function catalogos(): array
    {
        return ['categorias' => $this->repositorio->listarCategorias()];
    }

    /** @return array<string,mixed> */
    public function obtener(int $tcId, string $basePath): array
    {
        if ($tcId <= 0) {
            throw new ValidationException('Identificador no válido.');
        }

        $tc = $this->repositorio->buscarPostulantePorId($tcId);

        if ($tc === null) {
            throw new RegistroNoEncontradoException('El postulante no fue encontrado.');
        }

        if ($tc['col_id'] !== null) {
            throw new RegistroEnUsoException('Este postulante ya fue incorporado.', 0);
        }

        $ubicacion = implode(', ', array_filter([
            trim((string) ($tc['ubigeo_dep'] ?? '')),
            trim((string) ($tc['ubigeo_prov'] ?? '')),
            trim((string) ($tc['ubigeo_dis'] ?? '')),
        ]));

        $generoTexto = ((string) ($tc['per_genero'] ?? '')) === 'F' ? 'Femenino' : (((string) ($tc['per_genero'] ?? '')) === 'M' ? 'Masculino' : '-');
        $estcivMap = ['S' => 'Soltero(a)', 'C' => 'Casado(a)', 'D' => 'Divorciado(a)', 'V' => 'Viudo(a)'];
        $estcivTexto = $estcivMap[(string) ($tc['per_estciv'] ?? '')] ?? '-';

        // $basePath es la base del dominio principal (MAIN_SITE_URL): los archivos viven en su raíz.
        $documentos = $this->documentos->panel($tcId, $basePath);

        $nombres = trim((string) ($tc['per_nombres'] ?? ''));
        $apePaterno = trim((string) ($tc['per_ape_paterno'] ?? ''));

        return [
            'tc_id' => (int) $tc['tc_id'],
            'nombre_completo' => $this->nombreCompletoTramite($tc) ?: '(Sin nombre registrado)',
            'tipo_documento' => trim((string) ($tc['tipo_dociden_nombre'] ?? '')) ?: '-',
            'nro_documento' => trim((string) ($tc['per_nro_dociden'] ?? '')) ?: '-',
            'nacionalidad' => trim((string) ($tc['nac_nombre'] ?? '')) ?: '-',
            'genero' => $generoTexto,
            'estado_civil' => $estcivTexto,
            'num_hijos' => (int) ($tc['per_num_hijos'] ?? 0),
            'fecha_nacimiento' => trim((string) ($tc['per_fecnac'] ?? '')) ?: '-',
            'direccion' => trim((string) ($tc['per_direccion'] ?? '')) ?: '-',
            'ubicacion' => $ubicacion ?: '-',
            'telefono' => trim((string) ($tc['per_telefono'] ?? '')) ?: '-',
            'celular' => trim((string) ($tc['per_celular'] ?? '')) ?: '-',
            'email' => trim((string) ($tc['per_email'] ?? '')) ?: '-',
            'grado_academico' => trim((string) ($tc['ga_nombre'] ?? '')) ?: '-',
            'aseguradora' => trim((string) ($tc['aseg_nombre'] ?? '')) ?: '-',
            'situacion_laboral' => trim((string) ($tc['sl_nombre'] ?? '')) ?: '-',
            'estado_tramite' => trim((string) ($tc['tra_estado'] ?? '')) ?: null,
            'documentos' => $documentos,
            // Derecho de incorporación: lo que costó el trámite (o el monto del tipo «Colegiatura»); se puede editar al cobrar.
            'monto_derecho_sugerido' => (float) ($tc['tra_costo'] ?? 0) > 0 ? round((float) $tc['tra_costo'], 2) : round($this->repositorio->montoDerechoColegiatura(), 2),
            // Sugerencias para el formulario de incorporación (el admin las
            // puede editar antes de guardar).
            'sugerencia_usuario' => $this->generarNombreUsuario($nombres, $apePaterno),
            'sugerencia_contrasena' => $this->generarContrasenaTemporal(),
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{col_id:int,per_id:int,num_colegiatura:string,usuario:array{usu_id:int,usu_nombre_usuario:string}|null,cobrado:float}
     */
    public function incorporar(array $input): array
    {
        $tcId = (int) ($input['tc_id'] ?? 0);
        $numColegiatura = trim((string) ($input['col_nro_registro_cpp'] ?? ''));
        $fechaIncorporacion = trim((string) ($input['fecha_incorporacion'] ?? ''));
        $catId = (int) ($input['cat_id'] ?? 0);
        $crearUsuario = (bool) ($input['crear_usuario'] ?? false);
        $usuNombre = trim((string) ($input['usu_nombre_usuario'] ?? ''));
        $usuPassword = (string) ($input['usu_password'] ?? '');
        $cobrarDerecho = (bool) ($input['cobrar_derecho'] ?? false) && $this->cobro !== null && $catId !== 3; // 3 = Honorario: sin derechos (Art. 15)
        $montoDerecho = round((float) ($input['monto_derecho'] ?? 0), 2);
        $fpCodigo = trim((string) ($input['fp_codigo'] ?? ''));
        $referencia = trim((string) ($input['referencia'] ?? ''));

        $tc = $this->repositorio->buscarPostulantePorId($tcId);

        if ($tc === null) {
            throw new RegistroNoEncontradoException('El postulante no fue encontrado.');
        }

        if ($tc['col_id'] !== null) {
            throw new RegistroEnUsoException('Este postulante ya fue incorporado.', 0);
        }

        $errores = [];

        if ($numColegiatura === '') {
            $errores['col_nro_registro_cpp'] = 'Ingresa el número de colegiatura asignado por el padrón nacional.';
        } elseif ($this->repositorio->existeNumeroColegiatura($numColegiatura)) {
            $errores['col_nro_registro_cpp'] = 'Ya existe un colegiado con ese número de colegiatura.';
        }

        if (
            $fechaIncorporacion === ''
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaIncorporacion)
            || !checkdate((int) substr($fechaIncorporacion, 5, 2), (int) substr($fechaIncorporacion, 8, 2), (int) substr($fechaIncorporacion, 0, 4))
        ) {
            $errores['fecha_incorporacion'] = 'Ingresa una fecha de incorporación válida.';
        }

        if ($catId <= 0 || !$this->repositorio->existeCategoria($catId)) {
            $errores['cat_id'] = 'Selecciona una categoría válida.';
        }

        // El propio expediente (Requisito 2 del Estatuto, Art. 13): no debe
        // existir ya una PERSONA con el mismo documento -- evita duplicar
        // identidades si el formulario se procesa dos veces por error.
        $tipoDociden = (string) ($tc['tipo_dociden_id'] ?? '');
        $nroDociden = trim((string) ($tc['per_nro_dociden'] ?? ''));

        if ($nroDociden !== '' && $tipoDociden !== '') {
            require_once PROJECT_ROOT . '/core/lib/DocumentoIdentidad.php';
            $errorDocumento = \DocumentoIdentidad::validar($tipoDociden, $nroDociden);
            if ($errorDocumento !== null) {
                $errores['general'] = $errorDocumento . ' Corrígelo en el expediente antes de incorporar.';
            }
        }

        // Si ya hay una persona con ese documento: si YA es colegiada se bloquea (no se incorpora dos veces); si solo está registrada
        // como persona (por ejemplo desde Pagos, como deudor) se reutiliza en lugar de duplicarla.
        $personaExistente = ($nroDociden !== '' && $tipoDociden !== '') ? $this->repositorio->personaPorDocumento($tipoDociden, $nroDociden) : null;

        if ($personaExistente !== null && $personaExistente['col_id'] !== null) {
            $errores['general'] = 'Esta persona ya es colegiada'
                . ($personaExistente['col_nro_registro_cpp'] !== null ? ' (N.° ' . $personaExistente['col_nro_registro_cpp'] . ')' : '')
                . ': no se puede incorporar dos veces. Si es otra persona, corrige el documento en el expediente.';
        }

        if ($crearUsuario) {
            if ($usuNombre === '') {
                $errores['usu_nombre_usuario'] = 'Ingresa el nombre de usuario.';
            } elseif ($this->repositorio->existeNombreUsuario($usuNombre)) {
                $errores['usu_nombre_usuario'] = 'Ese nombre de usuario ya está en uso.';
            }

            if (mb_strlen($usuPassword, 'UTF-8') < 8) {
                $errores['usu_password'] = 'La contraseña debe tener al menos 8 caracteres.';
            }
        }

        // Para colegiarse hay que entregar todos los documentos: cada requisito debe estar aprobado (o recibido en
        // ventanilla) en la pestaña Documentos. Los honorarios (Art. 15) no presentan documentos.
        if (!isset($errores['cat_id'])) {
            $pendientes = $this->documentos->pendientesParaIncorporar($tcId, $catId);
            if ($pendientes !== []) {
                $mensaje = 'Faltan documentos por aprobar: ' . implode(', ', $pendientes) . '. Revísalos en la pestaña Documentos.';
                $errores['general'] = isset($errores['general']) ? $errores['general'] . ' ' . $mensaje : $mensaje;
            }
        }

        // El derecho de incorporación se cobra en este mismo paso y queda registrado en Pagos (caja, reportes, comprobante).
        if ($cobrarDerecho) {
            if ($montoDerecho <= 0) {
                $errores['monto_derecho'] = 'Ingresa el monto del derecho de incorporación.';
            }

            if ($fpCodigo === '') {
                $errores['fp_codigo'] = 'Elige la forma de pago con la que se cobró.';
            }

            if (!hasPermission('colegiado_pago', 'register_payment')) {
                $mensaje = 'Cobrar el derecho registra un pago: necesitas también el permiso «Registrar pago» de Pagos. Desmarca el cobro si ya se registró allí.';
                $errores['general'] = isset($errores['general']) ? $errores['general'] . ' ' . $mensaje : $mensaje;
            }
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        return $this->repositorio->transaccion(function () use ($tc, $tcId, $numColegiatura, $fechaIncorporacion, $catId, $crearUsuario, $usuNombre, $usuPassword, $personaExistente, $cobrarDerecho, $montoDerecho, $fpCodigo, $referencia) {
            $perId = $personaExistente !== null ? $personaExistente['per_id'] : $this->repositorio->crearPersona([
                'tipo_dociden_id' => $tc['tipo_dociden_id'] !== '' ? $tc['tipo_dociden_id'] : null,
                'per_nro_dociden' => (string) ($tc['per_nro_dociden'] ?? '') !== '' ? $tc['per_nro_dociden'] : null,
                'per_ape_paterno' => $tc['per_ape_paterno'],
                'per_ape_materno' => $tc['per_ape_materno'],
                'per_nombres' => $tc['per_nombres'],
                'nac_nombre' => $tc['nac_nombre'],
                'per_genero' => $tc['per_genero'],
                'per_fecha_nacimiento' => $tc['per_fecnac'],
                'per_direccion' => $tc['per_direccion'],
                'ubigeo_id' => $tc['per_ubigeo'],
                'per_telefono' => $tc['per_telefono'],
                'per_celular' => $tc['per_celular'],
                'per_email' => $tc['per_email'],
            ]);

            // Estado de habilitación inicial: "Habilitado" -- recién
            // incorporado, sin ninguna sanción ni deuda todavía.
            $esthabId = $this->repositorio->idEstadoHabilitacionPorAbreviatura('HAB');

            $colId = $this->repositorio->crearColegiado([
                'per_id' => $perId,
                'col_nro_registro_cpp' => $numColegiatura,
                'col_estciv' => $tc['per_estciv'],
                'col_nro_hijos_depend' => $tc['per_num_hijos'],
                'aseg_id' => $tc['aseg_id'],
                'cat_id' => $catId,
                'esthab_id' => $esthabId,
                'col_fecha_registro' => $fechaIncorporacion,
                // Estatuto Art. 99.f: el carné de colegiatura vence a los 2 años de su emisión
                // (la renovación es obligatoria); se cuenta desde la incorporación.
                'col_fecha_vigencia' => date('Y-m-d', strtotime($fechaIncorporacion . ' +2 years')),
                'ga_id' => $tc['ga_id'],
                'sl_id' => $tc['sl_id'],
            ]);

            $this->repositorio->vincularTramiteAColegiado($tcId, $colId);

            // Su cuota del mes vigente nace con la incorporación; la del mes siguiente la genera sola la corrida del día 1.
            \PortalIntranet\Services\Pagos\CuotasAutomaticas::alIncorporar($this->repositorio->conexion(), (int) $perId);

            // El checklist del colegiado queda cumplido con lo aprobado y se le pone la foto de perfil elegida.
            $resultadoDocumentos = $this->documentos->aplicarAlIncorporar($tcId, $colId, $perId, $catId);

            // Todo o nada: si el cobro falla, el colegiado tampoco queda incorporado (comparten transacción).
            $cobrado = 0.0;

            if ($cobrarDerecho) {
                try {
                    $this->cobro->cobrarConcepto(
                        (int) $perId,
                        'COL-DER-INSC',
                        $montoDerecho,
                        $fpCodigo,
                        $referencia !== '' ? $referencia : 'INC-' . $numColegiatura,
                        'Derecho de incorporación - N.° ' . $numColegiatura,
                        'Derecho de incorporación'
                    );
                } catch (\PortalIntranet\Shared\ValidationException $error) {
                    throw new ValidationException('Revisa los campos señalados.', $error->errores);
                }

                $cobrado = $montoDerecho;
            }

            $usuarioCreado = null;

            // Si la persona ya tenía usuario de acceso, no se crea otro (solo se le asigna el cargo de colegiado si faltaba).
            if ($crearUsuario && $personaExistente !== null && $personaExistente['usu_id'] !== null) {
                $this->repositorio->asignarCargo($personaExistente['usu_id'], IncorporarColegiadoRepository::CARGO_COLEGIADO_ID);
                $usuarioCreado = ['usu_id' => $personaExistente['usu_id'], 'usu_nombre_usuario' => '(ya tenía usuario)'];
            } elseif ($crearUsuario) {
                $hash = password_hash($usuPassword, PASSWORD_DEFAULT);
                $usuId = $this->repositorio->crearUsuario($perId, $usuNombre, $hash);
                $this->repositorio->asignarCargo($usuId, IncorporarColegiadoRepository::CARGO_COLEGIADO_ID);

                $usuarioCreado = ['usu_id' => $usuId, 'usu_nombre_usuario' => $usuNombre];
            }

            return [
                'col_id' => $colId,
                'per_id' => $perId,
                'num_colegiatura' => $numColegiatura,
                'usuario' => $usuarioCreado,
                'foto_perfil' => $resultadoDocumentos['foto'],
                'cobrado' => $cobrado,
            ];
        });
    }

    /** Descarta una solicitud pendiente que no se va a incorporar (el trámite queda Rechazado, ver el repositorio). */
    public function descartar(int $tcId): void
    {
        if ($tcId <= 0) {
            throw new ValidationException('Identificador no válido.');
        }

        $tc = $this->repositorio->buscarPostulantePorId($tcId);

        if ($tc === null) {
            throw new RegistroNoEncontradoException('El postulante no fue encontrado (quizá ya se descartó).');
        }

        if ($tc['col_id'] !== null) {
            throw new RegistroEnUsoException('Este postulante ya fue incorporado y no se puede descartar.', 0);
        }

        $traId = $tc['tra_id'] !== null ? (int) $tc['tra_id'] : null;
        $this->repositorio->descartarPostulante($tcId, $traId, 'Solicitud descartada desde Incorporar colegiados el ' . date('d/m/Y H:i') . '.');
    }

    /** @param array<string,mixed> $t */
    private function nombreCompletoTramite(array $t): string
    {
        return trim(($t['per_nombres'] ?? '') . ' ' . ($t['per_ape_paterno'] ?? '') . ' ' . ($t['per_ape_materno'] ?? ''));
    }

    private function generarNombreUsuario(string $nombres, string $apePaterno): string
    {
        $primerNombre = trim(explode(' ', trim($nombres))[0] ?? '');
        $base = strtolower(trim($primerNombre . '.' . $apePaterno));
        $base = preg_replace('/[^a-z0-9.]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $base) ?: $base);
        $base = $base !== '' ? $base : 'colegiado';

        $candidato = $base;
        $sufijo = 1;

        while ($this->repositorio->existeNombreUsuario($candidato)) {
            $sufijo++;
            $candidato = $base . $sufijo;
        }

        return $candidato;
    }

    private function generarContrasenaTemporal(): string
    {
        // 10 caracteres alfanuméricos, sin ambigüedades visuales (0/O, 1/l/I).
        $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $contrasena = '';

        for ($i = 0; $i < 10; $i++) {
            $contrasena .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }

        return $contrasena;
    }
}
