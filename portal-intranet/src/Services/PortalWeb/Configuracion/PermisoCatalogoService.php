<?php
/**
 * PROPOSITO: Catálogo de módulos y acciones que se pueden asignar a un cargo.
 * Se arma a partir del menú del panel (views/layout/admin_menu.php: módulos,
 * grupos con nombre e íconos) más el mapa de ACCIONES de cada pantalla.
 * También sirve de lista blanca: solo (módulo, acción) que existan aquí se
 * pueden guardar.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

final class PermisoCatalogoService
{
    private const VER = 'view';
    private const CREAR = 'create';
    private const EDITAR = 'edit';
    private const ELIMINAR = 'delete';
    private const ESTADO = 'change_status';

    /** Etiquetas de las acciones cuando la pantalla no define una propia. */
    private const ETIQUETAS = [
        'view' => 'Ver',
        'create' => 'Crear',
        'edit' => 'Editar',
        'delete' => 'Eliminar',
        'change_status' => 'Cambiar estado',
        'export' => 'Exportar',
        'disable' => 'Desactivar',
    ];

    /** Conjuntos de acciones reutilizados por varias pantallas. */
    private const CONJUNTOS = [
        'ver' => [self::VER],
        'ver_crear' => [self::VER, self::CREAR],
        'ver_editar' => [self::VER, self::EDITAR],
        'ver_editar_eliminar' => [self::VER, self::EDITAR, self::ELIMINAR],
        'crud' => [self::VER, self::CREAR, self::EDITAR, self::ELIMINAR],
        'crud_estado' => [self::VER, self::CREAR, self::EDITAR, self::ESTADO, self::ELIMINAR],
    ];

    /** Módulos que usan un conjunto estándar. */
    private const CONJUNTO_POR_MODULO = [
        // Solo lectura (cascarones o pantallas sin acciones de escritura)
        'dashboard' => 'ver', 'colegiatura_dashboard' => 'ver', 'eventos_dashboard' => 'ver', 'pagos_dashboard' => 'ver',
        'datos_generales_colegio' => 'ver', 'estado_civil' => 'ver', 'ver_requisitos' => 'ver', 'expediente' => 'ver',
        'reportes_colegiado' => 'ver', 'reportes_colegiatura' => 'ver', 'reportes_pagos_colegiado' => 'ver',
        'reportes_pagos_eventos' => 'ver',
        // Ver / Crear / Editar / Eliminar
        'agenda' => 'crud', 'tipos_contenido' => 'crud', 'etiquetas' => 'crud', 'comisiones' => 'crud',
        'accesos_rapidos' => 'crud', 'aseguradora' => 'crud', 'redes_sociales' => 'crud', 'grados_academicos' => 'crud',
        'vinculo_familiar' => 'crud', 'situaciones_laborales' => 'crud', 'ubigeo' => 'crud',
        'cdl_redes_sociales' => 'crud', 'formaciones_profesionales' => 'crud', 'centros_estudio' => 'crud',
        'familiar' => 'crud', 'centro_laboral' => 'crud', 'informacion_laboral' => 'crud', 'requisitos' => 'crud',
        'categorias' => 'crud', 'estados_habilitacion' => 'crud', 'nacionalidades' => 'crud', 'tipo_evento' => 'crud',
        'inscripcion' => 'crud', 'regiones' => 'crud', 'cliente' => 'crud',
        // Ver / Editar / Eliminar
        'menu_portal' => 'ver_editar_eliminar', 'pagina_inicio' => 'ver_editar_eliminar',
        // Ver / Editar
        'identidad_visual' => 'ver_editar', 'gestion_permisos' => 'ver_editar', 'datos_generales' => 'ver_editar',
        'miembros_vitalicios' => 'ver_editar', 'config_constancias' => 'ver_editar', 'establecer_requisitos' => 'ver_editar',
        // Ver / Crear
        'incorporar_colegiados' => 'ver_crear', 'generar_constancias' => 'ver_crear',
        // Catálogos de Pagos: además de CRUD, activar/desactivar
        'persona' => 'crud_estado', 'tipo_documento_identidad' => 'crud_estado', 'concepto_cobro' => 'crud_estado',
        'forma_pago' => 'crud_estado', 'tipo_comprobante_pago' => 'crud_estado', 'trabajador' => 'crud_estado',
    ];

    /** Módulos con acciones propias: clave de acción => etiqueta. */
    private const ACCIONES_PROPIAS = [
        'bolsa_laboral' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'delete' => 'Eliminar', 'export' => 'Exportar'],
        'tramites' => ['view' => 'Ver', 'review' => 'Revisar', 'approve' => 'Aprobar', 'reject' => 'Rechazar', 'observe' => 'Observar', 'delete' => 'Eliminar'],
        'mesa_partes' => ['view' => 'Ver', 'delete' => 'Eliminar', 'review' => 'Poner en revisión', 'accept' => 'Aceptar', 'observe' => 'Observar', 'reject' => 'Rechazar', 'derive' => 'Derivar'],
        'gestion_tickets' => ['view' => 'Ver', 'delete' => 'Eliminar', 'accept' => 'Aceptar', 'observe' => 'Observar', 'reject' => 'Rechazar', 'derive' => 'Derivar'],
        'tipo_tramites' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'disable' => 'Desactivar', 'delete' => 'Eliminar'],
        'publicaciones' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'delete' => 'Eliminar', 'duplicate' => 'Duplicar', 'change_status' => 'Cambiar estado'],
        'multimedia' => ['view' => 'Ver', 'delete' => 'Eliminar'],
        'documentos' => ['view' => 'Ver', 'create' => 'Subir', 'edit' => 'Editar', 'delete' => 'Eliminar', 'download' => 'Descargar'],
        'ambientes' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'disable' => 'Desactivar', 'delete' => 'Eliminar'],
        'paginas_institucionales' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'disable' => 'Deshabilitar', 'delete' => 'Eliminar'],
        'gestion_usuarios' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'export' => 'Exportar', 'disable' => 'Deshabilitar', 'suspend' => 'Suspender', 'delete' => 'Eliminar'],
        'gestion_cargos' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar / Asignar', 'delete' => 'Eliminar'],
        'sanciones' => ['view' => 'Ver', 'create' => 'Crear', 'change_status' => 'Cambiar estado', 'delete' => 'Eliminar'],
        'curso_evento' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'delete' => 'Eliminar', 'change_status' => 'Cambiar estado'],
        'convocatoria_asamblea' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'change_status' => 'Cambiar estado', 'delete' => 'Eliminar'],
        'cuotas_extraordinarias' => ['view' => 'Ver', 'create' => 'Generar cuota extraordinaria'],
        'informe_economico' => ['view' => 'Ver'],
        'parametros_economicos' => ['view' => 'Ver', 'create' => 'Agregar año', 'edit' => 'Editar'],
        'asistencias_evento' => ['view' => 'Ver', 'mark' => 'Marcar asistencia', 'certify' => 'Emitir certificados'],
        'convocatoria_ceremonia' => ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'change_status' => 'Cambiar estado', 'delete' => 'Eliminar'],
        'asistencias_ceremonia' => [
            'view' => 'Ver', 'generate' => 'Generar asistencia', 'mark' => 'Marcar asistencia',
            'edit' => 'Editar / justificar', 'close' => 'Cerrar ceremonia y generar multas', 'delete' => 'Eliminar',
        ],
        // Colegiatura: módulos del flujo por estados (Estatuto/Reglamento). «edit» cubre cada paso del flujo.
        'trazabilidad_expedientes' => ['view' => 'Ver', 'create' => 'Registrar etapa'],
        'traslados_adscripcion' => ['view' => 'Ver', 'create' => 'Registrar traslado', 'edit' => 'Editar y gestionar (aprobar, rechazar, completar)', 'delete' => 'Eliminar'],
        'exoneraciones_cuotas' => ['view' => 'Ver', 'create' => 'Registrar solicitud', 'edit' => 'Editar y gestionar (otorgar, rechazar, publicar, revocar)', 'delete' => 'Eliminar'],
        'renuncias_orden' => ['view' => 'Ver', 'create' => 'Registrar solicitud', 'edit' => 'Editar y gestionar (aceptar, rechazar)', 'delete' => 'Eliminar'],
        'asistencias_asamblea' => [
            'view' => 'Ver', 'generate' => 'Generar asistencia', 'mark' => 'Marcar asistencia',
            'edit' => 'Editar / justificar', 'close' => 'Cerrar asamblea y generar multas', 'delete' => 'Eliminar',
        ],
        'colegiado_pago' => [
            'view' => 'Ver', 'create' => 'Registrar deuda', 'register_payment' => 'Registrar pago', 'delete' => 'Eliminar deuda',
            'comprobante_emit' => 'Emitir comprobante', 'comprobante_void' => 'Anular comprobante', 'extorno' => 'Extornar pago',
        ],
        // Pantallas de Pagos > Colegiado que operan sobre mora y caja: cada una se asigna por separado.
        'moras_multas' => ['view' => 'Ver', 'generate' => 'Generar multa', 'configure' => 'Configurar mora y multas'],
        'recalcular_habilitacion' => ['view' => 'Ver', 'recalculate' => 'Recalcular habilitación'],
        'cierre_caja' => ['view' => 'Ver', 'register' => 'Registrar cierre de caja'],
        'gestionar_pagos_eventos' => ['view' => 'Ver', 'create' => 'Generar deuda', 'register_payment' => 'Registrar pago'],
    ];

    /** @var array<int,array<string,mixed>>|null */
    private ?array $catalogo = null;

    /**
     * Acciones de un módulo: [{key,label}, ...]. Vacío si el módulo no admite permisos.
     *
     * @return array<int,array{key:string,label:string}>
     */
    public function acciones(string $modulo): array
    {
        if (isset(self::ACCIONES_PROPIAS[$modulo])) {
            $claves = array_keys(self::ACCIONES_PROPIAS[$modulo]);
            $etiquetas = self::ACCIONES_PROPIAS[$modulo];
        } elseif (isset(self::CONJUNTO_POR_MODULO[$modulo])) {
            $claves = self::CONJUNTOS[self::CONJUNTO_POR_MODULO[$modulo]];
            $etiquetas = self::ETIQUETAS;
        } else {
            return [];
        }

        return array_map(
            static fn (string $clave): array => ['key' => $clave, 'label' => $etiquetas[$clave]],
            $claves
        );
    }

    /**
     * Árbol para la pantalla: módulos de nivel superior con sus grupos
     * (nombre + páginas), el ícono de cada uno y sus acciones.
     *
     * @return array<int,array<string,mixed>>
     */
    public function catalogo(): array
    {
        if ($this->catalogo !== null) {
            return $this->catalogo;
        }

        $catalogo = [];

        foreach ($this->menuDelPanel() as $modulo) {
            $grupos = [];

            foreach (($modulo['groups'] ?? []) as $grupo) {
                $paginas = [];

                foreach (($grupo['items'] ?? []) as $pagina) {
                    $paginas[] = $this->nodo($pagina);
                }

                $grupos[] = ['label' => (string) ($grupo['label'] ?? ''), 'items' => $paginas];
            }

            // Formato plano anterior: un solo grupo sin nombre.
            if ($grupos === [] && !empty($modulo['children'])) {
                $grupos[] = ['label' => '', 'items' => array_map([$this, 'nodo'], $modulo['children'])];
            }

            $catalogo[] = $this->nodo($modulo) + ['area' => (string) ($modulo['area'] ?? ''), 'groups' => $grupos];
        }

        return $this->catalogo = $catalogo;
    }

    /**
     * Lista blanca: módulo => [acciones válidas].
     *
     * @return array<string,array<string,string>> mod_key => [perm_key => etiqueta]
     */
    public function permitidos(): array
    {
        $permitidos = [];

        $registrar = function (array $nodo) use (&$permitidos): void {
            foreach ($nodo['actions'] as $accion) {
                $permitidos[$nodo['key']][$accion['key']] = $accion['label'];
            }
        };

        foreach ($this->catalogo() as $modulo) {
            $registrar($modulo);

            foreach ($modulo['groups'] as $grupo) {
                foreach ($grupo['items'] as $pagina) {
                    $registrar($pagina);
                }
            }
        }

        return $permitidos;
    }

    /** @param array<string,mixed> $item @return array{key:string,label:string,icon:string,actions:array} */
    private function nodo(array $item): array
    {
        return [
            'key' => (string) $item['key'],
            // 'label_permisos': nombre para Asignar permisos cuando el módulo es solo una parte de la
            // pantalla del menú (ej. Página de inicio · Reconocimientos y convenios).
            'label' => (string) ($item['label_permisos'] ?? $item['label']),
            'icon' => (string) ($item['icon'] ?? ''),
            'actions' => $this->acciones((string) $item['key']),
        ];
    }

    /**
     * El menú se declara en un archivo de la capa de vistas que espera
     * $basePath y deja el resultado en $adminMenu; se aísla aquí para que
     * no contamine variables del llamador.
     *
     * @return array<int,array<string,mixed>>
     */
    private function menuDelPanel(): array
    {
        return (static function (): array {
            $basePath = BASE_PATH;
            $adminMenu = [];

            require VIEWS_PATH . '/layout/admin_menu.php';

            return $adminMenu;
        })();
    }
}
