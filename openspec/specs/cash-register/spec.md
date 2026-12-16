# cash-register Specification

## Purpose

Control de la sesión de caja del punto de venta: apertura, turno (sesión), movimientos de dinero (ingresos, egresos, retiros), arqueo y cierre con diferencia entre esperado y contado.

## Requirements

### Requirement: Apertura de caja con cajero y fondo inicial

El sistema SHALL permitir abrir una sesión de caja (turno) registrando el cajero responsable y el fondo inicial en guaraníes, y MUST rechazar la apertura si ya existe una sesión abierta para esa caja.

#### Scenario: Apertura exitosa

- **WHEN** un cajero activo identificado con PIN solicita abrir caja con un fondo inicial mayor o igual a cero
- **THEN** el sistema crea la sesión con fecha/hora de apertura, cajero y fondo inicial, y la sesión queda en estado abierta

#### Scenario: Apertura con sesión ya abierta

- **WHEN** se solicita abrir caja existiendo una sesión abierta
- **THEN** el sistema rechaza la operación e informa que ya hay una sesión abierta, sin crear una nueva

#### Scenario: Apertura con fondo inicial inválido

- **WHEN** se solicita abrir caja con fondo inicial negativo o no numérico
- **THEN** el sistema rechaza la operación e informa el error

### Requirement: El turno es la sesión de caja

Cada apertura→cierre de caja MUST constituir un turno identificable; el sistema MUST impedir registrar ventas cuando no hay turno abierto.

#### Scenario: Venta sin turno abierto

- **WHEN** se intenta emitir una factura y no hay sesión de caja abierta
- **THEN** el sistema rechaza la factura e informa que debe abrirse caja primero

#### Scenario: Cierre finaliza el turno

- **WHEN** se confirma el cierre de la sesión
- **THEN** la sesión queda cerrada con su fecha/hora de cierre y deja de estar disponible para nuevas ventas o movimientos

### Requirement: Registro de movimientos de caja

El sistema SHALL registrar cada movimiento de dinero de la sesión con tipo (ingreso o egreso), monto en guaraníes, concepto, fecha/hora y referencia al turno; los retiros y gastos MUST descontarse del esperado en caja y los ingresos manuales MUST sumarse.

#### Scenario: Registrar un retiro

- **WHEN** el cajero registra un retiro de efectivo con monto y concepto durante un turno abierto
- **THEN** el sistema guarda el movimiento como egreso vinculado al turno y el historial del turno lo muestra

#### Scenario: Registrar un ingreso manual

- **WHEN** el cajero registra un ingreso (por ejemplo, depósito) con monto y concepto
- **THEN** el sistema guarda el movimiento como ingreso vinculado al turno

#### Scenario: Movimiento con monto inválido

- **WHEN** se intenta registrar un movimiento con monto menor o igual a cero o sin concepto
- **THEN** el sistema rechaza el registro e informa el error

#### Scenario: Movimiento en sesión cerrada

- **WHEN** se intenta registrar un movimiento sobre una sesión ya cerrada
- **THEN** el sistema rechaza la operación

### Requirement: Cierre con arqueo de caja

El sistema SHALL permitir cerrar la sesión únicamente mediante un arqueo que compare el efectivo esperado (fondo inicial + ingresos del turno + ventas en efectivo − egresos del turno) con el efectivo contado, y MUST persistir ambos montos y la diferencia (sobrante o faltante) al cerrar.

#### Scenario: Cierre con arqueo cuadrado

- **WHEN** el cajero ingresa el conteo físico y el contado coincide con el esperado
- **THEN** el sistema cierra la sesión con diferencia cero

#### Scenario: Cierre con faltante

- **WHEN** el contado es menor que el esperado
- **THEN** el sistema cierra la sesión registrando la diferencia negativa como faltante

#### Scenario: Cierre con sobrante

- **WHEN** el contado es mayor que el esperado
- **THEN** el sistema cierra la sesión registrando la diferencia positiva como sobrante

#### Scenario: Cierre sin arqueo

- **WHEN** se intenta cerrar la sesión sin haber registrado el conteo del arqueo
- **THEN** el sistema rechaza el cierre

### Requirement: Atribución de facturas al cajero y al turno

Al emitir una factura, el sistema MUST asociarla al cajero y a la sesión (turno) abiertos en ese momento; la atribución MUST quedar guardada de forma permanente para su consulta en reportes.

#### Scenario: Factura emitida durante un turno

- **WHEN** se emite una factura con una sesión abierta y un cajero asignado
- **THEN** la factura queda registrada con el cajero y el turno correspondientes

#### Scenario: Facturas históricas sin atribución

- **WHEN** se consultan facturas emitidas antes de existir el módulo
- **THEN** el sistema las muestra como sin cajero y sin turno, sin impedir su consulta
