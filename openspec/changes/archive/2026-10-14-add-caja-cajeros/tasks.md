## 1. Base de datos

- [x] 1.1 Crear script idempotente `setup_caja.php`: tablas `cajeros`, `cajas_aperturas`, `caja_movimientos` (CREATE TABLE IF NOT EXISTS, patrón `setup_db.php`)
- [x] 1.2 Agregar en el mismo script las columnas `CAJERO` e `IDTURNO` (INT NULL) a `head_fact` con verificación previa en INFORMATION_SCHEMA
- [x] 1.3 Ejecutar `setup_caja.php` y verificar estructura e integridad de las tablas nuevas

## 2. Gestión de cajeros

- [x] 2.1 Crear `cajeros_api.php` con acciones listar/crear/editar/baja lógica, PIN hasheado con password_hash y validaciones (nombre no vacío, PIN de 4-6 dígitos), sin exponer PIN en respuestas
- [x] 2.2 Crear pantalla `cajeros.html` (CRUD de cajeros, estado activo/inactivo, estilo DESIGN.md/Inter) y enlazarla desde `menu.html`
- [x] 2.3 Verificar altas, ediciones, bajas lógicas y rechazo de PIN inválido según spec `cashiers`

## 3. Apertura y cierre de caja

- [x] 3.1 Agregar a `caja_api.php` las acciones identificar (PIN → sesión PHP con cajero_id), abrir sesión (fondo inicial ≥ 0, sesión única ABIERTA por cajero y por caja, en transacción) y consultar estado
- [x] 3.2 Crear pantalla `caja.html` de apertura: selección de cajero activo + PIN + fondo inicial, con errores de PIN incorrecto, cajero inactivo y sesión ya abierta
- [x] 3.3 Agregar acción de cierre con arqueo: cálculo de esperado (fondo + ingresos manuales + ventas contado − egresos), validación de contado obligatorio, persistencia de esperado/contado/diferencia y cierre en transacción
- [x] 3.4 Verificar en `caja.html` el cierre con arqueo cuadrado, faltante y sobrante, y el rechazo de cierre sin arqueo según spec `cash-register`

## 4. Movimientos de caja

- [x] 4.1 Agregar a `caja_api.php` el registro de movimientos (INGRESO/EGRESO con monto > 0 y concepto obligatorio, solo en sesión ABIERTA) y el historial por turno
- [x] 4.2 Agregar en `caja.html` el formulario y la lista de movimientos del turno (retiros como EGRESO, ingresos manuales), con validaciones de monto y concepto

## 5. Atribución de facturas

- [x] 5.1 Modificar `guardar_factura.php`: exigir sesión PHP de cajero y turno ABIERTA, registrar CAJERO e IDTURNO en el INSERT de `head_fact` dentro de la transacción, rechazando con el formato JSON de error actual si no hay turno
- [x] 5.2 Verificar que una venta sin turno abierto se rechaza y que una venta durante turno queda atribuida correctamente

## 6. Reportes por cajero y por turno

- [x] 6.1 Crear `caja_reportes.php` con acción `por_cajero` (rango de fechas por defecto hoy, totales/facturas/efectivo/otros, orden por total desc, fila "Sin cajero" para NULL)
- [x] 6.2 Agregar acción `por_turno` (cajero, apertura/cierre, fondo, ventas, egresos, esperado/contado/diferencia; turnos ABIERTOS sin montos de arqueo)
- [x] 6.3 Crear pantalla `reportes_caja.html` con selector de rango y pestañas por cajero / por turno, montos en Gs. con formato de DESIGN.md
- [x] 6.4 Verificar los escenarios de specs `sales-reports`: rango multi-fecha, rango vacío, facturas sin cajero, turno abierto/cerrado/sin ventas y cajero inactivo con historial

## 7. Integración y validación final

- [x] 7.1 Agregar accesos del módulo (cajeros, caja, reportes de caja) en `menu.html`
- [x] 7.2 Flujo end-to-end: alta de cajero → identificación con PIN → apertura → venta atribuida → retiro → arqueo/cierre → reportes por cajero y por turno
- [x] 7.3 Confirmar que facturas históricas siguen consultables y aparecen como sin cajero/sin turno, sin regresiones en `reporte_ventas.php` ni facturación SIFEN
