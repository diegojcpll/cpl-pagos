<?php
/**
 * config/routes.php
 * Definición centralizada de rutas y jerarquía del Portal Público CPL.
 */

// Incluir configuración centralizada de rutas base
require_once __DIR__ . '/basePath.php';

$SITEMAP = [
    'inicio' => [
        'label' => 'Inicio',
        'url'   => $basePath . '/portal-public/home/ambiente.php'
    ],

    'institucional' => [
        'label' => 'Institucional',
        'sub' => [
            'organizacion' => [
                'label' => 'Organización',
                'pages' => [
                    'historia'    => ['label' => 'Historia', 'url' => $basePath . '/portal-public/institucional/historia/ambiente.php'],
                    'mision'      => ['label' => 'Misión, visión y valores', 'url' => $basePath . '/portal-public/institucional/mision/ambiente.php'],
                    'directiva'   => ['label' => 'Consejo Directivo', 'url' => $basePath . '/portal-public/institucional/directiva/ambiente.php'],
                    'decanos'     => ['label' => 'Galería de Decanos', 'url' => $basePath . '/portal-public/institucional/decanos/ambiente.php'],
                    'organigrama' => ['label' => 'Organigrama', 'url' => $basePath . '/portal-public/institucional/organigrama/ambiente.php'],
                    'tribunal' => ['label' => 'Tribunal de Honor', 'url' => $basePath . '/portal-public/institucional/tribunal/ambiente.php'],
                ]
            ],
            'simbologia' => [
                'label' => 'Simbología',
                'pages' => [
                    'logos' => [
                        'label' => 'Simbología Institucional',
                        'url' => $basePath . '/portal-public/institucional/simbologia/ambiente.php'
                    ]
                ]
            ],
            'comisiones' => [
                'label' => 'Comisiones',
                'pages' => [
                    'especialidades' => ['label' => 'Comisiones', 'url' => $basePath . '/portal-public/institucional/comisiones/ambiente.php']
                ]
            ],
            'transparencia' => [
                'label' => 'Documentos institucionales',
                'pages' => [
                    'estatutos' => [
                        'label' => 'Documentos institucionales',
                        'url'   => $basePath . '/portal-public/institucional/transparencia/estatutos.php'
                    ]/* ,
                    'sesiones' => [
                        'label' => 'Sesiones de Consejo',
                        'url'   => $basePath . '/portal-public/institucional/transparencia/sesiones-consejo.php'
                    ] */
                ]
            ]
        ]
    ],

    'servicios' => [
        'label' => 'Servicios y trámites',
        'sub' => [
            'mesa_partes' => [
                'label' => 'Mesa de partes virtual',
                'pages' => [
                    'index' => ['label' => 'Mesa de partes virtual', 'url' => $basePath . '/portal-public/servicios_tramites/mesa_partes.php']
                ]
            ],
            'centro_tramites' => [
                /*'label' => 'Certificado de habilidad',*/
                'label' => 'Centro de trámites',
                'pages' => [
                    'colegiatura' => ['label' => 'Colegiatura', 'url' => $basePath . '/portal-public/servicios_tramites/colegiatura_informacion.php'],
                    'habilidad'   => ['label' => 'Certificado de habilidad', 'url' => $basePath . '/portal-public/servicios_tramites/habilidad.php']
                ]
            ]/*,
            'consulta' => [
                'label' => 'Consulta de colegiados',
                'pages' => [
                    'buscador' => ['label' => 'Buscador de colegiados', 'url' => $basePath . '/portal-public/servicios_tramites/consulta.php']
                ]
            ]*/,
            'adicionales' => [
                'label' => 'Servicios adicionales',
                'pages' => [
                    'alquiler' => ['label' => 'Alquiler de espacios', 'url' => $basePath . '/portal-public/servicios_tramites/alquiler.php']
                ]
            ]
        ]
    ],

    'prensa' => [
        'label' => 'Sala de prensa y multimedia',
        'sub' => [
            /*'opinion_colegiado' => [
                'label' => 'Opinión del colegiado',
                'pages' => [
                    'index' => ['label' => 'Opinión del colegiado', 'url' => $basePath . '/portal-public/prensa_multimedia/opinion_colegiado.php']
                ]
            ],*/
            'noticias' => [
                'label' => 'Noticias y comunicados',
                'pages' => [
                    'notas'       => ['label' => 'Notas de prensa', 'url' => $basePath . '/portal-public/prensa_multimedia/notas.php'],
                    'boletines'   => ['label' => 'Boletines', 'url' => $basePath . '/portal-public/prensa_multimedia/boletines.php'],
                    'comunicados' => ['label' => 'Comunicados', 'url' => $basePath . '/portal-public/prensa_multimedia/comunicados.php'],
                    'pronunciamientos' => ['label' => 'Pronunciamientos', 'url' => $basePath . '/portal-public/prensa_multimedia/pronunciamientos.php']
                ]
            ],
            'galeria' => [
                'label' => 'Galería multimedia',
                'pages' => [
                    'eventos' => ['label' => 'Eventos', 'url' => $basePath . '/portal-public/prensa_multimedia/galeria_fotos.php'],
                    'videos'  => ['label' => 'Videos Institucionales', 'url' => $basePath . '/portal-public/prensa_multimedia/videos_institucionales.php']
                ]
            ]
        ]
    ],

    'comunidad' => [
        'label' => 'Comunidad y formación',
        'sub' => [
            'agenda' => [
                'label' => 'Agenda',
                'pages' => [
                    'calendario' => ['label' => 'Calendario de actividades', 'url' => $basePath . '/portal-public/comunidad_formacion/AgendaEventos/calendario.php'],
                    'cursos'     => ['label' => 'Cursos, talleres y seminarios', 'url' => $basePath . '/portal-public/comunidad_formacion/AgendaEventos/cursos.php']
                ]
            ],
            'oportunidades' => [
                'label' => 'Oportunidades y beneficios',
                'pages' => [
                    'laborales' => ['label' => 'Oportunidades Laborales', 'url' => $basePath . '/portal-public/comunidad_formacion/OportunidadesBeneficios/OportunidadLaboral.php'],
                    'convenios' => ['label' => 'Convenios Interinstitucionales', 'url' => $basePath . '/portal-public/comunidad_formacion/OportunidadesBeneficios/conveniosInstitucionales.php']
                ]
            ],
            'cultura' => [
            'label' => 'Cultura y Turismo',
                'pages' => [
                    'agenda_cultural' => ['label' => 'Agenda Cultural (Lambayeque)', 'url' => $basePath . '/portal-public/comunidad_formacion/CulturaTurismo/AgendaCultura.php']
                ]
            ]
            
        ]
    ]
];