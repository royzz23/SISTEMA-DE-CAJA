# Casos de uso

```mermaid
flowchart LR
 A[Cajero] --> V([CU01 Consultar turno])
 A --> E([CU02 Enviar arqueo])
 J[Jefe de tienda] --> V
 J --> C([CU03 Confirmar cierre])
 J --> D([CU04 Devolver conteo])
 R[Auditoría] --> S([CU05 Consultar resumen])
 R --> X([CU07 Exportar CSV])
 X -. extiende .-> S
 E -. incluye .-> P([CU06 Validar rol y tienda])
 C -. incluye .-> P
 D -. incluye .-> P
 V -. incluye .-> P
 S -. incluye .-> P
 C --> Q{Diferencia}
 Q -->|Cero| Z[Cuadrado]
 Q -->|Dentro del límite y con motivo| F[Cerrado con diferencia]
 Q -->|Excesiva o sin motivo requerido| B[409 sin cierre]
```

El cajero opera su propio turno. El jefe debe ser otra persona de la misma tienda. El procedimiento resumen aplica el ámbito de auditoría en ambos formatos.
