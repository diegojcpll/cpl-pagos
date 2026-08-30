# portal_cpl_1


# Proyecto Portal Institucional - Colegio de Periodistas de Lambayeque (CPL)

Este repositorio contiene el código fuente para los tres ecosistemas web del CPL. El proyecto está desarrollado en **PHP Puro** para asegurar compatibilidad total con el entorno de hosting compartido de Yachay.lat.

## Arquitectura de Trabajo (Enfoque: Diseño y Maquetación)

Para evitar conflictos entre los 5 equipos de desarrollo, hemos estructurado el proyecto en tres portales independientes. Cada equipo es responsable de su sección y debe respetar los estándares visuales compartidos.




### Estructura de Carpetas

ESTA ES UNA PROPUESTAS DE TRABAJO DEL PROYECTO, LA CUAL EL
EQUIPO DE TRABAJO DEBERÁ MODIFICAR EN SU SECCIÓN SI LO VEE OPORTUNO.
SE RECUERDA BASARSE EN LA PROPUESTA DE ARQUITECTURA COMPARTIDA CON
TODOS: https://docs.google.com/document/d/1JSol9P_46gL6rpOrV3UswpIkrO5UuAymmmkX70T1LQ8/edit?usp=sharing


```text
/
├── assets/                 # RECURSOS GLOBALES
│   ├── css/                # Hojas de estilo (Tailwind/CSS Puro)
│   ├── js/                 # Scripts de interactividad y validaciones
│   └── img/                # Logotipos, iconos y multimedia estática
│
├── includes/               # COMPONENTES VISUALES REUTILIZABLES
│   ├── public/             # Header, Footer y Menú del Portal Público
│   ├── colegiado/          # Estructura visual de la Intranet
│   └── admin/              # Layout y barra lateral del Panel de Control
│
├── portal-publico/         #################### 1. VISTA CIUDADANO ####################
│   ├── index.php           # Inicio (Banners y Accesos rápidos)
│   ├── institucional/      # Historia, Directiva, Transparencia
│   ├── prensa_multimedia/  # Noticias, Multimedia y Comunicados
│   ├── comunidad_formación/# Agendas, eventos, portunidades, etc
│   └── servicios_tramites/ # Requisitos y Alquiler de Ambientes
│
├── portal-colegiado/       #################### 2. INTRANET ############################
│   ├── login.php           # Pantalla de acceso
│   ├── dashboard.php       # Resumen del perfil del colegiado
│   └── certificados.php    # Diseño de trámites y descarga de documentos
│
├── panel-admin/            #################### 3. ADMINISTRACIÓN #####################
│   ├── login.php           # Acceso restringido para Staff
│   ├── dashboard.php       # Panel de métricas e indicadores
│   └── modulos/            # Formularios para subir noticias y documentos y demás CRUDs
│
└── core/                   # MOTOR LÓGICO (Equipo 1)
    ├── db.php              # Conexión única a la base de datos
    └── funciones.php       # Lógica compartida

```

