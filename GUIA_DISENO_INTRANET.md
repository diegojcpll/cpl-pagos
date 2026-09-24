# Guía de Diseño y Estructura — Panel Administrativo (Intranet CPL)

## Objetivo

Este documento define el estándar visual y estructural que debe seguir **toda página del panel administrativo**
(`portal-admin/`), no solo los módulos de Gestión de Colegiado. Nace de la revisión y aprobación del docente sobre el
módulo **Categorías** (`portal-admin/views/colegiatura/colegiatura/administrar/categorias.php`), que se toma como
referencia oficial.

Úsalo así:

- Si vas a **construir una página nueva**: sigue esta guía desde cero.
- Si vas a **unificar una página existente**: compárala contra el checklist de la sección 7 y corrige solo lo que no
  calce.

No se modificó ninguna carpeta del proyecto para lograr esto — todo se apoya en archivos que ya existen (`admin.css`,
`global.css`, `admin_head.php`), por lo que aplicar esta guía no genera conflictos con el trabajo de otros equipos en
sus propias ramas.

---

## 1. Fundamentos centralizados (ya listos — no los redefinas en tu página)

Estos tres puntos ya están resueltos a nivel de todo el panel admin. Si tu página los redefine a mano (con un `<style>`
inline o un CSS propio), estás duplicando algo que ya existe — bórralo y deja que el sistema centralizado se encargue.

### 1.1 Colores institucionales

Definidos en `assets/css/admin.css`, dentro de `:root`:

```css
--admin-red: #ed1925;
--admin-red-hover: #c91520;
--admin-black: #121212;
--admin-white: #ffffff;
```

Úsalos siempre con `var(--admin-red)`, `var(--admin-black)`, etc. — nunca escribas el hex a mano en un archivo nuevo.

### 1.2 Tipografía

`portal-admin/public/assets/css/global.css` define:

```css
--font-primary: 'Inter', 'Roboto', sans-serif;
```

Y `assets/css/admin.css` la aplica al `<body>`:

```css
font-family: var(--font-primary, "Inter", "Roboto", Arial, sans-serif);
```

Si tu página o su CSS trae `font-family: 'Inter', sans-serif;` escrito a mano en cualquier otro selector, quítalo —
hereda la fuente del `body` automáticamente.

### 1.3 Breadcrumb (ruta de navegación)

Estilo centralizado en `assets/css/admin.css`:

```css
.admin-breadcrumb {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin: 0 0 16px;
  font-size: 14px;
  color: #6b7280;
}

.admin-breadcrumb a {
  color: #6b7280;
  font-weight: 400;
  text-decoration: none;
  transition: color 0.2s ease;
}

.admin-breadcrumb a:hover {
  color: var(--admin-red);
}

.admin-breadcrumb__separator {
  color: #9ca3af;
}

.admin-breadcrumb__current {
  color: var(--admin-black);
  font-weight: 600;
}
```

Markup a usar en tu página (solo cambia las etiquetas de texto y el `href`):

```html
<nav class="admin-breadcrumb" aria-label="Ruta de navegación">
    <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
    <span class="admin-breadcrumb__separator">&gt;</span>
    <span>Nombre de la sección</span>
    <span class="admin-breadcrumb__separator">&gt;</span>
    <span class="admin-breadcrumb__current" aria-current="page">Nombre de tu página</span>
</nav>
```

**Si tu página ya tiene su propia definición de `.admin-breadcrumb`** (revisa si hay un `<style>` con esas clases dentro
de tu `.php`, o un CSS propio de tu módulo que las repita): bórrala. Ya se filtró que existían **~15 copias distintas**
de este mismo bloque en el proyecto, cada una con colores ligeramente distintos — es la razón por la que antes se veía
inconsistente entre páginas.

---

## 2. Anatomía de una página de mantenimiento (listado + CRUD)

Estructura de referencia (tomada de `categorias.php`):

```
<breadcrumb>
<h1 con ícono> + <p subtítulo>
<botón "+ Nuevo ..." (si el usuario tiene permiso)>
<barra de búsqueda + filtro de estado>
<tarjeta de listado>
    <header: h2 con ícono + contador de registros + paginación superior>
    <tabla>
    <footer: resumen "Mostrando X de Y" + paginación inferior>
<modal crear/editar>
<modal confirmar cambio de estado>
<modal confirmar eliminación>
```

Cada pieza tiene su receta abajo.

---

## 3. Ícono por módulo (título de página y de la tarjeta)

Todos los módulos que pasan por `admin_head.php` (es decir, todas las páginas admin) tienen disponible la variable
`$moduleIcon`, calculada así en [portal-admin/partials/admin_head.php](portal-admin/views/layout/admin_head.php):

```php
$moduleIconMap = [
    'categorias'                => 'fa-tags',
    'datos_generales'           => 'fa-user',
    'familiar'                  => 'fa-people-roof',
    'vinculo_familiar'          => 'fa-link',
    'estados_habilitacion'      => 'fa-id-card',
    'grados_academicos'         => 'fa-graduation-cap',
    'situaciones_laborales'     => 'fa-briefcase',
    'informacion_laboral'       => 'fa-building',
    'centros_estudio'           => 'fa-school',
    'formaciones_profesionales' => 'fa-book',
    'nacionalidades'            => 'fa-flag',
    'requisitos'                => 'fa-clipboard-check',
];

$moduleIcon = $moduleIconMap[$cssKey] ?? 'fa-table-list';
```

`$cssKey` es tu `$currentSubsection` (o `$currentSection` si no hay subsección). **Para agregar tu módulo**: añade una
línea a `$moduleIconMap` con la clave que usa tu página y un ícono
de [Font Awesome 6 Free](https://fontawesome.com/search?ic=free) que represente la entidad (usuario → `fa-user`,
dinero → `fa-money-bill`, evento → `fa-calendar`, etc.). No necesitas declarar nada en tu propia página, `$moduleIcon`
ya te llega listo.

Uso en tu vista:

```html
<h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Gestión de tu entidad</h1>
...
<h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tu entidad registrada</h2>
```

CSS ya listo en `mantenimientos.css` (o replícalo si tu módulo usa otro archivo):

```css
.maintenance-header__content h1 {
    display: flex;
    align-items: center;
    gap: 10px;
}
.maintenance-header__content h1 i {
    color: #c90000;
    font-size: 0.8em;
}
.maintenance-list-card__header h2 {
    display: flex;
    align-items: center;
    gap: 8px;
}
.maintenance-list-card__header h2 i {
    color: #c90000;
    font-size: 15px;
}
```

---

## 4. Tabla: ancho de columnas y alineación

Regla general aprobada por el docente:

- La columna del **dato principal** (nombre, razón social, título — la que identifica el registro) va **más ancha** y
  **alineada a la izquierda**.
- El resto de columnas de **datos cortos** (códigos, estados, fechas breves) van **centradas**.
- La columna de **acciones** siempre centrada.
- Si el docente pide que el **título de una columna** se vea centrado pero el **dato** se mantenga a la izquierda (como
  pasó con "Nombre"), se separan las reglas de `th` y `td`.

### 4.1 Aislar tu tabla (obligatorio)

**Nunca** escribas reglas de ancho apuntando directo a `.maintenance-data-table` — esa clase la comparten las 8+ tablas
de mantenimiento que ya existen, y tus porcentajes se filtrarían a todas ellas. Dale a tu `<table>` una segunda clase
única:

```html
<table class="maintenance-data-table maintenance-data-table--tu_modulo">
```

### 4.2 Receta de columnas (ejemplo real de Categorías, 5 columnas)

```css
.maintenance-data-table--categorias th:nth-child(1),
.maintenance-data-table--categorias td:nth-child(1) {
    width: 6%;
    text-align: center;
}

.maintenance-data-table--categorias th:nth-child(2) {
    width: 32%;
    text-align: center; /* solo si el docente pide el título centrado */
}

.maintenance-data-table--categorias td:nth-child(2) {
    width: 32%; /* el dato se queda a la izquierda (por defecto) */
}

.maintenance-data-table--categorias th:nth-child(3),
.maintenance-data-table--categorias td:nth-child(3) {
    width: 14%;
    text-align: center;
}

.maintenance-data-table--categorias th:nth-child(4),
.maintenance-data-table--categorias td:nth-child(4) {
    width: 28%;
    text-align: center;
}

.maintenance-data-table--categorias th:nth-child(5),
.maintenance-data-table--categorias td:nth-child(5) {
    width: 20%;
    text-align: center;
}
```

**Reglas al copiar esta receta para tu módulo:**

1. Cambia `--categorias` por `--tu_modulo` en las 5 (o N) reglas.
2. Ajusta la cantidad de bloques `:nth-child()` a tu número real de columnas.
3. **Los porcentajes deben sumar exactamente 100%** — si no cuadra, no es "un detalle menor", es una señal de que el
   ancho no está bien calculado (aunque el navegador lo disimule repartiendo el sobrante).
4. **No agregues `table-layout: fixed`** — se probó y rompe el ancho total de la tabla en este layout (deja de ocupar el
   100% de la tarjeta). Con `table-layout: auto` (el valor por defecto, que no se toca) los porcentajes ya se respetan
   bien.
5. No le agregues clase de ancho a la columna del dato principal en `td` si el docente NO pidió centrar su encabezado —
   usa una sola regla combinada `th, td` como en las columnas 1, 3, 4 y 5 del ejemplo.

---

## 5. Botones de acción (editar / activar-desactivar / eliminar)

Markup (dentro de la celda `<td>` de acciones, generado por tu JS):

```html
<div class="row-actions row-actions--inline">
    <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar" aria-label="Editar ${nombre}">
        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
    </button>

    <button type="button" class="row-actions-button ${estaActiva ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
        <i class="fa-solid ${estaActiva ? 'fa-ban' : 'fa-check'}" aria-hidden="true"></i>
    </button>

    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar" aria-label="Eliminar ${nombre}">
        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
    </button>
</div>
```

CSS ya disponible en `mantenimientos.css` — **no dupliques estas reglas**, solo asegúrate de que tu tabla use
exactamente estas clases:

```css
.row-actions--inline .row-actions-button--activate { border-color: #d6dae1; }
.row-actions--inline .row-actions-button--activate:hover { border-color: #15803d; background-color: #f0fdf4; color: #15803d; }

.row-actions--inline .row-actions-button--deactivate:hover { border-color: #c2410c; background-color: #fff7ed; color: #c2410c; }

.row-actions--inline .row-actions-button--danger { border-color: red; background-color: red; color: #ffffff; }
.row-actions--inline .row-actions-button--danger:hover { border-color: red; background-color: red; color: #ffffff; }
```

Íconos recomendados: `fa-regular fa-pen-to-square` (editar, contorno), `fa-check` / `fa-ban` (activar/desactivar, sin
contorno de círculo), `fa-trash-can` (eliminar).

---

## 6. Cómo migrar una página que ya existe con estilo propio

Muchas páginas del intranet (Usuarios, Roles, Permisos, Bolsa Laboral, Documentos, Tickets, Mesa de Partes, etc.) ya
funcionan pero con su propio CSS o `<style>` inline. Para unificarlas:

1. **No borres su lógica JS/PHP** (el CRUD que ya funciona) — solo su capa visual.
2. Busca en su archivo si define `.admin-breadcrumb`, `font-family: 'Inter'...` o una tabla con anchos propios —
   bórralos y deja que hereden de `admin.css`/`global.css` (sección 1 de esta guía).
3. Si su tabla no sigue el sistema de columnas de la sección 4, agrégale su propia clase de aislamiento
   (`--nombre_pagina`) y la receta de `:nth-child()`.
4. Si sus botones de acción no usan `.row-actions-button`, decide si migrarlos ahora o dejarlo anotado como pendiente
   (ver checklist).
5. Anota en el PDF final qué tuviste que resolver "a mano" porque no encajaba con el sistema general — eso alimenta la
   siguiente versión de esta guía.

---

## 7. Checklist antes de mostrarle algo al docente

- [ ] El breadcrumb no tiene CSS propio — usa el de `admin.css` (anteriores en gris, actual en negro y negrita)
- [ ] La fuente no está escrita a mano en ningún selector — usa `var(--font-primary)`
- [ ] El `h1` y el `h2` de la tarjeta tienen su ícono de módulo (registrado en `$moduleIconMap`)
- [ ] La tabla tiene su clase de aislamiento (`maintenance-data-table--tu_modulo`)
- [ ] Los anchos de columna suman exactamente 100%
- [ ] Solo la columna del dato principal está a la izquierda; el resto, centrado
- [ ] Los botones de acción usan `.row-actions-button` con las variantes `--activate` / `--deactivate` / `--danger`
- [ ] La tabla ocupa el 100% del ancho de la tarjeta (sin espacio en blanco a la derecha)
- [ ] Colores usados: solo rojo/negro/blanco institucionales (más verde/naranja de estado, ya definidos)
- [ ] **Sin estilos inline.** Ningún `style="..."` suelto en el HTML, ni `onmouseover`/`onmouseout` en JS para simular
  hover — eso se hace con una clase CSS y `:hover`. Un estilo inline no se puede reutilizar, no respeta la cascada, y
  ensucia el HTML. Si necesitas un ajuste puntual, créale una clase (aunque sea una sola) en el CSS del módulo — nunca
  lo escribas directo en la etiqueta
- [ ] Solo un `<head>` por página, y solo se carga una vez (nunca combinar `admin_head.php` con un `<head>` propio
  adicional)

---

## 8. Convención de nombres de clases

- Prefijo `maintenance-*` para todo lo relacionado a listados de mantenimiento (tarjeta, tabla, filtros, modal).
- Prefijo `admin-*` para layout general del panel (breadcrumb, sidebar, topbar) — es compartido por *todas* las
  secciones, no solo mantenimientos.
- Modificadores con doble guion (`--activate`, `--deactivate`, `--danger`, `--categorias`) para variantes de una misma
  clase base — nunca crear una clase nueva sin relación cuando en realidad es una variante.

---

*Última actualización: a partir de la aprobación del módulo Categorías por el docente. Próxima revisión: después de la
reunión del lunes, cuando se defina si "Mantenimientos temporales" se fusiona dentro de "Colegiatura".*
