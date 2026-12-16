# cashiers Specification

## Purpose

Gestionar los cajeros del punto de venta (alta, edición, baja lógica) e identificarlos con PIN para asignarlos a la sesión de caja que operan.

## Requirements

### Requirement: Gestión de cajeros

El sistema SHALL permitir crear, editar y dar de baja lógicamente cajeros con nombre, PIN de 4 a 6 dígitos y estado activo/inactivo; un cajero inactivo MUST poder conservarse en el historial pero no seleccionarse para nuevas sesiones.

#### Scenario: Alta de cajero

- **WHEN** se registra un cajero con nombre y PIN válidos
- **THEN** el sistema guarda el cajero en estado activo y aparece en la lista de cajeros

#### Scenario: Edición de cajero

- **WHEN** se modifican el nombre o el PIN de un cajero existente
- **THEN** el sistema persiste los cambios y los usa en las próximas identificaciones

#### Scenario: Baja lógica de cajero

- **WHEN** se marca un cajero como inactivo
- **THEN** el sistema lo oculta de la selección de apertura de caja pero conserva sus datos y su historial de ventas y turnos

#### Scenario: PIN inválido en el alta

- **WHEN** se intenta crear un cajero con un PIN que no tenga entre 4 y 6 dígitos o con nombre vacío
- **THEN** el sistema rechaza el alta e informa el error

### Requirement: Identificación con PIN al operar caja

El sistema SHALL exigir el PIN del cajero para abrir caja; un PIN incorrecto MUST ser rechazado y el sistema MUST NOT exponer los PIN en listas, respuestas de API ni pantallas.

#### Scenario: PIN correcto

- **WHEN** se selecciona un cajero activo y se ingresa su PIN correcto
- **THEN** el sistema lo identifica y permite continuar con la apertura de caja

#### Scenario: PIN incorrecto

- **WHEN** se ingresa un PIN que no coincide con el del cajero seleccionado
- **THEN** el sistema rechaza la identificación e informa que el PIN es incorrecto, sin abrir caja

#### Scenario: Cajero inactivo

- **WHEN** se intenta identificar a un cajero dado de baja
- **THEN** el sistema rechaza la operación e informa que el cajero no está activo

### Requirement: Asignación del cajero a la sesión de caja

Al abrir caja, el sistema MUST asignar el cajero identificado a esa sesión; un cajero MUST poder tener como máximo una sesión abierta a la vez.

#### Scenario: Asignación al abrir caja

- **WHEN** un cajero se identifica con PIN y confirma la apertura
- **THEN** la sesión queda abierta con ese cajero como responsable

#### Scenario: Cajero con sesión ya abierta

- **WHEN** un cajero que ya tiene una sesión abierta intenta abrir otra
- **THEN** el sistema rechaza la apertura e informa que ese cajero ya tiene caja abierta
