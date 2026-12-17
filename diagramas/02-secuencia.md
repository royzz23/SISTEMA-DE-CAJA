# CU03 · Confirmación

```mermaid
sequenceDiagram
 participant N as React
 participant C as Controlador
 participant S as ServicioCaso
 participant R as RepositorioPDO
 participant M as MySQL
 N->>C: POST código, versión, motivo y token
 C->>S: operar con ID de sesión
 S->>R: autorizar
 R->>M: JOIN turno y permisos
 break Rol o tienda incorrectos
 S-->>C: Fallo
 C-->>N: 403
 end
 S->>R: transaccion
 R->>M: BEGIN
 S->>R: autorizar y calcular con bloqueo
 R->>M: SELECT FOR UPDATE de turno, movimientos, arqueos y líneas
 break Estado, versión, importe o motivo inválido
 R->>M: ROLLBACK
 C-->>N: 409
 end
 alt Diferencia cero
 S->>R: guardar Cuadrado
 else Diferencia admitida con motivo
 S->>R: guardar Cerrado con diferencia
 end
 R->>M: INSERT cierres, UPDATE turnos, INSERT historial
 alt Falla una escritura
 R->>M: ROLLBACK
 C-->>N: 500
 else Todas correctas
 R->>M: COMMIT
 C-->>N: 303
 N->>C: GET detalle
 C-->>N: 200 JSON
 end
```
