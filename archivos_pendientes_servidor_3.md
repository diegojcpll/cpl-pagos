# Archivos pendientes de pasar al servidor del profe — LIBRETA 3

Local de trabajo: D:\xampp\htdocs\CPL_PRUEBA (repo y Apache en la laptop 1)

Las libretas 1 y 2 (`archivos_pendientes_servidor.md` y `archivos_pendientes_servidor_2.md`) ya están corriendo
en el servidor (zip del 2026-10-04). Esta libreta 3 recoge solo las modificaciones hechas DESPUÉS, con su ruta
relativa a la raíz del proyecto. Si un archivo ya está en la lista y se vuelve a tocar, NO se duplica la entrada.
Cuando Junior confirme que ya pasó un archivo, se tacha o se quita.

## Pendientes (2026-10-07)

### Imágenes y archivos subidos desde el intranet se veían rotos (Multimedia, Publicaciones, Documentos, Comisiones)

Síntoma reportado en el servidor: al subir una foto en una publicación (p. ej. «CPI Leon XIV.jpg») la miniatura sale rota en Multimedia y al editar la publicación; las fotos subidas antes desde el sistema viejo se ven bien. El archivo SÍ queda guardado en `uploads/multimedia/` de la raíz; lo que estaba mal era la **ruta que se guardaba en la BD**.

Causa: `core/db.php` calculaba `BASE_URL` restando el `DOCUMENT_ROOT` del host a la carpeta del proyecto. En el dominio principal eso da vacío (correcto), pero en `intranet.cpplambayeque.pe` el `DOCUMENT_ROOT` es `portal-intranet/` y el proyecto está un nivel arriba: no resta nada y `BASE_URL` quedaba como la ruta física del disco. Resultado: la BD guardaba `/home2/.../uploads/multimedia/archivo.jpg` en lugar de `/uploads/multimedia/archivo.jpg`. Afectaba lo que usa esa fórmula: Multimedia (y las fotos de publicaciones), Documentos institucionales y Comisiones. Reproducido en una simulación local del subdominio; con el arreglo guarda `/uploads/multimedia/archivo.jpg`, y en el Apache local sigue guardando `/CPL_PRUEBA/uploads/...` como antes.

Arreglo: `BASE_URL` ahora sale de `BASE_PATH` del `.env` (vacío en el servidor), igual en el dominio principal y en el intranet; solo si `BASE_PATH` no estuviera definido usa la fórmula anterior. Orden para el profe: primero subir `core/db.php` (para que lo que se suba desde ahora quede bien) y después correr el SQL (repara lo que ya se subió mal). No hace falta mover ningún archivo físico ni cambiar el `.env`.

- [ ] core/db.php (carpeta `core/` de la RAÍZ del proyecto, no de portal-intranet: solo cambia el bloque que define `BASE_URL`; sin cambios de BD por sí solo)
- [ ] migracion_rutas_subidas_intranet.sql — MIGRACIÓN DE BD, correrla DESPUÉS de subir `core/db.php`. Repetible. Primero muestra cuántas filas tienen la ruta física del disco (consulta de solo lectura); luego deja la ruta desde `/uploads/` en adelante en `multimedia.med_ruta`, `documento_institucional.di_ruta_pdf`, `COMISION.com_icono`, `galeria_decano.gd_foto_ruta`, `junta_directiva_miembro.jdm_foto_ruta`, `VALOR_INSTITUCIONAL.vi_icono` y `publicacion_campo_valor.pcv_valor`; y termina con una verificación que debe dar 0. Solo toca rutas que empiezan por `/home`, `/var`, `/usr`, `/srv`, `/opt`, `/mnt` o `/www` y contienen `/uploads/`; las rutas correctas, las antiguas `/portal_cpl_1/...` y las relativas no se tocan. Probado con datos de ejemplo y contra la BD local (0 filas que reparar, transacción revertida).

Prueba después de subirlo: (1) Multimedia: la miniatura de «CPI Leon XIV.jpg» debe verse; (2) Publicaciones, Editar esa noticia: la tarjeta del archivo adjunto debe mostrar la foto; (3) subir una foto nueva en otra publicación, guardar, y comprobar que se ve en Multimedia. Si después de esto algo sigue sin guardar, anotar el mensaje exacto que muestre la pantalla.
