## Why

El sistema de punto de venta registra facturas (`head_fact`/`detalle`) pero no tiene control de caja: no se puede saber cuánto dinero físico hay por turno, quién cobró cada venta, ni auditar ingresos y egresos (retiros, depósitos, gastos). Sin apertura/cierre de caja ni identificación de cajeros, los reportes de ventas no atribuyen montos a personas ni a sesiones de trabajo, lo que impide el arqueo y la rendición de cuentas diaria.

## What Changes

- Alta y gestión de cajeros con nombre y PIN (login simple al iniciar operación en caja).
- Apertura de caja registrando el cajero responsable y el fondo inicial; cada apertura→cierre constituye un **turno** (sesión de caja).
- Registro de movimientos de caja: ingresos (fondo inicial, ventas en efectivo, otros ingresos), egresos (retiros parciales, gastos) y su historial por turno.
- Cierre de caja con arqueo: conteo físico por denominaciones, cálculo de esperado vs. contado, y diferencia (sobrante/faltante) guardada con el cierre.
- Atribución de cada factura emitida al cajero y al turno (sesión de caja) abiertos en ese momento.
- Reporte de ventas por cajero y por turno (rango de fechas): totales, cantidad de facturas, efectivo/otros medios y comparativa entre cajeros.
- Integración en el menú principal (`menu.html`) con las nuevas pantallas del módulo.

## Capabilities

### New Capabilities

- `cash-register`: Apertura y cierre de caja, sesión (turno), movimientos de caja (ingresos, egresos, retiros) y arqueo con diferencias.
- `cashiers`: Gestión de cajeros (alta, edición, baja lógica) e identificación con PIN al operar; asignación del cajero a la sesión de caja.
- `sales-reports`: Reportes de ventas por cajero y por turno en un rango de fechas, con atribución de facturas al cajero y turno activos.

### Modified Capabilities

<!-- Sin capacidades existentes en openspec/specs/; la atribución de facturas se especifica dentro de las capacidades nuevas. -->

## Impact

- **Base de datos (`pv`)**: nuevas tablas `cajeros`, `cajas_aperturas` (turnos/sesiones), `caja_movimientos`; columnas nuevas en `head_fact` (cajero y turno) o tabla puente de atribución.
- **Código nuevo**: endpoints PHP (API JSON estilo `guardar_factura.php`/`reporte_ventas.php`) y páginas HTML para apertura/cierre/movimientos/arqueo, gestión de cajeros y reportes; posible `login`/selección de cajero con PIN.
- **Código existente modificado**: `guardar_factura.php` (registrar cajero y turno en cada factura), `menu.html` (nuevos accesos), `reporte_ventas.php` puede extenderse o convivir con los nuevos reportes.
- **Sin cambios** en esquema tributario SIFEN, cálculo de IVA ni lógica de créditos (`libreta`).
- **Dependencias**: solo PHP + MySQL (mysqli) y frontend HTML/JS/CSS existente; sin nuevas librerías.
