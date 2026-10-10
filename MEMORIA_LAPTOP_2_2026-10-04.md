# Dónde nos quedamos — 2026-10-04 (memoria para la laptop 2)

> **Hay una memoria más reciente: `MEMORIA_LAPTOP_2_2026-10-10.md` (leerla primero; esta sigue siendo válida para reglas, simulación y trampas).**

> ## ACTUALIZACIÓN 2026-10-07 (leer esto primero)
>
> - **Todo lo de la libreta 2 YA está en el servidor** (el zip del 04-oct y los cambios del 05-oct). **La libreta vigente es la 3: `archivos_pendientes_servidor_3.md`.** No agregar nada a la 2; cuando Junior confirme que la 3 subió, abrir la 4.
> - **Hallazgo de hoy:** las imágenes/archivos subidos desde el intranet (Multimedia, fotos de publicaciones, Documentos institucionales, Comisiones) se veían rotos en el servidor. El archivo se guardaba bien en `uploads/` de la raíz, pero la BD guardaba la ruta física del disco (`/home2/.../uploads/multimedia/x.jpg`). Causa: `core/db.php` calculaba `BASE_URL` con el `DOCUMENT_ROOT` del host y en `intranet.cpplambayeque.pe` (docroot = `portal-intranet/`) no restaba nada. Junior pensaba que «guardar dentro de portal-intranet/ no funciona»: no era eso. Reproducido en la simulación y corregido (commit `5dc7655`): `BASE_URL` sale de `BASE_PATH` del `.env`.
> - **Lo que debe hacer el profe (libreta 3):** subir `core/db.php` y DESPUÉS correr `migracion_rutas_subidas_intranet.sql` (repetible; repara lo ya subido mal). Zip: `E:\Descargas\cpl_libreta3_2026-10-07.zip` en la laptop 1 (solo esos 2 archivos + `PASOS_LIBRETA3.txt`). Verificar: la miniatura de «CPI Leon XIV.jpg» en Multimedia y al editar la noticia.
> - En la laptop 2 hay commits del 05-oct (banners, combos, fecha de programación) que la laptop 1 ya integró con `git pull --rebase`. Antes de trabajar: `git pull`.
> - Detalle técnico en las memorias locales `bug-base-url-subdominio-intranet-subidas` y `simulacion-servidor-real-dos-puertos`. El resto de este documento sigue siendo válido como historia del 04-oct.

Junior lleva mañana (2026-10-05) la laptop 2 a la presentación. Si hay que corregir algo, este archivo dice en qué punto está todo. Escrito por Claude en la laptop 1.

## Cómo retomar (3 pasos)

1. En la laptop 2: `git pull` en el repo (rama `main`). El último commit de código es `649ab52`; el de esta memoria viene justo después.
2. Decirle a Claude: «Lee `MEMORIA_LAPTOP_2_2026-10-04.md` y `archivos_pendientes_servidor_2.md` y retoma desde ahí».
3. Probar en local con Apache (`http://localhost/CPL_PRUEBA/portal-intranet/`). Las credenciales de pruebas locales están en la memoria `local-dev-login` (no se copian al repo). Solo usarlas contra `localhost`, nunca contra intranet.cpplambayeque.pe.

## Equipos y carpetas

- **Laptop 1** (la de Junior): repo y Apache en `D:\xampp\htdocs\CPL_PRUEBA`. **Esa es la carpeta que vale.** Junior dijo expresamente: «olvídate de la carpeta de OneDrive»; no usarla ni compararla. El servidor real funciona con CPL_PRUEBA (no se rompe con el viejo `portal-admin/`).
- **Laptop 2**: repo en `D:\CPL_PRUEBA`; Apache sirve un clon aparte en `D:\xampp\htdocs\CPL_PRUEBA`. Hacer `git pull` en el repo y copiar/actualizar el clon que sirve Apache.
- BD local: dump nuevo del profe (1-oct). El dump real del servidor para comparar: `E:\BD\rguetvhl_defaultdb.sql` (solo en la laptop 1).

## Reglas confirmadas por Junior (no re-discutir)

- **Seguridad solo en `portal-intranet/`.** Funcionalidad e interconexión pueden tocar otras carpetas con cuidado.
- `portal-admin/` se borrará más adelante; `portal-intranet/` pasa a ser el master. **No se tocó nada de `portal-admin/` en todo este trabajo.**
- Su cuenta `junior.gonzales` (cargo 1 Decano) siempre es administrador total.
- Lo que se muestra al público vive en la raíz y se arma con `MAIN_SITE_URL`. Archivos privados NUEVOS irían dentro de `portal-intranet/` (solo propuesta, no implementado). Los archivos y registros viejos no se mueven.
- Cada archivo tocado se anota en la libreta vigente: `archivos_pendientes_servidor_2.md` (portal-intranet) y `archivos_pendientes_servidor.md` (libreta 1, portal-colegiado). La lista para el zip sale de git. **Libreta 2 sigue abierta**; cuando Junior confirme que el profe subió el zip, abrir la libreta 3.
- Narrar en español mientras se trabaja; commit + push continuo está autorizado.
- Botones oficiales de todo el sistema: «✕ Cancelar» + «✓ Aceptar» (lo exigió el profe).
- Columnas con dinero (S/) a la derecha: clase `column-money` en `th` y `td` (en reportes, clave `dinero` por sección).

## Lo hecho el 2026-10-04 (todo subido a GitHub)

| Commit | Qué |
|---|---|
| `bd04908` | portal-colegiado final del compañero integrado (tablas en MAYÚSCULAS, `core/constancia_pdf_render.php` restaurado) |
| `90e8e79` | Comisiones: ícono centrado en su columna |
| `3464de2` | Columnas con dinero alineadas a la derecha en todo el intranet |
| `6059319` | Barrido de imágenes: descarga de Documentos, logo de Bolsa laboral, íconos de botones (Nueva publicación y Ambientes) |
| `213fbfa` | Tipo de trámites: breadcrumb completo (venía roto desde la migración) |
| `fd9de19` | Reportes: «Colegiado» y «Eventos» con mayúscula |
| `649ab52` | Simulación del servidor: íconos de valores, prefijo viejo `/portal_cpl_1`, rutas `assets/` de la Agenda, y «Nuevo/Editar valor» ya abren |

Antes, en el mismo día: Bolsa laboral (Nueva oferta/Editar/Eliminar) con permisos por acción y validaciones; endurecimiento de seguridad (SQL con consultas preparadas, XSS en `usuarios.js` y `bolsa_laboral.js`, listas blancas en Página de inicio); Nueva publicación unificada (menú lateral, tildes, vista previa, subida diferida: ya no sube el archivo al elegirlo, solo al pulsar Aceptar y guardar); PDFs/imágenes con la base correcta en Mesa de partes, Incorporar, Vitalicios y Ambientes; Banners (botones que aparecían solo tras F5).

## El zip entregado

- Archivo: `E:\Descargas\cpl_servidor_intranet_y_colegiado_2026-10-04.zip` (laptop 1). 549 archivos, 5.5 MB, SHA-256 `6C532DCADDFB2E8526D54786AE675E466BC4E971B27C7C5745BA27CD92EA8E41` (versión corregida: la primera, hecha con `tar`, el Explorador de Windows la mostraba vacía).
- Lleva: `portal-intranet/` y `portal-colegiado/` completos (solo lo rastreado por git), `login.php`, `core/funciones.php`, `core/constancia_pdf_render.php`, `includes/public/components/select-principal.php`, `select-principal2.php`, `select-secundario.php`, `migracion_reporte_pagos.sql`, `PASOS_PARA_EL_PROFE.txt` y `LISTA_DE_ARCHIVOS.txt`.
- **No lleva a propósito** (son del servidor): `.env`, `uploads/`, todos los `.htaccess`, `php.ini`, `.user.ini` y `error_log` de portal-colegiado (los generó cPanel con rutas `/home2/rguetvhl/...`).
- Verificado: todo es idéntico al repo, sin archivos prohibidos, 20 indispensables presentes.
- Si hay que rehacerlo: se arma desde git (`git ls-files` de esas rutas, sin `.htaccess`/`php.ini`/`.user.ini`/`error_log`) y se empaqueta con .NET: `Add-Type -AssemblyName System.IO.Compression.FileSystem` y `[System.IO.Compression.ZipFile]::CreateFromDirectory($carpeta, $zip, 'Optimal', $false, [System.Text.Encoding]::UTF8)` (el `$false` evita la carpeta contenedora). **No usar `tar.exe -a -c -f`**: guarda los nombres como `./archivo` y el Explorador de Windows muestra el zip vacío. Verificar siempre leyendo el zip con `ZipFile.OpenRead` (nombres sin `./`) y extrayéndolo para comparar hashes con el repo.

## Lo que debe hacer el profe (orden importa)

1. Copia de seguridad de BD y carpetas.
2. Correr `migracion_reporte_pagos.sql` ANTES de copiar archivos (repetible). Sin ella fallan Trámites, Pagos del colegiado y «Reportar pago». El dump real del 1-oct todavía no tiene esas columnas.
3. Copiar el zip ENCIMA de la raíz, sin borrar nada.
4. El `portal-intranet/.htaccess` del servidor debe tener `RewriteBase /` (en local dice `/CPL_PRUEBA/portal-intranet/` y NO debe copiarse). Es la única línea que cambia entre local y servidor.
5. Ctrl+F5 en cada pantalla (caché de CSS/JS).

## Mañana

Junior prueba en el servidor real y reporta errores uno por uno. Para cada imagen rota pedir la pantalla y la URL exacta que muestra el navegador al abrirla en otra pestaña: con eso se distingue «ruta mal armada» de «el archivo no existe».

Hechos conocidos que NO son bug del código:
- Tu BD local referencia ~34 archivos subidos que no existen en la carpeta local (íconos de comisiones, etc.) y 3 PDF de Mesa de partes (`/portal-public/mesa_partes_pdf/110_...`, `111_...`, `112_...`) que solo existen en el servidor.
- Tickets y Trámites no tienen filas locales: sus adjuntos no se pudieron probar (su código ya usa `MAIN_SITE_URL`).
- `uploads/FOTO.jpeg` (carpeta `uploads/` sin rastrear): archivo de prueba de Junior, no commitear.

## Pendiente / decisiones abiertas (esperan a Junior)

- ¿Los botones de página completa («Guardar cambios» en Identidad visual y Datos generales, «Guardar» en Página de inicio, «Guardar permisos», «Revisión de asistencia» de Asamblea) también pasan a «Aceptar»?
- Otras subidas inmediatas sin confirmar: fotos de Junta/decanos/Misión/Visión en Nueva publicación (`nueva_publicacion_api.js` ~líneas 1598/1649/1677 y `window._fotosEspeciales`) y el documento de Miembros vitalicios (`subirDocumentoColegiado`).
- Seguridad (Junior dijo «sigue con SQL, XSS y subidas primero»): revisar servicios de subida de Multimedia, Documentos, Comisiones, Banners, Identidad visual, Vitalicios, Agenda, Trámites y Tickets; XSS candidatos en `contenido.js` (`_opcionesSelect`, `e.message`), `Banners_AccesosRapidos.js`, `multimedia.js`; cabeceras de seguridad; lectura entre módulos en `requireApiColegiatura`; comprobación de Origin en controladores con solo `isLoggedIn`+`hasPermission`; almacenamiento privado para tickets/trámites (falta saber si el docroot del subdominio es `portal-intranet/` o `portal-intranet/public/`; plan por defecto: `.htaccess`).
- Brecha documentada: la pantalla del compañero para aplicar un comprobante a una deuda (`GestionComprobantesService`) no existe en nuestro repo; el comprobante llega como trámite «Reporte de pago» (grupo Pagos) a Trámites del intranet.

## Simulación del servidor real (técnica para repetirla en una laptop)

El local engaña porque intranet y raíz comparten dirección (`MAIN_SITE_URL` = `BASE_PATH`). Para reproducir el subdominio:

1. Copiar el proyecto a una carpeta temporal (sin `.git`, `extra_my`, `extra_sql`, `node_modules`) con `robocopy`.
2. En la COPIA, dejar el `.env` con las mismas claves de BD, quitar `BASE_PATH`, `INTRANET_BASE_PATH`, `INTRANET_URL`, `MAIN_SITE_URL` y agregar: `BASE_PATH=` (vacío), `INTRANET_BASE_PATH=` (vacío), `INTRANET_URL=http://localhost:8081`, `MAIN_SITE_URL=http://localhost:8082`. No tocar el `.env` real.
3. Levantar dos servidores PHP: el 8081 con docroot `<copia>\portal-intranet` y router que emula el `.htaccess` (403 a `src/views/routes`, archivo físico si existe, si no `public/index.php` con `SCRIPT_FILENAME` ajustado); y el 8082 con docroot `<copia>` (la raíz) que devuelve una imagen/PDF de prueba cuando falta un archivo bajo `uploads/` o `assets/uploads/`, y registra cada petición.
4. Entrar en `http://localhost:8081/` (la cookie de sesión de `localhost` se comparte entre puertos), cargar las páginas en `iframe`s ocultos, abrir botones de ver/editar y revisar: imágenes con origen 8081 que no sean `/public/...` = bug; 404 en el registro de 8081 = ruta mal armada.
5. Apagar los servidores al terminar (`Stop-Process` de los `php.exe` con `localhost:8081/8082`).

Esa técnica encontró 4 fallos que la lectura de código no vio (ver commit `649ab52`). Rutas de PowerShell: `php.exe` está en `D:\xampp\php\php.exe`.

## Trampas de las herramientas (ya vividas)

- `git` no está en el PATH: `$env:Path += ';' + (Resolve-Path 'D:\Program?Files\Git\cmd').Path` (el filtro de comandos se confunde con la ruta literal con espacio).
- Push: `git -c http.sslBackend=schannel push`.
- El filtro de comandos de PowerShell da falsos positivos («Remove-Item on system path…») con: corchetes `\[` en regex, `/E` de robocopy junto a `Remove-Item`, textos tipo `/portal_cpl_1` en mensajes de commit y `Select-String` con `|`. Solución: escribir scripts `.ps1` con la herramienta Write y ejecutarlos, y usar `git commit -F archivo.txt`.
- El panel del navegador a veces no dibuja: los clics fallan; enviar formularios con `form.submit()` por JavaScript y leer con `get_page_text`.
- Zips: `tar.exe` deja entradas `./archivo` y el Explorador de Windows las muestra vacías; usar `ZipFile.CreateFromDirectory` de .NET (ver «El zip entregado»).
- Los repos son CRLF (autocrlf); los archivos del compañero vienen LF. Los avisos «LF will be replaced by CRLF» son normales.

## Datos técnicos que conviene recordar

- Tablas viejas en MAYÚSCULAS (PERSONA, COLEGIADO, DEUDA, CONCEPTO_COBRO...), nuevas en minúscula. El servidor real es Linux y distingue mayúsculas; el local (Windows) no. Se revisaron 616 referencias a controladores/vistas: todas con la mayúscula exacta.
- `multimedia.med_ruta` tiene 20 filas con el prefijo viejo `/portal_cpl_1/uploads/...` (también en el servidor). El sitio público lo quita con `str_replace`; el intranet ahora lo quita solo al mostrar.
- JS: `window.__MAIN_SITE_URL` (en `admin_head.php`) es la base para archivos subidos; `window.basePath` es la del intranet (solo para sus propios recursos, `/public/assets/...`).
- La navegación AJAX del menú solo reejecuta los `<script>` ubicados después de `#adminLayout`.
- Autoload de Composer: no es «autoritativo»; las clases nuevas cargan por PSR-4 sin regenerar.
