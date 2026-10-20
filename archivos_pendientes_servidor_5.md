# Archivos pendientes de pasar al servidor del profe — LIBRETA 5 (versión 3)

Proyecto: D:\CPL_PRUEBA (repositorio; de aquí salen los zips). La copia D:\xampp\htdocs\CPL_PRUEBA es solo el espejo que sirve Apache en la laptop.

Las libretas 1 a 4 ya están corriendo en el servidor: la 4 se cerró el 2026-10-19 y con ella quedó funcionando la **versión 2** del sistema.
Esta libreta 5 recoge las **correcciones de la versión 3**, con su ruta relativa a la raíz del proyecto. Si un archivo ya figura en la lista y se
vuelve a tocar, NO se duplica la entrada. Cuando Junior confirme que ya lo pasó, se marca `[x]`.

Recordatorios para armar el zip del profe:
- Salir siempre de `D:\CPL_PRUEBA` (no de `xampp\htdocs`, que va un paso atrás y trae el `.htaccess` local).
- El `.htaccess` del servidor lleva `RewriteBase /`; el de local `RewriteBase /CPL_PRUEBA/portal-intranet/`.
- No incluir `.env` ni `uploads/`.
- El PHP del intranet en el servidor NO tiene `mbstring`: probar el código nuevo con `php -n` y cargar `mbstring_fallback.php` en todo archivo que se abra directo.
- Los zips se dejan en `C:\Users\yzgon\Downloads` (Junior los borra cuando ya los subió).

## Pendientes

### 2026-10-19 · Trámites: «Tipo de trámite» centrado como «Estado»
- El profe observó que la etiqueta del tipo de trámite (p. ej. «Colegiatura») se veía mal centrada. La regla genérica de la celda convertía la etiqueta en un bloque del ancho de la columna; ahora es una píldora que se ajusta a su texto, centrada en horizontal y vertical como la de «Estado» (el texto largo se sigue cortando con puntos suspensivos). Medido: misma altura (28 px) y centro igual al de la celda.
- [ ] portal-intranet/public/assets/css/administracion/tramites_admin.css
