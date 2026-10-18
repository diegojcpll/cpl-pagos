<?php
/**
 * PROPOSITO: Igual que RespondeJson, pero en las pantallas de ceremonias oficiales (static::FAMILIA === 'ceremonia')
 * los mensajes que el servicio redactó para la asamblea («Asamblea creada correctamente», «La asamblea no existe»...)
 * salen hablando de «ceremonia». Las dos pantallas comparten los mismos servicios.
 */
declare(strict_types=1);

namespace PortalIntranet\Support;

use PortalIntranet\Validators\ValidationException;

trait RespondeJsonPorFamilia
{
    use RespondeJson {
        ejecutar as private ejecutarBase;
    }

    /** @param callable():array<string,mixed> $accion */
    protected function ejecutar(callable $accion): never
    {
        $this->ejecutarBase(function () use ($accion): array {
            try {
                $resultado = $accion();
            } catch (ValidationException $e) {
                throw new ValidationException($this->textoDeFamilia($e->getMessage()));
            }

            if (isset($resultado['msg'])) {
                $resultado['msg'] = $this->textoDeFamilia((string) $resultado['msg']);
            }

            return $resultado;
        });
    }

    private function textoDeFamilia(string $texto): string
    {
        if (static::FAMILIA !== 'ceremonia') {
            return $texto;
        }

        return preg_replace(
            ['/\basambleas\b/u', '/\bAsambleas\b/u', '/\basamblea\b/u', '/\bAsamblea\b/u'],
            ['ceremonias', 'Ceremonias', 'ceremonia', 'Ceremonia'],
            $texto
        ) ?? $texto;
    }
}
