# Evidencias de ejecución

Las pruebas automatizadas P01 a P07 y la variación se ejecutaron en el commit **be5098f** con PHP 8.3.36 y MySQL 8.4.3 de Laragon. Las capturas de Edge corresponden a una ejecución previa en una copia aislada con MySQL 8.4.11. Ejecuta `php pruebas/casos.php` para reproducir la batería. La base auxiliar restaura los datos entre escenarios. El reloj se fija al 16/12/2026 a las 18:00 en Lima.

## Datos y resultado

Base inicial de cada fila salvo variación indicada: T-16 de Ana, Centro, en revisión, versión 1. Fondo 100 + venta en efectivo 420 − retiro 80 − devolución 15 = 425 soles. La tarjeta de 245 se informa aparte. Cuatro billetes de 100, uno de 20 y tres monedas de 1 suman 423. El historial contiene inicialmente un envío. El motivo válido es «Faltante al dar vuelto».

| Prueba y requisito | Cuenta, datos y acción | Esperado | Observado en PHP y MySQL |
|---|---|---|---|
| P01 RF01/03/05 | Luis confirma el caso base con motivo. Rosa filtra Centro y 16/12/2026. | Cerrar con −200 céntimos y un control | Cerrado con diferencia, esperado 42500, contado 42300, diferencia −200, un cierre y dos eventos incluyendo un control. |
| P02 RF03 | Luis usa versión inicial con cinco monedas de 1 y confirma sin motivo. | Cuadrado | Diferencia 0, Cuadrado, un cierre y dos eventos. |
| P03 RF03 | Luis confirma el caso base sin motivo. | 409 y sin cambios | 409, En revisión, cero cierres y un evento. Filas iguales a las previas. |
| P04 RF02/03/04 | Dos monedas de 1. Luis intenta cerrar, devuelve por «Recontar monedas». Ana reenvía cinco monedas con los mismos billetes. | Bloquear −300, volver a Abierto y preservar v1 | 409. Tras devolver, Abierto, v1 de 42200 y dos eventos. Tras reenviar, se rechaza aprobar v1 y Luis cierra v2 de 42500. Quedan dos arqueos, un cierre y cuatro eventos. |
| P05 RF03/05 | Luis confirma dos veces el caso base con motivo desde dos pestañas. | Un solo cierre y faltante de 200 | Primera confirmación válida, segundo intento 409. Cerrado, un cierre, dos eventos y un único faltante de 200. |
| P06 RF03 | Elena intenta P01 con el código de Centro desde su cuenta de Terminal. | 403 | 403. En revisión, cero cierres, un evento. Se compararon turnos, arqueos, líneas, cierres, historial y movimientos antes y después, sin cambios. |
| P07 RF03 | Luis confirma el caso base con un trigger de fallo y repite tras retirarlo. | Revertir todo y después cerrar | SQLSTATE 45000. Tras rollback, En revisión, cero cierres, un evento y filas idénticas. Al reintentar, Cerrado, un cierre y dos eventos. |

## Evidencia en el navegador

En Edge, Luis recibió 409 al omitir la explicación. Al incluirla, el POST devolvió 303 seguido de un GET 200. Rosa descargó el CSV. Se compararon automáticamente las celdas HTML con el archivo, incluidos encabezados y totales. En ambos, 2026-12-16, Centro, 1 cerrado, S/ 2,00 de faltantes y S/ 0,00 de sobrantes. El filtro de María para Centro fue rechazado por el servicio. La prueba adicional de sobrante de 100 céntimos produjo 0 de faltantes y 100 de sobrantes.

[Capturas e informe en Word](pruebas/PRUEBAS.docx) y [CSV exportado](pruebas/resumen.csv)

También se abrió T-17 con Omar en una ventana de 390 × 844. Envió un billete de 50. El conteo coincidió con el esperado y la venta con tarjeta quedó fuera del efectivo. Se restauraron los turnos de demostración al finalizar.

## Decisiones verificadas

- **Permiso.** En ServicioCaso::autorizar la fila de permisos debe vincular la cuenta de sesión al valor turnos.tienda y el rol debe ser Jefe de tienda para confirmar. Se descarta al titular. Luis tiene (2,1) y Elena (3,2). Para T-16 la tienda es 1. P01 y P06 muestran la diferencia.
- **Reenvío.** La sugerencia de IA que se verificó fue usar el bloqueo del turno con la clave única del cierre. Se incorporó además la comparación de versión enviada y vigente. P05 confirmó el bloqueo de la segunda pestaña. P04 verificó que una solicitud vieja tampoco aprueba el nuevo conteo aunque el estado vuelva a En revisión.
- **Reversión.** Solo en la base auxiliar, el trigger BEFORE INSERT ON historial emite SIGNAL SQLSTATE '45000' después de insertar el cierre y actualizar el turno. RepositorioPDO::transaccion captura Throwable y ejecuta rollBack con la conexión de ambas escrituras. La prueba inspecciona la excepción directamente. La API traduce esa excepción a 500. Al quitar el trigger, la misma operación funciona.
- **Variación.** Se anticipó que 42350 − 42500 = −150 se admitiría con motivo, mientras 42349 − 42500 = −151 exigiría devolución. Con límite 150, el primero cerró y el segundo quedó En revisión con cero cierres. Para cambiar los datos se pueden modificar los argumentos de iniciar en pruebas/casos.php.
- **Consulta independiente.** Después de P01, php -d extension=mysqli pruebas/consulta.php T-16 mostró contado 42300, esperado 42500, diferencia −200 y controles 1. Después de restaurar, mostró En revisión y controles 0.
