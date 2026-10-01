<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use DateTime;
use PortalIntranet\Repositories\PortalWeb\Contenido\BolsaLaboralRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Lógica de OPORTUNIDAD_LABORAL para la API JSON. Migrado desde api/bolsa_laboral_api.php. */
final class BolsaLaboralService
{
    public function __construct(private readonly BolsaLaboralRepository $repositorio)
    {
    }

    /** @return array{data:array<int,array<string,mixed>>,pagination:array<string,int>} */
    public function listar(string $busqueda, string $filtroTipo, string $filtroEstadoCrudo, int $paginaActual, int $porPagina): array
    {
        if (!hasPermission('bolsa_laboral', 'view')) {
            throw new ValidationException('No tienes permiso para realizar esta acción.');
        }

        $filtroEstado = $filtroEstadoCrudo === '' ? null : $this->normalizarEstadoOL($filtroEstadoCrudo);

        $total = $this->repositorio->contarCrudo($busqueda, $filtroTipo, $filtroEstado);
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        $paginaActual = min(max(1, $paginaActual), $totalPaginas);
        $offset = ($paginaActual - 1) * $porPagina;

        $filas = $this->repositorio->listarCrudo($busqueda, $filtroTipo, $filtroEstado, $porPagina, $offset);

        $oportunidades = [];
        foreach ($filas as $fila) {
            $fila['ol_id'] = (int) $fila['ol_id'];
            $fila['ol_destacado'] = (int) $fila['ol_destacado'];
            $fila['ol_estado'] = (int) $fila['ol_estado'];
            $oportunidades[] = $fila;
        }

        return [
            'data' => $oportunidades,
            'pagination' => [
                'total' => $total,
                'pagina_actual' => $paginaActual,
                'por_pagina' => $porPagina,
                'total_paginas' => $totalPaginas,
            ],
        ];
    }

    /** @return array<string,mixed> */
    public function obtener(int $id): array
    {
        if (!hasPermission('bolsa_laboral', 'view')) {
            throw new ValidationException('No tienes permiso para realizar esta acción.');
        }

        if ($id <= 0) {
            throw new ValidationException('ID de oportunidad laboral no válido.');
        }

        $oportunidad = $this->repositorio->buscarPorId($id);

        if ($oportunidad === null) {
            throw new RegistroNoEncontradoException('No se encontró la oportunidad laboral.');
        }

        $oportunidad['ol_id'] = (int) $oportunidad['ol_id'];
        $oportunidad['ol_destacado'] = (int) $oportunidad['ol_destacado'];
        $oportunidad['ol_estado'] = (int) $oportunidad['ol_estado'];

        return $oportunidad;
    }

    /**
     * @param array<string,mixed> $post
     * @return array{id:int,mensaje:string}
     */
    public function guardar(array $post, ?array $archivoImagen, ?array $archivoPdf, string $projectRoot): array
    {
        $accionFormulario = (string) ($post['accion'] ?? '');
        $oportunidadId = (int) ($post['ol_id'] ?? $post['oferta_id'] ?? 0);

        $esCrear = $accionFormulario === 'crear_oferta' || $accionFormulario === 'crear' || $oportunidadId <= 0;
        $esEditar = !$esCrear && ($accionFormulario === 'editar_oferta' || $accionFormulario === 'editar' || $oportunidadId > 0);

        if ($esCrear && !hasPermission('bolsa_laboral', 'create')) {
            throw new ValidationException('No tienes permiso para realizar esta acción.');
        }

        if ($esEditar && !hasPermission('bolsa_laboral', 'edit')) {
            throw new ValidationException('No tienes permiso para realizar esta acción.');
        }

        $nombre = trim((string) ($post['ol_nombre'] ?? $post['titulo'] ?? ''));
        $descripcion = trim((string) ($post['ol_descripcion'] ?? $post['descripcion'] ?? ''));
        $ubicacion = trim((string) ($post['ol_ubicacion'] ?? $post['ubicacion'] ?? ''));
        $tipo = trim((string) ($post['ol_tipo'] ?? $post['tipo'] ?? $post['modalidad'] ?? ''));
        $enlace = trim((string) ($post['ol_enlace'] ?? $post['url_oficial'] ?? ''));
        $destacado = (int) ($post['ol_destacado'] ?? $post['destacado'] ?? 0);
        $estado = $this->normalizarEstadoOL((string) ($post['ol_estado'] ?? $post['estado'] ?? '1'));

        $imagenActual = trim((string) ($post['ol_imagen_actual'] ?? $post['logo_actual'] ?? ''));
        $archivoActual = trim((string) ($post['ol_archivo_actual'] ?? $post['archivo_pdf_actual'] ?? ''));
        $fechaFinalizacion = $this->normalizarFechaNullable((string) ($post['ol_fecha_finalizacion'] ?? $post['fecha_finalizacion'] ?? ''));

        // La imagen/PDF "actuales" se toman de la BD, no de lo que mande el
        // formulario: del formulario solo se acepta vaciarlos (quitar el archivo).
        if ($esEditar) {
            $registroActual = $this->repositorio->buscarPorId($oportunidadId);

            if ($registroActual === null) {
                throw new ValidationException('La oportunidad laboral a editar no es válida.');
            }

            $imagenActual = $imagenActual === '' ? '' : (string) ($registroActual['ol_imagen'] ?? '');
            $archivoActual = $archivoActual === '' ? '' : (string) ($registroActual['ol_archivo'] ?? '');
        } else {
            $imagenActual = '';
            $archivoActual = '';
        }

        if ($nombre === '') {
            throw new ValidationException('El nombre o título de la oportunidad es obligatorio.');
        }

        if ($descripcion === '') {
            throw new ValidationException('La descripción es obligatoria.');
        }

        if ($tipo === '') {
            throw new ValidationException('El tipo de oportunidad es obligatorio.');
        }

        if (!in_array($tipo, ['Tiempo Completo', 'Medio Tiempo', 'Prácticas', 'Freelance', 'Temporal'], true)) {
            throw new ValidationException('El tipo de oportunidad no es válido.');
        }

        foreach (['El nombre' => $nombre, 'La ubicación' => $ubicacion, 'El enlace' => $enlace] as $etiqueta => $valor) {
            if (mb_strlen($valor, 'UTF-8') > 255) {
                throw new ValidationException($etiqueta . ' no puede superar los 255 caracteres.');
            }
        }

        foreach (['El nombre' => $nombre, 'La ubicación' => $ubicacion] as $etiqueta => $valor) {
            if (preg_match('/[<>]/', $valor)) {
                throw new ValidationException($etiqueta . ' no admite los caracteres < ni >.');
            }
        }

        if ($fechaFinalizacion !== null && $fechaFinalizacion < date('Y-m-d') && $estado === 1) {
            $estado = 0;
        }

        if ($enlace !== '' && $enlace !== '#' && !preg_match('/^https?:\/\//i', $enlace)) {
            $enlace = 'https://' . $enlace;
        }

        if ($enlace !== '' && $enlace !== '#' && !filter_var($enlace, FILTER_VALIDATE_URL)) {
            throw new ValidationException('El enlace no es válido.');
        }

        if ($enlace === '') {
            $enlace = '#';
        }

        $nuevaImagen = $this->subirImagenOL($archivoImagen, $projectRoot);
        $nuevoArchivo = $this->subirArchivoOL($archivoPdf, $projectRoot);

        $imagenFinal = $nuevaImagen ?: $imagenActual;
        $archivoFinal = $nuevoArchivo ?: $archivoActual;

        $imagenAnteriorAEliminar = null;
        $archivoAnteriorAEliminar = null;

        $datos = [
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'ubicacion' => $ubicacion,
            'tipo' => $tipo,
            'imagen' => $imagenFinal,
            'archivo' => $archivoFinal,
            'enlace' => $enlace,
            'destacado' => $destacado,
            'estado' => $estado,
            'fecha_finalizacion' => $fechaFinalizacion,
        ];

        try {
            $oportunidadId = $this->repositorio->transaccion(function () use ($esCrear, $oportunidadId, $datos, $nuevaImagen, $imagenActual, $nuevoArchivo, $archivoActual, &$imagenAnteriorAEliminar, &$archivoAnteriorAEliminar) {
                if ($esCrear) {
                    return $this->repositorio->crear($datos);
                }

                if ($oportunidadId <= 0) {
                    throw new ValidationException('La oportunidad laboral a editar no es válida.');
                }

                if ($nuevaImagen && $imagenActual !== '') {
                    $imagenAnteriorAEliminar = $imagenActual;
                }

                if ($nuevoArchivo && $archivoActual !== '') {
                    $archivoAnteriorAEliminar = $archivoActual;
                }

                $this->repositorio->actualizar($oportunidadId, $datos);

                return $oportunidadId;
            });
        } catch (\Throwable $error) {
            $this->eliminarArchivoSiExiste($nuevaImagen, $projectRoot);
            $this->eliminarArchivoSiExiste($nuevoArchivo, $projectRoot);

            throw $error;
        }

        $this->eliminarArchivoSiExiste($imagenAnteriorAEliminar, $projectRoot);
        $this->eliminarArchivoSiExiste($archivoAnteriorAEliminar, $projectRoot);

        return [
            'id' => $oportunidadId,
            'mensaje' => $esCrear ? 'Oportunidad laboral registrada correctamente.' : 'Oportunidad laboral actualizada correctamente.',
        ];
    }

    public function eliminar(int $id, string $projectRoot): void
    {
        if (!hasPermission('bolsa_laboral', 'delete')) {
            throw new ValidationException('No tienes permiso para realizar esta acción.');
        }

        if ($id <= 0) {
            throw new ValidationException('La oportunidad laboral a eliminar no es válida.');
        }

        $oportunidad = $this->repositorio->buscarPorId($id);

        if ($oportunidad === null) {
            throw new ValidationException('No se encontró la oportunidad laboral a eliminar.');
        }

        $this->repositorio->transaccion(function () use ($id) {
            $this->repositorio->eliminar($id);

            return null;
        });

        $this->eliminarArchivoSiExiste($oportunidad['ol_imagen'] ?? null, $projectRoot);
        $this->eliminarArchivoSiExiste($oportunidad['ol_archivo'] ?? null, $projectRoot);
    }

    private function normalizarEstadoOL(string $estado): int
    {
        $estado = trim($estado);

        if ($estado === '' || $estado === '1') {
            return 1;
        }

        if ($estado === '0') {
            return 0;
        }

        $estadoLower = mb_strtolower($estado, 'UTF-8');

        if ($estadoLower === 'activa' || $estadoLower === 'activo') {
            return 1;
        }

        if (in_array($estadoLower, ['inactiva', 'inactivo', 'cerrada', 'cerrado'], true)) {
            return 0;
        }

        throw new ValidationException('El estado seleccionado no es válido.');
    }

    private function normalizarFechaNullable(string $fecha): ?string
    {
        $fecha = trim($fecha);

        if ($fecha === '') {
            return null;
        }

        $formatosPermitidos = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d'];

        foreach ($formatosPermitidos as $formato) {
            $dt = DateTime::createFromFormat($formato, $fecha);
            $errores = DateTime::getLastErrors();

            if ($dt && ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0))) {
                return $dt->format('Y-m-d H:i:s');
            }
        }

        throw new ValidationException('La fecha de finalización no es válida. Usa el formato YYYY-MM-DD HH:MM.');
    }

    /** @param array{name:string,tmp_name:string,error:int,size:int}|null $archivo */
    private function subirImagenOL(?array $archivo, string $projectRoot): ?string
    {
        return $this->subirArchivo($archivo, $projectRoot, 'assets/uploads/oportunidad_laboral/imagenes', ['jpg', 'jpeg', 'png', 'webp'], 2 * 1024 * 1024, 'oportunidad_img');
    }

    /** @param array{name:string,tmp_name:string,error:int,size:int}|null $archivo */
    private function subirArchivoOL(?array $archivo, string $projectRoot): ?string
    {
        return $this->subirArchivo($archivo, $projectRoot, 'assets/uploads/oportunidad_laboral/archivos', ['pdf'], 50 * 1024 * 1024, 'oportunidad_pdf');
    }

    /**
     * @param array{name:string,tmp_name:string,error:int,size:int}|null $archivo
     * @param array<int,string> $extPermitidas
     */
    private function subirArchivo(?array $archivo, string $projectRoot, string $subcarpeta, array $extPermitidas, int $maxBytes, string $prefijo): ?string
    {
        if ($archivo === null || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new ValidationException('No se pudo subir el archivo. Código: ' . $archivo['error']);
        }

        if ($archivo['size'] > $maxBytes) {
            throw new ValidationException('El archivo supera el tamaño máximo permitido.');
        }

        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, $extPermitidas, true)) {
            throw new ValidationException('Formato de archivo no permitido.');
        }

        if ($extension !== 'pdf') {
            // Debe ser realmente una imagen, no solo tener extensión de imagen.
            $info = @getimagesize($archivo['tmp_name']);

            if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                throw new ValidationException('El archivo no es una imagen válida (PNG, JPG o WEBP).');
            }
        }

        if ($extension === 'pdf') {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $archivo['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
                throw new ValidationException('El archivo debe ser un PDF válido.');
            }
        }

        $directorio = $projectRoot . '/' . trim($subcarpeta, '/');

        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }

        $nombre = $prefijo . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $rutaCompleta = $directorio . '/' . $nombre;

        if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
            throw new ValidationException('No se pudo guardar el archivo en el servidor.');
        }

        return trim($subcarpeta, '/') . '/' . $nombre;
    }

    private function eliminarArchivoSiExiste(?string $rutaRelativa, string $projectRoot): void
    {
        $rutaSegura = $this->resolverRutaSegura($rutaRelativa, $projectRoot);

        if ($rutaSegura !== null && is_file($rutaSegura)) {
            @unlink($rutaSegura);
        }
    }

    private function resolverRutaSegura(?string $ruta, string $projectRoot): ?string
    {
        $ruta = trim((string) $ruta);

        if ($ruta === '' || preg_match('/^https?:\/\//i', $ruta)) {
            return null;
        }

        $carpetaPermitida = realpath($projectRoot . '/assets/uploads/oportunidad_laboral');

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
}
