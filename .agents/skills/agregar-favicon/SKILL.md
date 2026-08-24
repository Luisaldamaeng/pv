---
name: agregar-favicon
description: >-
  Detecta e inyecta automaticamente el icono favicon.ico en la etiqueta <head> de todos los archivos HTML y PHP del sistema que corresponden a vistas ejecutables desde menu.html o interfaces visibles en el navegador.
---

# Skill: Inyeccion de Favicon en Vistas del Sistema

Esta skill automatiza la tarea de identificar e incorporar el archivo `favicon.ico` en todas las interfaces de usuario web (archivos HTML y PHP) que cuenten con boton de ejecucion en `menu.html` o interfaz visual para el navegador.

## Objetivo
Garantizar que todas las paginas visuales carguen el icono de la aplicacion en la pestana del navegador de forma uniforme:
```html
<link rel="icon" href="favicon.ico" type="image/x-icon">
```

---

## Procedimiento de Deteccion

1. **Lectura de Accesos del Menu**:
   - Analizar [menu.html](file:///c:/xampp/htdocs/PV/menu.html) para identificar todas las rutas abiertas por los botones (eventos `window.open` o enlaces `href`).
   - Ejemplos de vistas principales:
     - `buscar_prod.html`
     - `lectorQR.html`
     - `visor_xml.html`
     - `desglose_porcentaje.php`
     - `productos.php`
     - `costo_mercaderia.php`
     - `costo_caramelo.php`
     - `migrar_dbf.html`
     - `gestion_memoria.php`
     - `ver_conversaciones.php`
     - `facturacion.html`

2. **Deteccion de Interfaces Visuales Adicionales**:
   - Escanear el directorio del proyecto buscando archivos `.html` y `.php` que contengan la estructura `<head>` y `<body>`.

3. **Verificacion de Favicon**:
   - Comprobar si el archivo ya contiene una etiqueta con `rel="icon"` o `rel="shortcut icon"`.

4. **Inyeccion de la Etiqueta**:
   - Si no existe favicon, insertar justo despues de `<meta charset="...">` o inmediatamente despues de la apertura `<head>` la etiqueta correspondiente:
     ```html
     <link rel="icon" href="favicon.ico" type="image/x-icon">
     ```
   - Para archivos PHP que manejan versiones dinamicas:
     ```php
     <link rel="icon" href="favicon.ico?v=<?php echo APP_VERSION; ?>" type="image/x-icon">
     ```

---

## Ejecucion Automatizada

Para ejecutar esta skill y actualizar todos los archivos del workspace de manera automatica:

```powershell
python .agents/skills/agregar-favicon/scripts/inyectar_favicon.py
```
