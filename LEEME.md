# Caja Clara · Actividad 05, caso 01

Aplicación de demostración para un minimercado. Backend en PHP con PDO y MySQL, interfaz React compilada en public/. La única carpeta que se debe exponer por HTTP es public/.

## Datos del proyecto

Roy Ordoñez, IESTP Benjamín Franklin, Taller de Programación Web.

En mi equipo guardé el proyecto en `D:\laragon\www\Caso1_Roy_Ordoñez_Caja`. Con Apache y MySQL de Laragon activos y la base instalada, abre [Caja Clara en Laragon](http://localhost/Caso1_Roy_Ordo%C3%B1ez_Caja/public/).

## Instalación

1. Inicia MySQL 8.0.16 o superior. Se probó en MySQL 8.4.11, PHP 8.5.10 y Edge. Usa PHP 8.2 o superior con pdo_mysql y mbstring, Composer 2 y MySQLi para la consulta adicional.
2. Abre una terminal en la carpeta que contiene composer.json. Ejecuta `composer install`.
3. Copia `config/ejemplo.php` a `config/local.php`. Ajusta host, puerto, usuario, clave y base. Usa una base nueva para la simulación. El usuario instalador debe poder crear la base, tablas y procedimientos.
4. Ejecuta `php config/instalar.php` una vez. Se detiene si encuentra tablas. También puedes importar manualmente sql/esquema.sql, sql/datos.sql y sql/resumen.sql en ese orden en una base vacía con utf8mb4.
5. Ejecuta `php -S 127.0.0.1:8176 -t public`. Visita [Caja Clara](http://127.0.0.1:8176/). Detén el servidor con Ctrl+C.

Para trabajar en el frontend, instala Node.js 22 o 24, ejecuta `npm ci`, edita vistas/ y ejecuta `npm run build`. El ZIP ya contiene la compilación. Tras crear clases PHP nuevas ejecuta `composer dump-autoload`.

## Acceso local

La contraseña de todas las cuentas ficticias es **Caja2026!**. Los botones de demostración completan los datos. Usa estas cuentas únicamente en un entorno privado de práctica.

| Usuario | Función | Tienda |
|---|---|---|
| ana | Cajera de T-16 | Centro |
| luis | Jefe | Centro |
| elena | Jefa | Terminal |
| omar | Cajero de T-17 | Terminal |
| rosa | Auditoría | Ambas |
| maria | Auditoría | Terminal |

## Recorrido

- Entra como **luis**. Revisa T-16, sus comprobantes y el arqueo. Escribe «Faltante al dar vuelto» y confirma. El resultado debe ser Cerrado con diferencia. En Historial verás quién lo autorizó.
- Cierra sesión con el icono superior derecho. Como **rosa**, selecciona Centro y el 16/12/2026. Descarga el CSV. El día corresponde a la fecha del turno. El reporte separa faltantes y sobrantes, con importes positivos, y cuenta solo turnos cerrados.
- Para probar la devolución en T-16 parte de datos nuevos y, antes de confirmar, escribe un motivo y pulsa Devolver conteo. Entra como **ana**, registra cuatro billetes de 100, uno de 20 y cinco monedas de 1. Envía y vuelve como Luis para cerrar sin motivo. Arqueos conserva ambas versiones.
- En Terminal puedes empezar directamente como **omar**. Una tarjeta de S/ 30 no altera el fondo de S/ 50. Envía un billete de 50 y revisa como **elena**.

## Comprobaciones

Ejecuta `php pruebas/casos.php` con permiso para crear y eliminar una base auxiliar y crear triggers. El script crea una base aleatoria, restaura datos entre escenarios y elimina solo esa base al terminar. Fija el reloj al 16/12/2026 a las 18:00 en Lima. No modifica la base de la aplicación.

Ejecuta `php pruebas/consulta.php T-16` para consultar la base configurada con MySQLi en modo de solo lectura. Si usas Windows y mysqli está disponible pero desactivado, prueba `php -d extension=mysqli pruebas/consulta.php T-16`.

Para la variación cambia limite a 150 en config/local.php. Con S/ 423,50 faltan exactamente 150 céntimos y se acepta con motivo. Con S/ 423,49 faltan 151 y hay que devolver. Las monedas de 1 y 5 céntimos se incluyen para la simulación. Para volver a la regla inicial usa 200.

## Diseño

- public/api.php abre la sesión y traduce errores a HTTP. Controlador obtiene la identidad de sesión y verifica el token CSRF. GET consulta y POST modifica. Un POST correcto redirige con 303.
- ServicioCaso autoriza por cuenta, rol, tienda y titular. Relee dentro de la transacción. RepositorioPDO utiliza la misma conexión, sentencias preparadas y rollback ante excepciones.
- El servidor recalcula los totales en enteros. Un comprobante solo puede respaldar un movimiento por la clave (serie, numero). Un turno admite cero o un cierre por la clave primaria cierres.turno. Cada versión del arqueo tiene su propio desglose, vinculado al cierre por clave foránea.
- La fila del turno se bloquea con FOR UPDATE. Un reenvío encuentra el turno cerrado o una versión distinta y termina con 409. El índice único del historial impide duplicar la acción de una versión.
- El procedimiento resumen une cierres con los permisos del auditor. ReporteVista y ReporteCsv comparten filas, totales y formato decimal. React muestra la tabla HTML escapada por PHP.

Consulta evidencias.md y los tres archivos Mermaid de diagramas/.

