<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\MultimediaRepository;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;

/** Migrado desde api/multimedia.php. */
final class MultimediaService
{
    public const LIMITE_BYTES = 1024 * 1024 * 1024; // 1 GB, igual que MAX_SIZE en el original

    public function __construct(
        private readonly MultimediaRepository $repositorio,
        private readonly string $uploadDir,
        private readonly string $uploadUrl
    ) {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(array $filtros): array
    {
        return $this->repositorio->listar($filtros);
    }

    /**
     * @param array{name:string,tmp_name:string,size:int} $file
     * @return array{id:int,ruta:string,nombre:string,tipo:string,tamanio:int}
     */
    public function subir(array $file, ?int $pubId): array
    {
        if ($file['size'] > self::LIMITE_BYTES) {
            $limiteMb = round(self::LIMITE_BYTES / (1024 * 1024));
            throw new RuntimeException("El archivo supera el límite de {$limiteMb} MB");
        }

        $tipo = MultimediaUploader::tipoPorExtension($file['name']);

        if (!MultimediaUploader::mimeValido($file['tmp_name'], $tipo)) {
            throw new RuntimeException('El contenido del archivo no coincide con su extensión.');
        }

        $nombreArchivo = MultimediaUploader::nombreArchivo($file['name']);
        $subcarpeta = MultimediaUploader::subcarpeta($tipo);

        $carpetaDestino = $this->uploadDir . $subcarpeta;

        if (!is_dir($carpetaDestino)) {
            @mkdir($carpetaDestino, 0755, true);
        }

        // Mensajes concretos: el aviso genérico no dejaba ver que la carpeta del servidor no existe o no
        // tiene permiso de escritura (lo más común cuando solo fallan las imágenes nuevas).
        if (!is_dir($carpetaDestino)) {
            throw new RuntimeException('La carpeta de subidas no existe y no se pudo crear: uploads/multimedia/' . $subcarpeta);
        }

        if (!is_writable($carpetaDestino)) {
            throw new RuntimeException('La carpeta de subidas no tiene permiso de escritura: uploads/multimedia/' . $subcarpeta);
        }

        if (!move_uploaded_file($file['tmp_name'], $carpetaDestino . $nombreArchivo)) {
            throw new RuntimeException('No se pudo guardar el archivo en uploads/multimedia/' . $subcarpeta);
        }

        $mime = (string) (MultimediaUploader::detectarMime($carpetaDestino . $nombreArchivo) ?? '');
        $ruta = $this->uploadUrl . $subcarpeta . $nombreArchivo;

        $medId = $this->repositorio->crear($file['name'], $tipo, $mime, $file['size'], $ruta);

        if ($pubId) {
            $this->repositorio->vincular($pubId, $medId);
        }

        return ['id' => $medId, 'ruta' => $ruta, 'nombre' => $file['name'], 'tipo' => $tipo, 'tamanio' => $file['size']];
    }

    public function vincular(int $medId, int $pubId): void
    {
        if (!$medId || !$pubId) {
            throw new ValidationException(['med_id' => 'IDs requeridos']);
        }

        $this->repositorio->vincular($pubId, $medId);
    }

    public function desvincular(int $medId, int $pubId): void
    {
        if (!$medId || !$pubId) {
            throw new ValidationException(['med_id' => 'IDs requeridos']);
        }

        $this->repositorio->desvincular($pubId, $medId);
    }

    /**
     * Marca qué imagen adjunta es la portada de la publicación (la que se muestra en el
     * portal público). $medId = 0 quita la portada. Si la migración aún no se corrió
     * (no existe pm_portada) no hace nada, para no romper el guardado de la publicación.
     */
    public function marcarPortada(int $pubId, int $medId): void
    {
        if (!$pubId) {
            throw new ValidationException(['pub_id' => 'ID de publicación requerido']);
        }

        if (!$this->repositorio->portadaDisponible()) {
            return;
        }

        $this->repositorio->marcarPortada($pubId, $medId);
    }

    public function eliminar(int $medId): void
    {
        if ($this->repositorio->estaVinculado($medId)) {
            throw new RuntimeException('No se puede eliminar: este archivo está vinculado a una o más publicaciones. Elimina primero las publicaciones asociadas.');
        }

        $ruta = $this->repositorio->obtenerRuta($medId);
        if ($ruta) {
            $rutaFisica = str_replace($this->uploadUrl, $this->uploadDir, $ruta);
            if (file_exists($rutaFisica)) {
                @unlink($rutaFisica);
            }
        }

        $this->repositorio->eliminar($medId);
    }

    /** @param array<int,int> $ids @return string mensaje describiendo el resultado */
    public function eliminarVarios(array $ids): string
    {
        $idsVinculados = $this->repositorio->filtrarVinculados($ids);
        $idsBorrables = array_values(array_diff($ids, $idsVinculados));

        if ($idsBorrables === []) {
            throw new RuntimeException('Todos los archivos seleccionados están vinculados a publicaciones. No se eliminó ninguno.');
        }

        foreach ($this->repositorio->obtenerRutas($idsBorrables) as $ruta) {
            $rutaFisica = str_replace($this->uploadUrl, $this->uploadDir, $ruta);
            if ($rutaFisica && file_exists($rutaFisica)) {
                @unlink($rutaFisica);
            }
        }

        $eliminados = $this->repositorio->eliminarVarios($idsBorrables);

        $mensaje = "$eliminados archivo(s) eliminado(s)";
        if ($idsVinculados !== []) {
            $mensaje .= '. ' . count($idsVinculados) . ' omitido(s) por estar vinculados a publicaciones.';
        }

        return $mensaje;
    }
}
