<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\DocumentoInstitucionalRepository;
use PortalIntranet\Validators\PortalWeb\Contenido\DocumentoInstitucionalValidator;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Orquesta documento_institucional (con subida de PDF). Migrado desde api/documentos.php. */
final class DocumentoInstitucionalService
{
    public function __construct(
        private readonly DocumentoInstitucionalRepository $repositorio,
        private readonly string $uploadDir,
        private readonly string $uploadUrl,
    ) {
    }

    /**
     * @param array<string,string> $filtros
     * @return array{data:array<int,array<string,mixed>>,pagination:array<string,mixed>}
     */
    public function listar(array $filtros, int $pagina, int $limite): array
    {
        $resultado = $this->repositorio->listar($filtros, $pagina, $limite);

        return [
            'data' => $resultado['data'],
            'pagination' => [
                'page' => $pagina,
                'limit' => $limite,
                'total' => $resultado['total'],
                'pages' => (int) ceil($resultado['total'] / $limite),
            ],
        ];
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id): ?array
    {
        return $this->repositorio->buscarPorId($id);
    }

    /**
     * @param array<string,mixed> $input
     * @param array{tmp_name:string,name:string,error:int,size:int} $archivo
     */
    public function crear(array $input, array $archivo): int
    {
        $nombre = trim((string) ($input['di_nombre'] ?? ''));
        $descripcion = trim((string) ($input['di_descripcion'] ?? ''));
        $categoria = trim((string) ($input['di_categoria'] ?? 'Otros'));
        $orden = (int) ($input['di_orden'] ?? 1);
        $estado = !empty($input['di_publicar']) && $input['di_publicar'] !== '0' ? 'publicado' : 'borrador';
        $descarga = !empty($input['di_permitir_descarga']) && $input['di_permitir_descarga'] !== '0' ? 1 : 0;

        if ($nombre === '') {
            throw new ValidationException('Nombre requerido');
        }

        if (!DocumentoInstitucionalValidator::validarCategoria($categoria)) {
            throw new ValidationException('Categoría no válida.');
        }

        [$rutaPdf, $tamanio, $paginas] = $this->guardarPdf($archivo);

        return $this->repositorio->crear($nombre, $descripcion, $categoria, $orden, $rutaPdf, $tamanio, $paginas, $estado, $descarga);
    }

    /** @param array<string,mixed> $input */
    public function actualizar(array $input): void
    {
        $id = (int) ($input['di_id'] ?? 0);
        $nombre = trim((string) ($input['di_nombre'] ?? ''));
        $descripcion = trim((string) ($input['di_descripcion'] ?? ''));
        $categoria = trim((string) ($input['di_categoria'] ?? 'Otros'));
        $estado = !empty($input['di_publicar']) ? 'publicado' : 'borrador';
        $descarga = !empty($input['di_permitir_descarga']) ? 1 : 0;

        if ($id <= 0 || $nombre === '') {
            throw new ValidationException('Datos incompletos');
        }

        if (!DocumentoInstitucionalValidator::validarCategoria($categoria)) {
            throw new ValidationException('Categoría no válida.');
        }

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El documento no fue encontrado.');
        }

        $this->repositorio->actualizar($id, $nombre, $descripcion, $categoria, $estado, $descarga);
    }

    /** @return string nuevo estado */
    public function cambiarEstado(int $id): string
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El documento no fue encontrado.');
        }

        $nuevo = ((string) $actual['di_estado']) === 'publicado' ? 'borrador' : 'publicado';
        $this->repositorio->cambiarEstado($id, $nuevo);

        return $nuevo;
    }

    public function registrarDescarga(int $id): void
    {
        $this->repositorio->sumarDescarga($id);
    }

    public function eliminar(int $id): void
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El documento no fue encontrado.');
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new ValidationException('El documento ya no existe; puede que haya sido eliminado por otra persona.');
        }

        $ruta = (string) ($actual['di_ruta_pdf'] ?? '');
        if ($ruta !== '') {
            $rutaFisica = str_replace($this->uploadUrl, $this->uploadDir, $ruta);
            if (file_exists($rutaFisica)) {
                @unlink($rutaFisica);
            }
        }
    }

    /**
     * @param array{tmp_name:string,name:string,error:int,size:int} $archivo
     * @return array{0:string,1:int,2:int} [rutaPdf, tamanio, paginas]
     */
    private function guardarPdf(array $archivo): array
    {
        if ($archivo['error'] === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException('Debe adjuntar un archivo PDF');
        }

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            $errores = [
                UPLOAD_ERR_INI_SIZE => 'El archivo supera upload_max_filesize en php.ini',
                UPLOAD_ERR_FORM_SIZE => 'El archivo supera el tamaño permitido por el formulario',
                UPLOAD_ERR_PARTIAL => 'El archivo se subió de forma incompleta',
                UPLOAD_ERR_NO_TMP_DIR => 'No existe la carpeta temporal del servidor',
                UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en disco',
                UPLOAD_ERR_EXTENSION => 'Subida bloqueada por una extensión de PHP',
            ];

            throw new ValidationException($errores[$archivo['error']] ?? 'Error desconocido al subir el PDF (código ' . $archivo['error'] . ')');
        }

        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $mime = \PortalIntranet\Services\PortalWeb\Contenido\MultimediaUploader::detectarMime($archivo['tmp_name']);

        if ($extension !== 'pdf' || $mime !== 'application/pdf') {
            throw new ValidationException('Solo se aceptan archivos PDF válidos');
        }

        $maxBytes = 50 * 1024 * 1024;
        if ($archivo['size'] > $maxBytes) {
            throw new ValidationException('El archivo supera el límite de 50 MB');
        }

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }

        $nombreBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($archivo['name'], PATHINFO_FILENAME));
        $nombreArchivo = date('Ymd_His') . '_' . $nombreBase . '.pdf';
        $rutaFisica = $this->uploadDir . $nombreArchivo;

        if (!move_uploaded_file($archivo['tmp_name'], $rutaFisica)) {
            throw new ValidationException('No se pudo guardar el PDF en el servidor. Verifica permisos de la carpeta uploads/documentos/');
        }

        $paginas = 0;
        if (function_exists('exec')) {
            $salida = [];
            @exec('pdfinfo ' . escapeshellarg($rutaFisica) . ' 2>/dev/null', $salida);
            foreach ($salida as $linea) {
                if (preg_match('/^Pages:\s+(\d+)/i', $linea, $coincidencia)) {
                    $paginas = (int) $coincidencia[1];
                    break;
                }
            }
        }

        return [$this->uploadUrl . $nombreArchivo, $archivo['size'], $paginas];
    }
}
