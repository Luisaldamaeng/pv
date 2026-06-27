# Diagrama Entidad-Relación: Tablas de Facturación (pv)

Este documento detalla la estructura y relaciones del sistema de base de datos para el módulo de facturación (preparado también para la integración con la Facturación Electrónica de Paraguay - SIFEN).

> [!NOTE]
> El diagrama visual a continuación ha sido modelado utilizando la sintaxis estándar de **Mermaid**. Si tu editor (VS Code u otro) cuenta con extensiones de previsualización de Markdown, podrás ver el gráfico renderizado automáticamente.

---

## 1. Diagrama de Entidad-Relación (Mermaid)

```mermaid
erDiagram
    CLIENTES {
        int codigo PK "Código único de cliente"
        varchar NOMBRE "Nombre del cliente"
        varchar APELLIDO "Apellido"
        varchar NOM_EMPRE "Nombre de la empresa"
        varchar DIRECCION "Dirección física"
        varchar TELEFONO "Teléfono"
        varchar CEDULA "Cédula de Identidad"
        varchar RUC "Registro Único de Contribuyentes"
        decimal SALDO "Saldo actual de cuenta"
        decimal CREDITO "Límite de crédito"
    }

    PRODUCTO {
        int CODIGOPROD PK "Código de barra o interno del producto"
        varchar TIPOMERCA "Tipo de mercadería"
        varchar NOMBRE "Nombre comercial"
        varchar NOM_XUNID "Nombre detallado por unidad"
        varchar MARCA "Marca del producto"
        decimal COSTO "Costo de compra"
        decimal PRECIO1 "Precio de venta principal"
        decimal EXISTENCIA "Stock actual"
        varchar CODBAR "Código de barras único"
        decimal TASAIVAVEN "Tasa de IVA venta (0, 5, 10)"
    }

    HEAD_FACT {
        varchar TIPO "Tipo de documento (FAC, BOL, etc.)"
        varchar BOLETA "Número correlativo de factura"
        varchar SERIE "Serie del timbrado"
        decimal CLIENTE FK "Código del cliente (clientes.codigo)"
        decimal TOTAL "Monto total facturado"
        date FECHA "Fecha de emisión de factura"
        varchar TIMBRADO "Número de Timbrado (SIFEN)"
        decimal MOVIFACT "ID de movimiento/transacción (clave compuesta/relación)"
        decimal TOTEXENTA "Total exento de IVA"
        decimal TOTGRAV10 "Total gravado al 10%"
        decimal IVA10 "Total de IVA 10% liquidado"
        decimal TOTGRAV5 "Total gravado al 5%"
        decimal IVA5 "Total de IVA 5% liquidado"
    }

    DETALLE {
        varchar tipo "Tipo de documento (FAC, BOL)"
        varchar boleta "Número de factura (correlativo)"
        varchar serie "Serie de factura"
        int axcliprov "Código auxiliar cliente/proveedor"
        int producto FK "Código del producto (producto.CODIGOPROD)"
        varchar nombre "Nombre del producto vendido"
        decimal cantidad "Cantidad vendida"
        decimal monto "Precio total del ítem (cant * precio)"
        decimal precven "Precio unitario de venta"
        decimal precost "Precio unitario de costo"
        decimal tasa "Tasa de IVA aplicada al producto"
        decimal exenta "Monto exento"
        decimal iva5 "Monto de IVA 5%"
        decimal iva10 "Monto de IVA 10%"
        int movifact FK "ID de movimiento (head_fact.MOVIFACT)"
        int cod_cli FK "Código de cliente (clientes.codigo)"
    }

    CLIENTES ||--o{ HEAD_FACT : "realiza compras"
    CLIENTES ||--o{ DETALLE : "se le factura"
    HEAD_FACT ||--|{ DETALLE : "contiene ítems"
    PRODUCTO ||--o{ DETALLE : "es vendido en"
```

---

## 2. Descripción de las Entidades y Relaciones

El flujo transaccional se compone de cuatro entidades principales que gestionan la compra-venta y el desglose tributario:

### A. Cabecera de Factura (`head_fact`)
Almacena los datos maestros de cada comprobante emitido.
*   **Identificadores Clave:**
    *   La clave primaria física está compuesta lógicamente por `SERIE` + `BOLETA` + `TIPO`.
    *   `MOVIFACT` actúa como un correlativo secuencial único a nivel de transacciones del sistema.
*   **Relación con Clientes:** El campo `CLIENTE` hace referencia a `clientes.codigo` para identificar al receptor.
*   **Desglose Tributario (SIFEN):** Campos fundamentales para la facturación electrónica como `TOTEXENTA`, `TOTGRAV10`, `TOTGRAV5`, `IVA10`, y `IVA5` que registran de forma consolidada las bases imponibles y el impuesto liquidado.

### B. Detalle de Factura (`detalle`)
Registra de forma pormenorizada cada uno de los productos vendidos en una transacción.
*   **Relación con Cabecera:**
    *   Se enlaza a través de `boleta`, `serie`, y `tipo` con `head_fact`.
    *   Adicionalmente, se relaciona de forma directa mediante `movifact` con `head_fact.MOVIFACT` para agilizar las consultas indexadas.
*   **Relación con Productos:** El campo `producto` apunta directamente a `producto.CODIGOPROD`.
*   **Desglose Unitario:** Registra `cantidad`, `monto` (total del ítem), `precven` (precio unitario venta), `precost` (precio unitario costo para cálculo de utilidad) y el desglose de IVA individual (`exenta`, `iva5`, `iva10`).

### C. Clientes (`clientes`)
Catálogo de los compradores.
*   **Identificador:** `codigo` (Clave Primaria).
*   **Datos Fiscales:** Claves para SIFEN como `RUC`, `NOMBRE`, `APELLIDO`, y `DIRECCION`.

### D. Producto (`producto`)
Catálogo de mercancías.
*   **Identificador:** `CODIGOPROD` (Clave Primaria).
*   **Impuestos predeterminados:** `TASAIVAVEN` determina el comportamiento impositivo del producto al momento de ser vendido y facturado.

---

> [!TIP]
> **Recomendación para SIFEN:** Al momento de generar el XML para el SIFEN (DNIT), los datos del emisor se configuran a nivel de variables del sistema (`config.php`), mientras que los datos del receptor se toman directamente de **`clientes`**, los montos consolidados de **`head_fact`**, y la lista de ítems de **`detalle`**.
