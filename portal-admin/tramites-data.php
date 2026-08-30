<?php
// ============================================================
// tramites-data.php
// Datos y lógica de negocio para la administración de trámites
// ============================================================

declare(strict_types=1);

// --- Datos de trámites ---
$tramites = [
    [
        'id'                 => 1,
        'expediente'         => 'EXP-2024-001542',
        'solicitante'        => 'Juan Carlos Perez Rodriguez',
        'dni'                => '45678912',
        'email'              => 'jperez@email.com',
        'telefono'           => '987654321',
        'colegiatura'        => 'CLP-12345',
        'tipo_colegiatura'   => 'Ordinario',
        'tipo_tramite'       => 'Certificado de Habilidad',
        'asunto'             => 'Solicitud de certificado de habilidad para licitación pública',
        'estado'             => 'Pendiente',
        'prioridad'          => 'Alta',
        'fecha_ingreso'      => '2024-01-15 09:30',
        'fecha_limite'       => '2024-01-22 18:00',
        'area_destino'       => 'Registro de Colegiados',
        'iniciales'          => 'JC',
        'documentos'         => [
            ['nombre' => 'Solicitud.pdf',       'tipo' => 'PDF', 'tamano' => '1.2 MB', 'icono' => 'fa-regular fa-file-pdf'],
            ['nombre' => 'DNI_Solicitante.pdf', 'tipo' => 'PDF', 'tamano' => '800 KB', 'icono' => 'fa-regular fa-file-pdf'],
            ['nombre' => 'Voucher.jpg',         'tipo' => 'JPG', 'tamano' => '540 KB', 'icono' => 'fa-regular fa-file-image'],
        ],
    ],
    [
        'id'                 => 2,
        'expediente'         => 'EXP-2024-001543',
        'solicitante'        => 'María Elena Gonzalez Luna',
        'dni'                => '32165498',
        'email'              => 'maria@email.com',
        'telefono'           => '999111222',
        'colegiatura'        => 'CLP-22341',
        'tipo_colegiatura'   => 'Ordinario',
        'tipo_tramite'       => 'Constancia de No Adeudo',
        'asunto'             => 'Constancia para trámite de actualización de datos',
        'estado'             => 'En Revision',
        'prioridad'          => 'Media',
        'fecha_ingreso'      => '2024-01-16 11:00',
        'fecha_limite'       => '2024-01-21 18:00',
        'area_destino'       => 'Tesorería',
        'iniciales'          => 'ME',
        'documentos'         => [
            ['nombre' => 'Solicitud_Constancia.pdf', 'tipo' => 'PDF', 'tamano' => '920 KB', 'icono' => 'fa-regular fa-file-pdf'],
            ['nombre' => 'Recibo_Pago.png',          'tipo' => 'PNG', 'tamano' => '430 KB', 'icono' => 'fa-regular fa-file-image'],
        ],
    ],
    [
        'id'                 => 3,
        'expediente'         => 'EXP-2024-001540',
        'solicitante'        => 'Roberto Sanchez Mendoza',
        'dni'                => '78945612',
        'email'              => 'roberto@email.com',
        'telefono'           => '988222444',
        'colegiatura'        => 'CLP-44512',
        'tipo_colegiatura'   => 'Extraordinario',
        'tipo_tramite'       => 'Solicitud de Colegiatura',
        'asunto'             => 'Nueva colegiatura - Egresado universitario',
        'estado'             => 'Observado',
        'prioridad'          => 'Media',
        'fecha_ingreso'      => '2024-01-18 08:45',
        'fecha_limite'       => '2024-01-26 18:00',
        'area_destino'       => 'Secretaría General',
        'iniciales'          => 'RS',
        'documentos'         => [
            ['nombre' => 'Formulario_Colegiatura.pdf', 'tipo' => 'PDF', 'tamano' => '1.5 MB', 'icono' => 'fa-regular fa-file-pdf'],
            ['nombre' => 'Titulo_Profesional.pdf',     'tipo' => 'PDF', 'tamano' => '2.1 MB', 'icono' => 'fa-regular fa-file-pdf'],
            ['nombre' => 'Foto_Carnet.jpg',            'tipo' => 'JPG', 'tamano' => '350 KB', 'icono' => 'fa-regular fa-file-image'],
        ],
    ],
    [
        'id'                 => 4,
        'expediente'         => 'EXP-2024-001544',
        'solicitante'        => 'Lucía Fernandez Rojas',
        'dni'                => '77441122',
        'email'              => 'lucia@email.com',
        'telefono'           => '977777111',
        'colegiatura'        => 'CLP-55221',
        'tipo_colegiatura'   => 'Ordinario',
        'tipo_tramite'       => 'Certificado de Habilidad',
        'asunto'             => 'Actualización de certificado de habilidad vigente',
        'estado'             => 'Aprobado',
        'prioridad'          => 'Baja',
        'fecha_ingreso'      => '2024-01-20 10:20',
        'fecha_limite'       => '2024-01-27 18:00',
        'area_destino'       => 'Registro de Colegiados',
        'iniciales'          => 'LF',
        'documentos'         => [
            ['nombre' => 'Solicitud_Habilidad.pdf', 'tipo' => 'PDF', 'tamano' => '1.1 MB', 'icono' => 'fa-regular fa-file-pdf'],
        ],
    ],
    [
        'id'                 => 5,
        'expediente'         => 'EXP-2024-001545',
        'solicitante'        => 'Pedro Alva Castillo',
        'dni'                => '70011223',
        'email'              => 'pedro@email.com',
        'telefono'           => '966333555',
        'colegiatura'        => 'CLP-98765',
        'tipo_colegiatura'   => 'Ordinario',
        'tipo_tramite'       => 'Cambio de Datos',
        'asunto'             => 'Actualización de datos personales y laborales',
        'estado'             => 'Pendiente',
        'prioridad'          => 'Media',
        'fecha_ingreso'      => '2024-01-21 15:00',
        'fecha_limite'       => '2024-01-29 18:00',
        'area_destino'       => 'Mesa de Partes',
        'iniciales'          => 'PA',
        'documentos'         => [
            ['nombre' => 'Ficha_Actualizacion.pdf', 'tipo' => 'PDF', 'tamano' => '780 KB', 'icono' => 'fa-regular fa-file-pdf'],
            ['nombre' => 'Constancia_Trabajo.pdf',  'tipo' => 'PDF', 'tamano' => '610 KB', 'icono' => 'fa-regular fa-file-pdf'],
        ],
    ],
    [
        'id'                 => 6,
        'expediente'         => 'EXP-2024-001546',
        'solicitante'        => 'Sandra Ruiz Campos',
        'dni'                => '73334445',
        'email'              => 'sandra@email.com',
        'telefono'           => '955111888',
        'colegiatura'        => 'CLP-33221',
        'tipo_colegiatura'   => 'Ordinario',
        'tipo_tramite'       => 'Constancia de No Adeudo',
        'asunto'             => 'Constancia para fines administrativos',
        'estado'             => 'Aprobado',
        'prioridad'          => 'Baja',
        'fecha_ingreso'      => '2024-01-22 12:10',
        'fecha_limite'       => '2024-01-30 18:00',
        'area_destino'       => 'Tesorería',
        'iniciales'          => 'SR',
        'documentos'         => [
            ['nombre' => 'Solicitud_No_Adeudo.pdf', 'tipo' => 'PDF', 'tamano' => '640 KB', 'icono' => 'fa-regular fa-file-pdf'],
        ],
    ],
];

// --- Helpers de presentación ---

/**
 * Devuelve la clase CSS para el chip de estado.
 */
function estadoChipClass(string $estado): string
{
    return match ($estado) {
        'Pendiente'   => 'tramite-chip--pendiente',
        'En Revision' => 'tramite-chip--revision',
        'Observado'   => 'tramite-chip--observado',
        'Aprobado'    => 'tramite-chip--aprobado',
        default       => 'tramite-chip--neutral',
    };
}

/**
 * Devuelve la clase CSS para el chip de prioridad.
 */
function prioridadChipClass(string $prioridad): string
{
    return match ($prioridad) {
        'Alta'  => 'priority-chip--alta',
        'Media' => 'priority-chip--media',
        'Baja'  => 'priority-chip--baja',
        default => 'priority-chip--neutral',
    };
}

/**
 * Formatea una fecha ISO para mostrar (dd/mm/yyyy HH:ii).
 */
function formatearFecha(string $fecha): string
{
    $dt = DateTime::createFromFormat('Y-m-d H:i', $fecha);
    return $dt ? $dt->format('d/m/Y H:i') : $fecha;
}

/**
 * Calcula la etiqueta del estado de la fecha límite.
 * - Si fecha_limite < fecha_ingreso → inválido (no debería ocurrir, pero se muestra aviso)
 * - Si ya pasó → "Vencido hace N día(s)"
 * - Si estado es Aprobado → "Atendido"
 * - Si no venció → "Vence en N día(s)"
 */
function calcularEtiquetaFechaLimite(string $fechaLimite, string $fechaIngreso, string $estado): string
{
    $limite  = DateTime::createFromFormat('Y-m-d H:i', $fechaLimite);
    $ingreso = DateTime::createFromFormat('Y-m-d H:i', $fechaIngreso);
    $ahora   = new DateTime();

    if (!$limite || !$ingreso) {
        return 'Fecha inválida';
    }

    // Validación: fecha límite no puede ser anterior a la fecha de ingreso
    if ($limite < $ingreso) {
        return 'Error: fecha límite anterior al ingreso';
    }

    if ($estado === 'Aprobado') {
        return 'Atendido';
    }

    $diff = (int) $ahora->diff($limite)->format('%r%a');

    if ($diff < 0) {
        return 'Vencido hace ' . abs($diff) . ' día(s)';
    }

    return 'Vence en ' . $diff . ' día(s)';
}

// --- Estadísticas calculadas ---
$estadisticas = [
    'Pendiente'   => 0,
    'En Revision' => 0,
    'Observado'   => 0,
    'Aprobado'    => 0,
];

foreach ($tramites as $tramite) {
    if (isset($estadisticas[$tramite['estado']])) {
        $estadisticas[$tramite['estado']]++;
    }
}
