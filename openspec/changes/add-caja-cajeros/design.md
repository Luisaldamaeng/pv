## Context

El sistema es PHP procedural + MySQL (mysqli, base de datos `pv`) con estructura plana de archivos: endpoints JSON (`guardar_factura.php`, `reporte_ventas.php`) y páginas HTML con JS vanilla. No existen tablas de usuarios ni autenticación; las facturas (`head_fact`) no guardan quién las emitió. El diseño del módulo debe encajar en ese patrón sin introducir frameworks nuevos. Ver proposal.md - Why.

## Goals / Non-Goals

**Goals:**

- Modelar turno = sesión de caja (apertura→cierre), cajeros con PIN y movimientos/arqueo en tablas nuevas de `pv`.
- Atribuir cada factura nueva al cajero y turno abiertos, con fallback para facturas históricas sin atribución.
- Entregar API JSON + páginas HTML consistentes con el estilo existente (Inter, paleta de DESIGN.md, Guaraníes sin decimales).

**Non-Goals:**

- Sistema de usuarios con roles/permisos, recuperación de PIN ni multi-tienda.
- Modificar esquema tributario SIFEN, cálculo de IVA o lógica de crédito (`libreta`).
- Turnos fijos por horario (mañana/tarde/noche): el turno es exclusivamente la sesión de caja.

## Decisionsejecuta

1. **Atribución en `head_fact` vs. tabla puente**: se agregan columnas `CAJERO` e `IDTURNO` (INT NULL) a `head_fact`. *Alternativa*: tabla puente `factura_atribucion` → descartada por complejidad innecesaria: cada factura tiene exactamente un cajero/turno. NULL conserva compatibilidad con facturas históricas (requisito de specs: mostrar "sin cajero").

2. **Tablas nuevas**:
   - `cajeros` (id, nombre, pin_hash, activo).
   - `cajas_aperturas` (id, id_cajero, fondo_inicial, fecha_apertura, fecha_cierre, estado ABIERTA/CERRADA, esperado_cierre, contado_cierre, diferencia) — una fila = un turno.
   - `caja_movimientos` (id, id_apertura, tipo INGRESO/EGRESO, monto, concepto, fecha) — incluye retiros como EGRESO con concepto "Retiro".

3. **PIN hasheado con `password_hash()`** (PASSWORD_DEFAULT) y verificado con `password_verify()`. *Alternativa*: PIN en texto plano para "simplicidad" → descartada por exposición en DB/backup. La UI solo pide el PIN, nunca lo muestra.

4. **Ventas en efectivo en el arqueo**: `esperado = fondo_inicial + SUM(ingresos manuales) + SUM(ventas donde forma de pago = efectivo) − SUM(egresos)`. Como `head_fact` no tiene forma de pago explícita hoy (contado = sin registro en `libreta`), se define: **factura sin fila en `libreta` = contado (efectivo)**; a futuro puede refinarse. *Alternativa*: columna `FORMA_PAGO` nueva → queda como posible mejora, no requerida por specs.

5. **Sesión abierta única por cajero** controlada con índice/consulta de sesión `ABIERTA` por `id_cajero` y transacción (`begin_transaction`) al abrir/cerrar, evitando condiciones de carrera con `GET_LOCK` de MySQL si hiciera falta.

6. **Guardado de factura**: `guardar_factura.php` resuelve el turno abierto y el cajero de sesión (PHP session `$_SESSION['cajero_id']` establecida al identificar con PIN) y los escribe en `head_fact` en la misma transacción; si no hay turno abierto, rechaza con el mismo formato JSON de error usado hoy.

7. **Endpoints** estilo existente (uno por acción, `header('Content-Type: application/json')`): `cajeros_api.php`, `caja_api.php` (abrir/cerrar/movimientos/arqueo), `caja_reportes.php` (por cajero/por turno). Consultas con prepared statements donde haya parámetros (mejora sobre la interpolación actual, sin refactor global).

8. **Sesión PHP para el cajero**: `session_start()` guarda `cajero_id` tras PIN correcto; pantallas del módulo y `guardar_factura.php` lo usan. Sin session no hay atribución → error de apertura.

## Risks / Trade-offs

- [Facturas históricas sin `CAJERO`/`IDTURNO`] → Requerido por spec: se agrupan como "sin cajero"/"sin turno" en reportes; columnas nuevas son NULL-safe.
- [Correlación contado≈efectivo puede fallar si hay ventas a crédito registradas tarde en `libreta`] → Se documenta la regla; el arqueo usa la misma convención que `reporte_ventas.php` (`EXISTS libreta` = crédito).
- [Carrera al abrir/cerrar caja con dos pestañas] → Transacción + estado `ABIERTA` único; validar en el mismo request.
- [Cambio en `head_fact` afecta INSERTs existentes] → Solo `guardar_factura.php` inserta cabeceras; nuevas columnas con DEFAULT NULL no rompen otros lectores (`SELECT` explícitos actuales no las referencian).
- [PIN simple vs. seguridad] → Alcance acordado: login simple con PIN hasheado, sin roles; suficiente para control interno de caja, no es autenticación de usuario del sistema.

## Migration Plan

1. Script único `setup_caja.php` (patrón `setup_db.php`): `CREATE TABLE IF NOT EXISTS` + `ALTER TABLE head_fact ADD COLUMN ...` idempotente (verificar `INFORMATION_SCHEMA` antes del ALTER).
2. Alta del primer cajero manual por UI (sin datos semilla obligatorios).
3. Despliegue sin downtime: columnas NULL y tablas nuevas no afectan el flujo actual; `guardar_factura.php` solo empieza a atribuir tras actualizarse.
4. Rollback: revertir el deploy de código; las columnas/tablas pueden quedarse sin uso (no bloquean).

## Open Questions

<!-- Ninguna: PIN simple y turno=sesión fueron confirmados por el usuario antes de crear el cambio. -->
