# Configuración Centralizada de Rutas Base

## Problema Resuelto

Anteriormente, la ruta base (`$basePath`) estaba hardcodeada en múltiples archivos del proyecto, causando conflictos
cuando diferentes colaboradores ejecutaban el proyecto en entornos distintos (php -S, XAMPP, etc.).

## Solución

Se ha creado un sistema de configuración centralizado con:

- **`config/basePath.php`** : Archivo de configuración que lee desde `.env`
- **`.env`** : Configuración local de cada máquina (NO se versionan en git)
- **`.env.example`** : Template de referencia para nuevos colaboradores
- **`.gitignore`** : Ignora archivos locales para evitar conflictos

## Cómo Usar

### 1. Cada colaborador configura su máquina (UNA SOLA VEZ)

Abre el archivo `.env` en la raíz del proyecto y configura tu entorno:

```bash
# Para php -S (desarrollo local sin subdirectorio)
BASE_PATH=

# Para XAMPP (proyecto en subdirectorio)
BASE_PATH=/portal_cpl_1

# Para otros servidores
BASE_PATH=/tu-ruta-aqui
```

### 2. El sistema automáticamente lee la configuración del `.env`

No tienes que hacer nada más. Cuando PHP inicia, `config/basePath.php` carga automáticamente la variable `BASE_PATH`
desde tu `.env` local.

### 3. Usa la variable en tus archivos

```php
<?php
// Incluir configuración centralizada
require_once __DIR__ . '/../../config/basePath.php';

// Usar la variable o la constante
?>
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/global.css">
<!-- O usar la constante -->
<link rel="stylesheet" href="<?php echo BASE_PATH; ?>/assets/css/global.css">
```

## Estructura de Archivos

```
portal_cpl_1/
├── .env              ← Configuración LOCAL de cada máquina (NO se versionan)
├── .env.example      ← Template de referencia (SÍ se versionan)
├── .gitignore        ← Archivo que ignora .env en git
├── config/
│   └── basePath.php  ← Lee automáticamente del .env
├── includes/
│   └── public/
│       └── head.php
├── portal-public/
│   ├── home/
│   │   └── index.php
│   ├── servicios_tramites/
│   │   ├── colegiatura.php
│   │   ├── alquiler.php
│   │   └── ...
│   └── prensa_multimedia/
│       └── videos_institucionales.php
└── ...
```

## Archivos Actualizados

- ✅ `config/basePath.php` - Ahora lee del `.env`
- ✅ `config/routes.php` - Incluye `basePath.php`
- ✅ `includes/public/head.php` - Incluye `basePath.php`
- ✅ `portal-public/home/index.php`
- ✅ `portal-public/servicios_tramites/colegiatura.php`
- ✅ `portal-public/servicios_tramites/alquiler.php`
- ✅ `portal-public/servicios_tramites/consulta.php`
- ✅ `portal-public/servicios_tramites/habilidad.php`
- ✅ `portal-public/servicios_tramites/mesa_partes.php`
- ✅ `portal-public/prensa_multimedia/videos_institucionales.php`

## Ventajas

- ✅ **Una sola fuente de verdad** para la configuración de rutas
- ✅ **Sin conflictos de merge** por cambios en rutas (el `.env` está en .gitignore)
- ✅ **Fácil adaptación** para cada entorno
- ✅ **Escalable** para futuras configuraciones (DB, API keys, etc.)
- ✅ **Seguro** - El `.env` no se sube a git (ver `.gitignore`)

## Próximas Configuraciones (Opcional)

El sistema está listo para agregar en el futuro:

```env
# .env
BASE_PATH=/portal_cpl_1
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=cpl_db
```

## Solución de Problemas

### El .env no se lee

- Verifica que el archivo está en la **raíz del proyecto** (junto a `ambiente.php`, `config/`, etc.)
- Asegúrate que NO hay espacios alrededor del `=` en las variables
- Verifica permisos de lectura del archivo

### Cambios en .env pero PHP no los ve

- Recarga la página o reinicia el servidor `php -S`
- El archivo se lee en cada request (sin caché)

---

**Para nuevos colaboradores:** Copia `.env.example` a `.env` y configura según tu máquina.

