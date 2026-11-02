<?php
/**
 * PROPOSITO: Mantenimiento de config_mora (Pagos > Administrar > Configuración de moras y multas).
 * Los ajustes que usa el sistema (MoraService::VALORES_POR_DEFECTO) están protegidos: se pueden editar y
 * desactivar (inactivo = el sistema usa el valor del Reglamento), pero no eliminar. Los demás ajustes se
 * pueden crear, editar, desactivar y eliminar libremente.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\ConfigMoraRepository;
use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Services\Pagos\MoraService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

final class ConfigMoraService
{
    /** Nombre legible y si el valor es un número entero de cuotas, de los ajustes que usa el sistema. */
    private const AJUSTES_DEL_SISTEMA = [
        'tolerancia_inhabilitacion' => ['nombre' => 'Inhabilitar desde (cuotas vencidas)', 'cuotas' => true],
        'limite_suspension' => ['nombre' => 'Suspender desde (cuotas vencidas)', 'cuotas' => true],
        'monto_multa' => ['nombre' => 'Monto de la multa por mora (S/)', 'cuotas' => false],
        'limite_perdida_condicion' => ['nombre' => 'Pierde la condición desde (cuotas vencidas)', 'cuotas' => true],
    ];

    public function __construct(
        private readonly ConfigMoraRepository $repositorio,
        private readonly BitacoraRepository $bitacora,
        private readonly bool $multaDesdeUit = false,
    ) {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map(function (array $f): array {
            $clave = (string) $f['cfg_clave'];
            $sistema = self::AJUSTES_DEL_SISTEMA[$clave] ?? null;

            return [
                'clave' => $clave,
                'nombre' => $sistema['nombre'] ?? $clave,
                'valor' => (float) $f['cfg_valor'],
                'descripcion' => (string) ($f['cfg_descripcion'] ?? ''),
                'activo' => (int) ($f['cfg_estado'] ?? 1) === 1,
                'del_sistema' => $sistema !== null,
                'por_defecto' => MoraService::VALORES_POR_DEFECTO[$clave] ?? null,
                // Con la UIT cargada la multa real es el 1.5 % de la UIT (este valor solo aplica sin UIT)
                'nota' => $clave === 'monto_multa' && $this->multaDesdeUit ? 'Con la UIT cargada se cobra el 1.5 % de la UIT (Parámetros económicos).' : '',
            ];
        }, $this->repositorio->listar());
    }

    /** @param array<string,mixed> $in */
    public function crear(array $in, ?int $usuId): void
    {
        $clave = strtolower(trim((string) ($in['clave'] ?? '')));
        if (!preg_match('/^[a-z][a-z0-9_]{2,39}$/', $clave)) {
            throw new ValidationException(['cfg_clave' => 'La clave debe tener de 3 a 40 caracteres: minúsculas, números y guion bajo, empezando con una letra (ej. dias_gracia).']);
        }
        if ($this->repositorio->buscar($clave) !== null) {
            throw new ValidationException(['cfg_clave' => 'Ya existe un ajuste con esa clave.']);
        }

        [$valor, $descripcion] = $this->validarValor($clave, $in);
        $this->repositorio->crear($clave, $valor, $descripcion);
        $this->bitacora->registrar($usuId, 'moras_multas', 'crear_ajuste', "Ajuste {$clave} = {$valor}");
    }

    /** @param array<string,mixed> $in */
    public function editar(string $clave, array $in, ?int $usuId): void
    {
        $actual = $this->ajuste($clave);
        [$valor, $descripcion] = $this->validarValor($clave, $in);

        $this->repositorio->actualizar($clave, $valor, $descripcion);
        $this->bitacora->registrar($usuId, 'moras_multas', 'editar_ajuste', "Ajuste {$clave}: {$actual['cfg_valor']} → {$valor}");
    }

    /** @return bool el nuevo estado (true = activo) */
    public function cambiarEstado(string $clave, ?int $usuId): bool
    {
        $actual = $this->ajuste($clave);
        $activar = (int) ($actual['cfg_estado'] ?? 1) !== 1;

        // Al reactivar, su valor vuelve a mandar: debe seguir siendo coherente con los demás umbrales
        if ($activar && isset(self::AJUSTES_DEL_SISTEMA[$clave])) {
            $this->validarUmbrales($clave, (float) $actual['cfg_valor']);
        }

        $this->repositorio->cambiarEstado($clave, $activar ? 1 : 0);
        $this->bitacora->registrar($usuId, 'moras_multas', $activar ? 'activar_ajuste' : 'desactivar_ajuste', "Ajuste {$clave} " . ($activar ? 'activado' : 'desactivado (se usa el valor por defecto)'));

        return $activar;
    }

    public function eliminar(string $clave, ?int $usuId): void
    {
        $this->ajuste($clave);
        if (isset(self::AJUSTES_DEL_SISTEMA[$clave])) {
            throw new ValidationException(['cfg_clave' => 'Este ajuste lo usa el sistema y no se puede eliminar. Si no quieres usar su valor, desactívalo: se aplicará el del Reglamento.']);
        }

        $this->repositorio->eliminar($clave);
        $this->bitacora->registrar($usuId, 'moras_multas', 'eliminar_ajuste', "Ajuste {$clave} eliminado");
    }

    /** @return array<string,mixed> */
    private function ajuste(string $clave): array
    {
        $actual = $this->repositorio->buscar(trim($clave));
        if ($actual === null) {
            throw new RegistroNoEncontradoException('El ajuste no existe.');
        }

        return $actual;
    }

    /**
     * @param array<string,mixed> $in
     * @return array{0:float,1:?string}
     */
    private function validarValor(string $clave, array $in): array
    {
        $texto = trim((string) ($in['valor'] ?? ''));
        if ($texto === '' || !is_numeric($texto) || (float) $texto < 0 || (float) $texto > 99999999) {
            throw new ValidationException(['cfg_valor' => 'Indica un valor numérico de 0 o más.']);
        }
        $valor = round((float) $texto, 2);

        if (isset(self::AJUSTES_DEL_SISTEMA[$clave])) {
            if (self::AJUSTES_DEL_SISTEMA[$clave]['cuotas'] && (floor($valor) !== $valor || $valor < 1)) {
                throw new ValidationException(['cfg_valor' => 'Indica un número entero de cuotas, mínimo 1.']);
            }
            $this->validarUmbrales($clave, $valor);
        }

        $descripcion = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['descripcion'] ?? '')));
        if (mb_strlen($descripcion, 'UTF-8') > 120) {
            throw new ValidationException(['cfg_descripcion' => 'La descripción admite como máximo 120 caracteres.']);
        }

        return [$valor, $descripcion !== '' ? $descripcion : null];
    }

    /** Inhabilitar < suspender < perder la condición, con los valores que quedarían vigentes tras el cambio. */
    private function validarUmbrales(string $clave, float $valor): void
    {
        $vigentes = MoraService::VALORES_POR_DEFECTO;
        foreach ($this->repositorio->listar() as $f) {
            if (array_key_exists($f['cfg_clave'], $vigentes) && (int) ($f['cfg_estado'] ?? 1) === 1) {
                $vigentes[$f['cfg_clave']] = (float) $f['cfg_valor'];
            }
        }
        $vigentes[$clave] = $valor;

        if ($vigentes['limite_suspension'] <= $vigentes['tolerancia_inhabilitacion']) {
            throw new ValidationException(['cfg_valor' => 'Las cuotas para suspender (' . $vigentes['limite_suspension'] . ') deben ser más que las cuotas para inhabilitar (' . $vigentes['tolerancia_inhabilitacion'] . ').']);
        }
        if ($vigentes['limite_perdida_condicion'] <= $vigentes['limite_suspension']) {
            throw new ValidationException(['cfg_valor' => 'Las cuotas para perder la condición (' . $vigentes['limite_perdida_condicion'] . ') deben ser más que las cuotas para suspender (' . $vigentes['limite_suspension'] . ').']);
        }
    }
}
