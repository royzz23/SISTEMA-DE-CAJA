# Clases y modelo persistente

```mermaid
classDiagram
 class Controlador {
   +atender()
 }
 class ServicioCaso {
   +operar()
   +detalle()
   +resumen()
   -autorizar()
   -calcular()
 }
 class RepositorioCaso {
  <<interface>>
  +filas()
  +ejecutar()
  +transaccion()
 }
 class ReporteCaso {
  <<abstract>>
  +render()
  #tabla()
 }
 Controlador --> ServicioCaso
 Controlador --> ReporteCaso
 Controlador --> RepositorioCaso
 ServicioCaso --> RepositorioCaso
 RepositorioCaso <|.. RepositorioPDO
 ReporteCaso <|-- ReporteVista
 ReporteCaso <|-- ReporteCsv
 RepositorioPDO --> PDO
```

El repositorio devuelve filas asociativas. Las entidades corresponden a tablas InnoDB.

```mermaid
erDiagram
 cuentas ||--o{ permisos : recibe
 tiendas ||--o{ permisos : asigna
 permisos ||--o{ turnos : cajero
 turnos ||--o{ movimientos : registra
 turnos ||--o{ arqueos : conserva
 arqueos ||--o{ lineas : desglosa
 arqueos ||--o{ historial : documenta
 cuentas ||--o{ historial : actua
 turnos ||--o| cierres : admite
 arqueos ||--o| cierres : respalda
 cuentas ||--o{ cierres : autoriza
```

Cada movimiento incorpora su comprobante. La clave es (serie, numero). Las cantidades cero se omiten. El cierre referencia el desglose mediante (turno, version).
