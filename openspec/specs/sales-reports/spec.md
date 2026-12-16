# sales-reports Specification

## Purpose

Reportar las ventas del punto de vista de caja: totales por cajero y por turno (sesión de caja) en un rango de fechas, para rendición de cuentas y auditoría.

## Requirements

### Requirement: Reporte de ventas por cajero

El sistema SHALL generar un reporte de ventas por cajero para un rango de fechas (fecha inicial y final, por defecto el día actual) que incluya, por cada cajero: total facturado, cantidad de facturas, total cobrado en efectivo y total de otras formas de pago; MUST permitir ordenar por total facturado de mayor a menor.

#### Scenario: Rango con varias fechas

- **WHEN** se consulta el reporte por cajero entre dos fechas con ventas registradas
- **THEN** el sistema muestra una fila por cajero con los totales agregados del rango y el total general al pie

#### Scenario: Rango sin ventas

- **WHEN** se consulta un rango de fechas sin facturas atribuidas
- **THEN** el sistema muestra el reporte vacío con totales en cero, sin error

#### Scenario: Facturas sin cajero

- **WHEN** el rango incluye facturas emitidas antes del módulo o sin cajero atribuido
- **THEN** el sistema las agrupa en una fila identificada como sin cajero

### Requirement: Reporte de ventas por turno

El sistema SHALL generar un reporte de ventas por turno (sesión de caja) para un rango de fechas que incluya, por turno: cajero, fecha/hora de apertura y cierre, fondo inicial, ventas totales, retiros y egresos, efectivo esperado, efectivo contado y diferencia del arqueo; los turnos aún abiertos MUST mostrarse con estado abierto y sin datos de cierre.

#### Scenario: Turno cerrado en el rango

- **WHEN** se consulta el reporte por turno e incluye una sesión ya cerrada con arqueo
- **THEN** el sistema muestra todos los montos del turno incluyendo esperado, contado y diferencia

#### Scenario: Turno abierto en el rango

- **WHEN** el rango incluye una sesión aún abierta
- **THEN** el sistema muestra la sesión con estado abierto, sus ventas hasta el momento y sin montos de arqueo

#### Scenario: Turno sin ventas

- **WHEN** un turno del rango no registró facturas
- **THEN** el sistema lo lista con ventas en cero

### Requirement: Atribución de facturas al reporte

Los reportes MUST basarse en la atribución permanente de cada factura al cajero y al turno al momento de su emisión; cambios posteriores (por ejemplo, baja de un cajero) MUST afectar únicamente la selección futura, no el histórico reportado.

#### Scenario: Cajero dado de baja después de vender

- **WHEN** un cajero con ventas previas es marcado inactivo y se consulta un rango que incluye esas ventas
- **THEN** el reporte muestra igualmente sus ventas históricas con su nombre
