<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\GestionOperativa;

use DateTime;
use PortalIntranet\Repositories\PortalWeb\GestionOperativa\MesaPartesRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Orquesta MESA_PARTES: backfill de plazos, cierre automático, gestión de estado. Migrado desde api/mesa_partes.php. */
final class MesaPartesService
{
    public function __construct(private readonly MesaPartesRepository $repositorio)
    {
    }

    /** @return array{data:array<int,array<string,mixed>>,stats:array<string,int>} */
    public function listar(string $basePath): array
    {
        foreach ($this->repositorio->listarPendientesDeFechaLimite() as $fila) {
            $fechaBase = $fila['fecha_registro'] ?: date('Y-m-d H:i:s');
            $this->repositorio->establecerFechaLimite((int) $fila['mesa_parte_id'], $this->sumarDiasHabiles((string) $fechaBase));
        }

        $this->repositorio->cerrarPorVencimiento();

        $filas = $this->repositorio->listar();

        $naturales = 0;
        $juridicas = 0;

        $data = array_map(function (array $item) use ($basePath, &$naturales, &$juridicas): array {
            $tipoPersona = mb_strtolower((string) ($item['per_tipo_persona'] ?? ''), 'UTF-8');
            if ($tipoPersona === 'natural') {
                $naturales++;
            } elseif (in_array($tipoPersona, ['juridica', 'jurídica'], true)) {
                $juridicas++;
            }

            return [
                'id' => (int) $item['mesa_parte_id'],
                'tipo_persona' => $this->formatearTipoPersona($item['per_tipo_persona'] ?? ''),
                'tipo_documento' => $item['tipo_dociden_abreviatura'] ?? '',
                'numero_documento' => $item['per_nro_dociden'] ?? '',
                'solicitante' => $this->obtenerSolicitante($item),
                'telefono' => $item['per_telefono'] ?? '',
                'correo' => $item['per_email'] ?? '',
                'direccion' => $item['per_direccion'] ?? '',
                'asunto' => $item['asunto'] ?? '',
                'mensaje' => $item['mensaje'] ?? '',
                'estado' => $item['estado'] ?? 'Registrado',
                'fecha_registro' => $item['fecha_registro'] ?? '',
                'fecha_limite' => $item['fecha_limite'] ?? '',
                'observacion' => $item['observacion'] ?? '',
                // Si el documento de quien escribe coincide con un colegiado, se indica (evita buscarlo a mano).
                'colegiado' => !empty($item['colegiado_nro'])
                    ? 'Colegiado N.° ' . $item['colegiado_nro'] . (!empty($item['colegiado_estado']) ? ' · ' . $item['colegiado_estado'] : '')
                    : '',
                'pdfs' => $this->normalizarRutasPdf($item['rutas_pdf'] ?? '', $basePath),
            ];
        }, $filas);

        return [
            'data' => $data,
            'stats' => ['total' => count($filas), 'naturales' => $naturales, 'juridicas' => $juridicas],
        ];
    }

    /** @return array{estado:string, notificacion:?array<string,mixed>} */
    public function gestionar(int $id, string $accion, string $observacion, string $areaDestino): array
    {
        $permisoPorAccion = [
            'revisar' => 'review',
            'aceptar' => 'accept',
            'observar' => 'observe',
            'rechazar' => 'reject',
            'derivar' => 'derive',
        ];

        if (!isset($permisoPorAccion[$accion])) {
            throw new ValidationException('Acción no reconocida.');
        }

        if (!hasPermission('mesa_partes', $permisoPorAccion[$accion])) {
            throw new ValidationException('No tienes permisos para realizar esta acción.');
        }

        $fila = $this->repositorio->buscarCompleto($id);
        if ($fila === null) {
            throw new RegistroNoEncontradoException('La solicitud no fue encontrada.');
        }

        $estadosPorAccion = [
            'revisar' => ['estado' => 'En revisión', 'obsPorDefecto' => 'Solicitud en revisión.'],
            'aceptar' => ['estado' => 'Aceptado', 'obsPorDefecto' => 'Solicitud aceptada.'],
            'observar' => ['estado' => 'Observado', 'obsPorDefecto' => 'Solicitud observada.'],
            'rechazar' => ['estado' => 'Rechazado', 'obsPorDefecto' => 'Solicitud rechazada.'],
            'derivar' => ['estado' => 'Derivado', 'obsPorDefecto' => null],
        ];

        $nuevoEstado = $estadosPorAccion[$accion]['estado'];

        if ($accion === 'derivar') {
            if ($areaDestino === '') {
                $areaDestino = 'Área no especificada';
            }
            $obs = $observacion !== '' ? $observacion : 'Solicitud derivada al área de ' . $areaDestino . '.';
        } else {
            $obs = $observacion !== '' ? $observacion : $estadosPorAccion[$accion]['obsPorDefecto'];
        }

        $this->repositorio->actualizarEstado($id, $nuevoEstado, $obs);

        // Registra la etapa de seguimiento (rapido) y PREPARA el correo, pero no
        // lo envia aqui: el correo se manda despues de responderle al navegador
        // (ver MesaPartesController), para que "Aceptar" no se quede esperando.
        $notificacion = $this->registrarYPrepararNotificacion($fila, $nuevoEstado, (string) $obs);

        return ['estado' => $nuevoEstado, 'notificacion' => $notificacion];
    }

    /**
     * Registra la etapa de trazabilidad (cuando la solicitud viene de Colegiatura)
     * y devuelve el "payload" del correo a enviar, o null si no hay que notificar.
     *
     * @param array<string,mixed> $fila Fila de mesa_partes (buscarCompleto)
     * @return array<string,mixed>|null
     */
    private function registrarYPrepararNotificacion(array $fila, string $nuevoEstado, string $observacion): ?array
    {
        // Cargar el notificador ANTES de usar cualquiera de sus metodos estaticos.
        require_once PROJECT_ROOT . '/core/lib/ColegiaturaMailer.php';

        $traId = isset($fila['tra_id']) ? (int) $fila['tra_id'] : 0;
        $correo = trim((string) ($fila['per_email'] ?? ''));

        $nombre = trim((string) ($fila['per_razon_social'] ?? '')) !== ''
            ? trim((string) $fila['per_razon_social'])
            : trim(((string) ($fila['per_nombres'] ?? '')) . ' ' . ((string) ($fila['per_ape_paterno'] ?? '')));

        // Expediente + etapa solo si la solicitud proviene de un tramite de colegiatura.
        $tcId = $traId > 0 ? $this->repositorio->obtenerTcIdPorTramite($traId) : null;
        $expediente = $tcId !== null ? \ColegiaturaMailer::numeroExpediente($tcId) : '';

        if ($tcId !== null) {
            try {
                $usuario = function_exists('currentUser') ? (currentUser() ?? []) : [];
                $responsable = trim((string) ($usuario['nombre'] ?? $usuario['per_nombres'] ?? 'Mesa de Partes'));
                $usuId = isset($usuario['id']) ? (int) $usuario['id'] : null;
                $this->repositorio->registrarEtapa(
                    $tcId,
                    'Mesa de Partes',
                    $this->estadoDeEtapa($nuevoEstado),
                    $responsable !== '' ? $responsable : 'Mesa de Partes',
                    $observacion !== '' ? $observacion : ('Estado cambiado a ' . $nuevoEstado),
                    $usuId
                );
            } catch (\Throwable $e) {
                error_log('[MesaPartes] No se pudo registrar la etapa: ' . $e->getMessage());
            }
        }

        // Correo: solo para los estados notificables y si hay destinatario.
        $evento = \ColegiaturaMailer::eventoPorEstado($nuevoEstado);
        if ($evento === null || $correo === '') {
            return null;
        }

        // Si no viene de Colegiatura, el correo habla de una «solicitud en Mesa de partes» con su N.° propio.
        $texto = $tcId !== null ? [] : [
            'objeto' => 'solicitud en Mesa de partes',
            'prefijo' => 'Mesa de Partes CPL',
            'etiquetaRef' => 'N.° de solicitud',
        ];
        if ($tcId === null) {
            $expediente = 'MP-' . str_pad((string) ($fila['mesa_parte_id'] ?? 0), 5, '0', STR_PAD_LEFT);
        }

        return $texto + [
            'evento' => $evento,
            'para' => $correo,
            'nombre' => $nombre,
            'expediente' => $expediente,
            'comentario' => $observacion,
            // Los adjuntos solo se envian al aceptar (para no reenviar todo en cada cambio).
            'adjuntos' => $evento === 'aceptado'
                ? $this->resolverAdjuntosFisicos((string) ($fila['rutas_pdf'] ?? ''))
                : [],
        ];
    }

    /** La etapa de seguimiento solo admite Completado, Observado o En trámite: se traduce el estado de Mesa de partes. */
    private function estadoDeEtapa(string $estado): string
    {
        return match ($estado) {
            'Observado' => 'Observado',
            'Registrado', 'En revisión' => 'En trámite',
            default => 'Completado',
        };
    }

    /**
     * Envia el correo de seguimiento. Pensado para llamarse DESPUES de haberle
     * respondido al navegador (envio "en segundo plano"). Nunca lanza.
     *
     * @param array<string,mixed> $notificacion Payload de registrarYPrepararNotificacion
     */
    public function enviarNotificacion(array $notificacion): void
    {
        if (empty($notificacion)) {
            return;
        }
        try {
            require_once PROJECT_ROOT . '/core/lib/ColegiaturaMailer.php';
            \ColegiaturaMailer::notificar($notificacion);
        } catch (\Throwable $e) {
            error_log('[MesaPartes] No se pudo enviar el correo: ' . $e->getMessage());
        }
    }

    /**
     * Convierte rutas_pdf en rutas FISICAS existentes, restringidas a las
     * carpetas de subidas permitidas (uploads/tramites y mesa_partes_pdf).
     *
     * @return array<int,string>
     */
    private function resolverAdjuntosFisicos(string $rutas): array
    {
        $rutas = trim($rutas);
        if ($rutas === '') {
            return [];
        }

        $json = json_decode($rutas, true);
        $partes = json_last_error() === JSON_ERROR_NONE && is_array($json)
            ? $json
            : explode(',', $rutas);

        $permitidas = array_filter([
            realpath(PROJECT_ROOT . '/uploads/tramites'),
            realpath(PROJECT_ROOT . '/portal-public/mesa_partes_pdf'),
        ]);

        $fisicas = [];
        foreach ($partes as $ruta) {
            $ruta = trim((string) $ruta);
            if ($ruta === '' || preg_match('#^https?://#i', $ruta)) {
                continue;
            }
            $abs = realpath(PROJECT_ROOT . '/' . ltrim($ruta, '/'));
            if ($abs === false || !is_file($abs)) {
                continue;
            }
            foreach ($permitidas as $base) {
                if (strncmp($abs, $base, strlen($base)) === 0) {
                    $fisicas[] = $abs;
                    break;
                }
            }
        }

        return $fisicas;
    }

    public function eliminar(int $id, string $projectRoot): void
    {
        $fila = $this->repositorio->buscarPorId($id);

        if ($fila === null) {
            throw new RegistroNoEncontradoException('La solicitud no fue encontrada.');
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new ValidationException('La solicitud ya no existe; puede que haya sido eliminada por otra persona.');
        }

        $rutas = trim((string) ($fila['rutas_pdf'] ?? ''));
        if ($rutas === '') {
            return;
        }

        $json = json_decode($rutas, true);
        $archivos = json_last_error() === JSON_ERROR_NONE && is_array($json)
            ? $json
            : array_map('trim', explode(',', $rutas));

        foreach ($archivos as $archivo) {
            $rutaSegura = $this->resolverRutaPdfSegura((string) $archivo, $projectRoot);
            if ($rutaSegura !== null && is_file($rutaSegura)) {
                @unlink($rutaSegura);
            }
        }
    }

    /**
     * Datos para la descarga en ZIP de todos los archivos de una solicitud.
     *
     * @return array{id:int, nombre:string, archivos:array<int,string>}
     */
    public function archivosParaDescarga(int $id): array
    {
        $fila = $this->repositorio->buscarCompleto($id);
        if ($fila === null) {
            throw new RegistroNoEncontradoException('La solicitud no fue encontrada.');
        }

        return [
            'id' => (int) $fila['mesa_parte_id'],
            'nombre' => $this->obtenerSolicitante($fila),
            'archivos' => $this->resolverAdjuntosFisicos((string) ($fila['rutas_pdf'] ?? '')),
        ];
    }

    private function sumarDiasHabiles(string $fecha, int $dias = 10): string
    {
        $date = new DateTime($fecha);
        $sumados = 0;

        while ($sumados < $dias) {
            $date->modify('+1 day');
            if ((int) $date->format('N') <= 5) {
                $sumados++;
            }
        }

        return $date->format('Y-m-d');
    }

    private function obtenerSolicitante(array $row): string
    {
        if (!empty($row['per_razon_social'])) {
            return trim((string) $row['per_razon_social']);
        }

        return trim(
            (string) ($row['per_ape_paterno'] ?? '') . ' ' .
            (string) ($row['per_ape_materno'] ?? '') . ' ' .
            (string) ($row['per_nombres'] ?? '')
        );
    }

    private function formatearTipoPersona(?string $tipo): string
    {
        $tipo = trim((string) $tipo);
        if ($tipo === '') {
            return '';
        }

        $tipoLower = mb_strtolower($tipo, 'UTF-8');

        return match ($tipoLower) {
            'natural' => 'Natural',
            'juridica', 'jurídica' => 'Juridica',
            default => mb_convert_case($tipoLower, MB_CASE_TITLE, 'UTF-8'),
        };
    }

    /**
     * Convierte la ruta guardada en rutas_pdf a la ruta física real en
     * disco, verificando que quede DENTRO de la carpeta de subidas
     * esperada -- evita que un valor con "../" borre o lea archivos
     * fuera de esa carpeta.
     */
    private function resolverRutaPdfSegura(string $ruta, string $projectRoot): ?string
    {
        $ruta = trim($ruta);
        if ($ruta === '' || preg_match('/^https?:\/\//i', $ruta)) {
            return null;
        }

        $carpetaPermitida = realpath($projectRoot . '/portal-public/mesa_partes_pdf');
        if ($carpetaPermitida === false) {
            return null;
        }

        $rutaCompleta = realpath($projectRoot . '/' . ltrim($ruta, '/'));
        if ($rutaCompleta === false) {
            return null;
        }

        if (strncmp($rutaCompleta, $carpetaPermitida, strlen($carpetaPermitida)) !== 0) {
            return null;
        }

        return $rutaCompleta;
    }

    /** @return array<int,array{ruta:string,url:string,nombre:string}> */
    private function normalizarRutasPdf(?string $rutas, string $basePath): array
    {
        $rutas = trim((string) $rutas);
        if ($rutas === '') {
            return [];
        }

        $json = json_decode($rutas, true);
        $partes = json_last_error() === JSON_ERROR_NONE && is_array($json)
            ? $json
            : explode(',', $rutas);

        $pdfs = [];
        foreach ($partes as $ruta) {
            $ruta = trim((string) $ruta);
            if ($ruta === '') {
                continue;
            }

            $esUrlCompleta = preg_match('/^https?:\/\//i', $ruta);
            // Cada tramo de la ruta se codifica (los nombres llevan espacios, "°", etc.).
            $url = $esUrlCompleta
                ? $ruta
                : rtrim($basePath, '/') . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($ruta, '/'))));

            $pdfs[] = [
                'ruta' => $ruta,
                'url' => $url,
                'nombre' => basename($ruta),
            ];
        }

        return $pdfs;
    }
}
