<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Incorporar;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar\DocumentoPostulanteRepository;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/**
 * Revisión documento por documento de un postulante de colegiatura (pestaña «Documentos» de Incorporar
 * colegiados). Cada requisito pasa por: sin enviar -> por revisar -> aprobado / observado. Un requisito
 * observado le llega al postulante por correo con un enlace de un solo uso para volver a subirlo.
 *
 * El estado de un requisito se deduce de sus archivos vigentes: S sin enviar, P por revisar (hay alguno sin
 * revisar), O observado, A aprobado (todos aprobados o recibido en ventanilla).
 */
final class DocumentoPostulanteService
{
    private const VIGENCIA_ENLACE_DIAS = 15;
    private const LADO_MINIMO_FOTO = 300;

    public function __construct(private readonly DocumentoPostulanteRepository $repositorio)
    {
        require_once PROJECT_ROOT . '/core/lib/SubidaSegura.php';
        require_once PROJECT_ROOT . '/core/lib/FotoPerfil.php';
    }

    /**
     * Todo lo que necesita la pestaña: un bloque por requisito con sus archivos y estado, el avance y los
     * archivos antiguos «sin clasificar» (solicitudes hechas antes de que el formulario separara por requisito).
     *
     * @return array<string,mixed>
     */
    /**
     * Archivo de un documento del postulante para verlo o descargarlo desde el intranet (sin depender de que la carpeta
     * de subidas sea pública). Solo sirve archivos de ESTE expediente, dentro de las carpetas de subidas permitidas.
     * $tcdId es el documento registrado; para las solicitudes antiguas (sin clasificar) se indica su $rutaLegada.
     *
     * @return array{ruta:string,nombre:string,mime:string}
     */
    public function archivo(int $tcId, int $tcdId, string $rutaLegada): array
    {
        if ($tcId <= 0) {
            throw new ValidationException('Identificador no válido.');
        }

        if ($tcdId > 0) {
            $doc = $this->repositorio->buscarDocumento($tcdId);

            if ($doc === null || (int) $doc['tc_id'] !== $tcId || (string) ($doc['tcd_ruta'] ?? '') === '') {
                throw new RegistroNoEncontradoException('El documento no existe.');
            }

            $ruta = (string) $doc['tcd_ruta'];
            $nombre = (string) ($doc['tcd_nombre_original'] ?: basename($ruta));
        } else {
            $tc = $this->repositorio->expediente($tcId);
            $rutas = $tc === null ? [] : array_map('trim', explode(',', (string) ($tc['rutas_pdf'] ?? '')));

            if ($rutaLegada === '' || !in_array($rutaLegada, $rutas, true)) {
                throw new RegistroNoEncontradoException('El documento no existe.');
            }

            $ruta = $rutaLegada;
            $nombre = basename($ruta);
        }

        $fisicas = \PortalIntranet\Support\AdjuntosFisicos::resolver([$ruta]);

        if ($fisicas === []) {
            throw new RegistroNoEncontradoException('El archivo ya no está en el servidor.');
        }

        $mime = match (strtolower(pathinfo($fisicas[0], PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'application/octet-stream',
        };

        return ['ruta' => $fisicas[0], 'nombre' => $nombre, 'mime' => $mime];
    }

    /**
     * Todos los archivos digitales del postulante para bajarlos juntos en un ZIP, en una carpeta por requisito
     * («Título Profesional/documento.pdf»). Las recepciones en ventanilla no tienen archivo y no entran.
     *
     * @return array{nombre:string,archivos:array<int,array{ruta:string,destino:string}>}
     */
    public function paraZip(int $tcId): array
    {
        $tc = $tcId > 0 ? $this->repositorio->expediente($tcId) : null;

        if ($tc === null) {
            throw new RegistroNoEncontradoException('El postulante no fue encontrado.');
        }

        $extranjero = $this->repositorio->esExtranjero($tc['nac_nombre'] ?? null);
        $nombresRequisito = [];
        foreach ($this->repositorio->requisitosPara($extranjero ? 2 : 1, $extranjero) as $r) {
            $nombresRequisito[(int) $r['req_id']] = (string) $r['nombre'];
        }

        $limpio = static function (string $texto): string {
            $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
                'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);

            return trim((string) preg_replace('/ {2,}/', ' ', (string) preg_replace('/[^A-Za-z0-9._ -]+/', ' ', $texto)), ' ._') ?: 'documento';
        };

        $archivos = [];
        $usados = [];
        $orden = 0;

        foreach ($this->repositorio->documentosVigentes($tcId) as $d) {
            if ((int) $d['tcd_fisico'] === 1 || (string) ($d['tcd_ruta'] ?? '') === '') {
                continue;
            }

            $fisicas = \PortalIntranet\Support\AdjuntosFisicos::resolver([(string) $d['tcd_ruta']]);

            if ($fisicas === []) {
                continue;
            }

            $carpeta = sprintf('%02d - %s', array_search((int) $d['req_id'], array_keys($nombresRequisito), true) + 1, $limpio($nombresRequisito[(int) $d['req_id']] ?? 'Otros documentos'));
            $base = $limpio((string) ($d['tcd_nombre_original'] ?: basename($fisicas[0])));
            $destino = $carpeta . '/' . $base;

            while (isset($usados[strtolower($destino)])) {
                $orden++;
                $destino = $carpeta . '/' . pathinfo($base, PATHINFO_FILENAME) . '_' . $orden . '.' . pathinfo($base, PATHINFO_EXTENSION);
            }

            $usados[strtolower($destino)] = true;
            $archivos[] = ['ruta' => $fisicas[0], 'destino' => $destino];
        }

        $nombre = $limpio(trim(($tc['per_nombres'] ?? '') . ' ' . ($tc['per_ape_paterno'] ?? '')));

        return ['nombre' => 'Documentos - ' . $nombre, 'archivos' => $archivos];
    }

    public function panel(int $tcId, string $sitioPrincipal): array
    {
        $tc = $this->expedientePendiente($tcId);
        $extranjero = $this->repositorio->esExtranjero($tc['nac_nombre'] ?? null);
        $catSugerida = $extranjero ? 2 : 1;

        $requisitos = $this->repositorio->requisitosPara($catSugerida, $extranjero);
        $documentos = $this->repositorio->documentosVigentes($tcId);

        $porRequisito = [];
        foreach ($documentos as $d) {
            $porRequisito[(int) ($d['req_id'] ?? 0)][] = $d;
        }

        $salida = [];
        $aprobados = 0;
        foreach ($requisitos as $r) {
            $filas = $porRequisito[$r['req_id']] ?? [];
            $archivos = [];
            $observacion = '';

            foreach ($filas as $d) {
                if ((string) $d['tcd_estado'] === 'O' && $observacion === '') {
                    $observacion = (string) ($d['tcd_observacion'] ?? '');
                }
                $archivos[] = [
                    'tcd_id' => (int) $d['tcd_id'],
                    'nombre' => (string) ($d['tcd_nombre_original'] ?: basename((string) $d['tcd_ruta'])),
                    'url' => $d['tcd_ruta'] ? $this->url($sitioPrincipal, (string) $d['tcd_ruta']) : null,
                    'es_imagen' => strncmp((string) ($d['tcd_mime'] ?? ''), 'image/', 6) === 0,
                    'fisico' => (int) $d['tcd_fisico'] === 1,
                    'estado' => (string) $d['tcd_estado'],
                    'es_perfil' => (int) $d['tcd_es_perfil'] === 1,
                    'origen' => (string) $d['tcd_origen'],
                ];
            }

            $estado = $this->estadoDeRequisito(array_column($archivos, 'estado'));
            if ($estado === 'A') {
                $aprobados++;
            }

            $conArchivo = count(array_filter($archivos, static fn(array $a): bool => !$a['fisico']));
            $salida[] = [
                'req_id' => $r['req_id'],
                'nombre' => $r['nombre'],
                'ayuda' => $r['ayuda'],
                'max' => $r['max'],
                'solo_imagen' => $r['solo_imagen'],
                'foto_perfil' => $r['foto_perfil'],
                'estado' => $estado,
                'observacion' => $observacion,
                'archivos' => $archivos,
                'restantes' => max(0, $r['max'] - $conArchivo),
                'recibido_ventanilla' => $archivos !== [] && count(array_filter($archivos, static fn(array $a): bool => $a['fisico'])) === count($archivos),
            ];
        }

        // Solicitudes antiguas: sus archivos están solo en rutas_pdf, sin requisito asignado.
        $sinClasificar = [];
        $registradas = $this->repositorio->todasLasRutas($tcId);
        foreach (array_filter(array_map('trim', explode(',', (string) ($tc['rutas_pdf'] ?? '')))) as $ruta) {
            if (!in_array($ruta, $registradas, true)) {
                $sinClasificar[] = ['nombre' => basename($ruta), 'ruta' => $ruta, 'url' => $this->url($sitioPrincipal, $ruta)];
            }
        }

        return [
            'requisitos' => $salida,
            'sin_clasificar' => $sinClasificar,
            'total' => count($salida),
            'aprobados' => $aprobados,
            'completo' => $aprobados === count($salida),
            'extranjero' => $extranjero,
        ];
    }

    /** Aprueba, observa o devuelve a «por revisar» un requisito completo. Devuelve si el correo de observación salió. */
    public function revisar(int $tcId, int $reqId, string $decision, string $observacion, int $usuId): array
    {
        $decision = strtoupper(trim($decision));
        if (!in_array($decision, ['A', 'O', 'P'], true)) {
            throw new ValidationException('Decisión no válida.');
        }

        $tc = $this->expedientePendiente($tcId);
        $req = $this->requisitoAplicable($tc, $reqId);

        $filas = $this->repositorio->documentosDeRequisito($tcId, $reqId);
        if ($filas === []) {
            throw new ValidationException('Este requisito todavía no tiene archivo. Adjúntalo o márcalo como recibido en ventanilla.');
        }

        $observacion = trim($observacion);
        if ($decision === 'O') {
            if (strlen($observacion) < 5) {
                throw new ValidationException('Escribe el motivo de la observación (mínimo 5 caracteres).');
            }
            if (strlen($observacion) > 500) {
                throw new ValidationException('El motivo no puede pasar de 500 caracteres.');
            }
            if (count(array_filter($filas, static fn(array $f): bool => (int) $f['tcd_fisico'] === 1)) === count($filas)) {
                throw new ValidationException('Un requisito recibido en ventanilla no tiene archivo que observar. Quítalo o adjunta el archivo.');
            }
        }

        $correoEnviado = null;

        $this->repositorio->transaccion(function () use ($tcId, $reqId, $decision, $observacion, $usuId): void {
            if ($decision === 'P') {
                // Volver a «por revisar»: si era una recepción en ventanilla, el requisito queda otra vez sin enviar.
                $this->repositorio->borrarRecepcionesFisicas($tcId, $reqId);
                $this->repositorio->cambiarEstadoRequisito($tcId, $reqId, 'P', null, $usuId);
            } else {
                $this->repositorio->cambiarEstadoRequisito($tcId, $reqId, $decision, $observacion, $usuId);
            }
        });

        if ($decision === 'O') {
            $correoEnviado = $this->avisarObservacion($tc, $tcId, $req, $observacion);
        }

        return ['correo' => $correoEnviado];
    }

    /**
     * Marca como recibido en ventanilla un requisito (o, con $reqId = 0, todos los que aún no tienen nada): sirve para
     * el trámite presencial, donde el documento se entrega en papel y no se sube.
     */
    public function marcarRecibidoVentanilla(int $tcId, int $reqId, int $usuId): int
    {
        $tc = $this->expedientePendiente($tcId);

        if ($reqId > 0) {
            $destinos = [$this->requisitoAplicable($tc, $reqId)];
        } else {
            $extranjero = $this->repositorio->esExtranjero($tc['nac_nombre'] ?? null);
            $destinos = $this->repositorio->requisitosPara($extranjero ? 2 : 1, $extranjero);
        }

        $marcados = 0;
        $this->repositorio->transaccion(function () use ($destinos, $tcId, $usuId, &$marcados): void {
            foreach ($destinos as $r) {
                if ($this->repositorio->documentosDeRequisito($tcId, $r['req_id']) !== []) {
                    continue; // ya tiene archivo o recepción: se revisa con Aprobar / Observar
                }
                $this->repositorio->insertarDocumento([
                    'tc_id' => $tcId, 'req_id' => $r['req_id'], 'estado' => 'A', 'fisico' => 1, 'origen' => 'I', 'revisado_por' => $usuId > 0 ? $usuId : null,
                ]);
                $marcados++;
            }
        });

        if ($marcados === 0 && $reqId > 0) {
            throw new ValidationException('Este requisito ya tiene archivo o ya está registrado.');
        }

        return $marcados;
    }

    /**
     * El personal adjunta archivos de un requisito (por ejemplo, documentos que el postulante entregó escaneados).
     *
     * @param array<int,array{name:string,tmp_name:string,error:int,size:int}> $archivos
     */
    public function adjuntar(int $tcId, int $reqId, array $archivos, int $usuId): void
    {
        $tc = $this->expedientePendiente($tcId);
        $req = $this->requisitoAplicable($tc, $reqId);

        if ($archivos === []) {
            throw new ValidationException('Elige al menos un archivo.');
        }

        $existentes = array_filter($this->repositorio->documentosDeRequisito($tcId, $reqId), static fn(array $f): bool => (int) $f['tcd_fisico'] === 0);
        if (count($existentes) + count($archivos) > $req['max']) {
            throw new ValidationException('Este requisito admite como máximo ' . $req['max'] . ' archivo(s); ya tiene ' . count($existentes) . '.');
        }

        // Se revisa todo antes de guardar nada.
        $validos = [];
        foreach ($archivos as $a) {
            $etiqueta = \SubidaSegura::nombreOriginalLimpio($a['name'], 60);
            if ($a['error'] !== UPLOAD_ERR_OK) {
                throw new ValidationException($etiqueta . ': ' . \SubidaSegura::mensajeError($a['error']));
            }
            $r = \SubidaSegura::inspeccionar($a['tmp_name'], $req['solo_imagen'], \SubidaSegura::MAX_BYTES_POR_DEFECTO, $req['foto_perfil'] ? self::LADO_MINIMO_FOTO : 0);
            if (!$r['ok']) {
                throw new ValidationException($etiqueta . ': ' . $r['error']);
            }
            $validos[] = ['tmp' => $a['tmp_name'], 'nombre' => $a['name']] + $r;
        }

        $carpeta = PROJECT_ROOT . '/uploads/tramites';
        if (!\SubidaSegura::prepararCarpeta($carpeta)) {
            throw new \RuntimeException('No se pudo preparar la carpeta de documentos.');
        }

        $guardados = [];
        try {
            $this->repositorio->transaccion(function () use ($validos, $tcId, $reqId, $usuId, $carpeta, &$guardados): void {
                // Si el requisito estaba «recibido en ventanilla» y ahora llega el archivo, la recepción se reemplaza.
                $this->repositorio->borrarRecepcionesFisicas($tcId, $reqId);

                foreach ($validos as $n => $v) {
                    $nombre = \SubidaSegura::nombreSeguro($tcId . '_' . $reqId . '_i' . ($n + 1), $v['ext']);
                    if (!\SubidaSegura::guardar($v['tmp'], $carpeta . '/' . $nombre)) {
                        throw new \RuntimeException('No se pudo guardar uno de los archivos.');
                    }
                    $guardados[] = $carpeta . '/' . $nombre;

                    $this->repositorio->insertarDocumento([
                        'tc_id' => $tcId, 'req_id' => $reqId, 'ruta' => 'uploads/tramites/' . $nombre,
                        'nombre' => \SubidaSegura::nombreOriginalLimpio($v['nombre']), 'mime' => $v['mime'], 'tamano' => $v['tamano'],
                        'estado' => 'P', 'origen' => 'I',
                    ]);
                }
                $this->repositorio->reconstruirRutas($tcId);
            });
        } catch (\Throwable $e) {
            foreach ($guardados as $huerfano) {
                @unlink($huerfano);
            }
            throw $e;
        }
    }

    /** Elige, entre las imágenes aprobadas, la que será la foto de perfil del colegiado al incorporarlo. */
    public function elegirFoto(int $tcId, int $tcdId): void
    {
        $this->expedientePendiente($tcId);

        $doc = $this->repositorio->buscarDocumento($tcdId);
        if ($doc === null || (int) $doc['tc_id'] !== $tcId || (int) $doc['tcd_vigente'] !== 1) {
            throw new RegistroNoEncontradoException('No se encontró esa imagen en el expediente.');
        }
        if ((int) $doc['tcd_fisico'] === 1 || strncmp((string) ($doc['tcd_mime'] ?? ''), 'image/', 6) !== 0) {
            throw new ValidationException('Solo una imagen puede ser la foto de perfil.');
        }
        if ((string) $doc['tcd_estado'] !== 'A') {
            throw new ValidationException('Primero aprueba el requisito de esa imagen.');
        }

        $this->repositorio->elegirPerfil($tcId, $tcdId);
    }

    /**
     * Nombres de los requisitos que todavía no están aprobados para la categoría con la que se va a incorporar.
     * Vacío = se puede incorporar.
     *
     * @return array<int,string>
     */
    public function pendientesParaIncorporar(int $tcId, int $catId): array
    {
        $tc = $this->expedientePendiente($tcId);
        $extranjero = $this->repositorio->esExtranjero($tc['nac_nombre'] ?? null);

        $porRequisito = [];
        foreach ($this->repositorio->documentosVigentes($tcId) as $d) {
            $porRequisito[(int) ($d['req_id'] ?? 0)][] = (string) $d['tcd_estado'];
        }

        $faltan = [];
        foreach ($this->repositorio->requisitosPara($catId, $extranjero) as $r) {
            if ($this->estadoDeRequisito($porRequisito[$r['req_id']] ?? []) !== 'A') {
                $faltan[] = $r['nombre'];
            }
        }

        return $faltan;
    }

    /**
     * Se llama dentro de la transacción de «Incorporar»: deja cumplido el checklist del colegiado con lo
     * aprobado y le pone la foto de perfil elegida (o la única foto digital aprobada).
     *
     * @return array{foto:bool}
     */
    public function aplicarAlIncorporar(int $tcId, int $colId, int $perId, int $catId): array
    {
        // Aquí el expediente ya quedó vinculado al colegiado, por eso no se usa expedientePendiente().
        $tc = $this->repositorio->expediente($tcId);
        if ($tc === null) {
            throw new RegistroNoEncontradoException('El postulante no fue encontrado.');
        }

        $extranjero = $this->repositorio->esExtranjero($tc['nac_nombre'] ?? null);
        $requisitos = $this->repositorio->requisitosPara($catId, $extranjero);
        $documentos = $this->repositorio->documentosVigentes($tcId);

        $porRequisito = [];
        foreach ($documentos as $d) {
            $porRequisito[(int) ($d['req_id'] ?? 0)][] = $d;
        }

        $reqFotoPerfil = [];
        foreach ($requisitos as $r) {
            if ($this->estadoDeRequisito(array_map(static fn(array $d): string => (string) $d['tcd_estado'], $porRequisito[$r['req_id']] ?? [])) === 'A') {
                $this->repositorio->marcarRequisitoCumplido($colId, $r['req_id']);
            }
            if ($r['foto_perfil']) {
                $reqFotoPerfil[] = $r['req_id'];
            }
        }

        // Foto: la que el personal eligió; si no eligió ninguna y hay una sola foto digital aprobada, esa.
        $elegida = null;
        foreach ($documentos as $d) {
            if ((int) $d['tcd_es_perfil'] === 1 && (string) $d['tcd_estado'] === 'A' && (int) $d['tcd_fisico'] === 0) {
                $elegida = $d;
                break;
            }
        }
        if ($elegida === null) {
            $candidatas = [];
            foreach ($reqFotoPerfil as $reqId) {
                foreach ($porRequisito[$reqId] ?? [] as $d) {
                    if ((string) $d['tcd_estado'] === 'A' && (int) $d['tcd_fisico'] === 0 && strncmp((string) ($d['tcd_mime'] ?? ''), 'image/', 6) === 0) {
                        $candidatas[] = $d;
                    }
                }
            }
            if (count($candidatas) === 1) {
                $elegida = $candidatas[0];
            }
        }

        $foto = false;
        if ($elegida !== null) {
            try {
                $ruta = \FotoPerfil::crear(PROJECT_ROOT . '/' . ltrim((string) $elegida['tcd_ruta'], '/'), PROJECT_ROOT, $perId);
                $this->repositorio->asignarFotoPersona($perId, $ruta);
                $foto = true;
            } catch (\Throwable $e) {
                // La foto no debe impedir la incorporación: queda sin foto y el colegiado puede subir la suya desde su perfil.
                error_log('[Incorporar] No se pudo preparar la foto de perfil: ' . $e->getMessage());
            }
        }

        return ['foto' => $foto];
    }

    // ---------------------------------------------------------------------------------------------

    /** @param array<int,string> $estados Estados de los archivos vigentes de un requisito. */
    private function estadoDeRequisito(array $estados): string
    {
        if ($estados === []) {
            return 'S';
        }
        if (in_array('P', $estados, true)) {
            return 'P';
        }
        if (in_array('O', $estados, true)) {
            return 'O';
        }

        return 'A';
    }

    /** @return array<string,mixed> */
    private function expedientePendiente(int $tcId): array
    {
        if ($tcId <= 0) {
            throw new ValidationException('Identificador no válido.');
        }

        $tc = $this->repositorio->expediente($tcId);
        if ($tc === null) {
            throw new RegistroNoEncontradoException('El postulante no fue encontrado.');
        }
        if ($tc['col_id'] !== null) {
            throw new RegistroEnUsoException('Este postulante ya fue incorporado.', 0);
        }

        return $tc;
    }

    /**
     * @param array<string,mixed> $tc
     * @return array<string,mixed>
     */
    private function requisitoAplicable(array $tc, int $reqId): array
    {
        $extranjero = $this->repositorio->esExtranjero($tc['nac_nombre'] ?? null);
        foreach ($this->repositorio->requisitosPara($extranjero ? 2 : 1, $extranjero) as $r) {
            if ($r['req_id'] === $reqId) {
                return $r;
            }
        }

        throw new ValidationException('Ese requisito no se le pide a este postulante.');
    }

    /**
     * Dirección completa del portal público (un correo necesita una URL absoluta). Sale de MAIN_SITE_URL del .env; si ahí
     * solo hay una ruta (local, o un .env sin declararla) se arma con el dominio actual, quitando el «intranet.» del subdominio.
     */
    private function sitioPublicoAbsoluto(): string
    {
        $sitio = rtrim((string) MAIN_SITE_URL, '/');

        if (preg_match('#^https?://#i', $sitio) === 1) {
            return $sitio;
        }

        $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
        $host = (string) preg_replace('/^intranet\./i', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));

        return $esquema . '://' . $host . $sitio;
    }

    private function url(string $sitioPrincipal, string $ruta): string
    {
        $codificada = implode('/', array_map('rawurlencode', explode('/', ltrim($ruta, '/'))));

        return rtrim($sitioPrincipal, '/') . '/' . $codificada;
    }

    /**
     * Crea el enlace de reenvío y avisa al postulante por correo. true si el correo se pudo enviar o encolar.
     *
     * @param array<string,mixed> $tc
     * @param array<string,mixed> $req
     */
    private function avisarObservacion(array $tc, int $tcId, array $req, string $observacion): bool
    {
        $para = trim((string) ($tc['per_email'] ?? ''));
        if ($para === '') {
            return false;
        }

        try {
            $token = bin2hex(random_bytes(32));
            $this->repositorio->crearEnlaceReenvio(
                $tcId,
                (int) $req['req_id'],
                hash('sha256', $token),
                date('Y-m-d H:i:s', strtotime('+' . self::VIGENCIA_ENLACE_DIAS . ' days'))
            );

            require_once PROJECT_ROOT . '/core/lib/ColegiaturaMailer.php';
            $resultado = \ColegiaturaMailer::notificar([
                'evento' => 'comentario',
                'para' => $para,
                'nombre' => trim(($tc['per_nombres'] ?? '') . ' ' . ($tc['per_ape_paterno'] ?? '')),
                'expediente' => \ColegiaturaMailer::numeroExpediente($tcId),
                'comentario' => 'Documento observado: ' . $req['nombre'] . '. ' . $observacion
                    . "\n\nPuedes volver a subir solo este documento con el botón de abajo (el enlace sirve una vez y vence en " . self::VIGENCIA_ENLACE_DIAS . ' días).',
                'enlace_url' => $this->sitioPublicoAbsoluto() . '/portal-public/servicios_tramites/colegiatura_resubir.php?t=' . $token,
                'enlace_texto' => 'Volver a subir el documento',
            ]);

            return (bool) ($resultado['ok'] ?? false);
        } catch (\Throwable $e) {
            error_log('[Incorporar] No se pudo avisar la observación: ' . $e->getMessage());

            return false;
        }
    }
}
