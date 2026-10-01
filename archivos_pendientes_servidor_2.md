# Archivos pendientes de pasar al servidor del profe — LIBRETA 2

Local de trabajo: D:\CPL_PRUEBA (Apache sirve el clon D:\xampp\htdocs\CPL_PRUEBA)

La libreta 1 (`archivos_pendientes_servidor.md`) ya está corriendo en el servidor.
Esta libreta 2 recoge solo las modificaciones hechas DESPUÉS, con su ruta relativa
a la raíz del proyecto. Si un archivo ya está en la lista y se vuelve a tocar, NO se
duplica la entrada. Cuando Junior confirme que ya pasó un archivo, se tacha o se quita.

## Pendientes

- [ ] portal-intranet/public/assets/js/portalWeb/contenido/agenda.js (Agenda: (1) el botón "anterior" del calendario estaba bloqueado en el mes actual; ahora permite retroceder para consultar meses pasados. (2) en la vista Lista, al hacer clic en la imagen/adjunto daba 404 porque la URL usaba la base del intranet; ahora los archivos de uploads/ se piden a MAIN_SITE_URL (3) la foto del ambiente (Auditorio, etc.) y la miniatura del adjunto en el formulario de editar tampoco cargaban por lo mismo; ahora también usan MAIN_SITE_URL. Requiere MAIN_SITE_URL en el .env del servidor (ya puesto). Solo JS, sin cambios de BD; tras subirlo puede hacer falta Ctrl+F5 por la caché)
