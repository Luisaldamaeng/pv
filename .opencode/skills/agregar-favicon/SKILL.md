---
name: agregar-favicon
description: Agregar favicon a archivos HTML y PHP que se visualizan en el navegador
license: MIT
compatibility: opencode
---

## Comportamiento

Agregar automaticamente el favicon a todos los archivos HTML y PHP que contengan etiquetas `<head>` y sean accesibles desde el navegador.

## Favicon del proyecto

- **Archivo**: `favicon.ico`
- **Ubicacion**: Raiz del proyecto (`/PV/favicon.ico`)
- **Formato**: ICO (compatible con todos los navegadores)

## Reglas

1. **SIEMPRE** usar la ruta relativa `favicon.ico` (sin prefijo de directorio)
2. **SIEMPRE** colocar la etiqueta `<link>` dentro de `<head>`
3. **SIEMPRE** usar estos atributos exactos:
   ```html
   <link rel="icon" href="favicon.ico" type="image/x-icon">
   ```
4. **NO duplicar** si ya existe un `<link rel="icon">` en el archivo
5. **BUSCAR** en archivos `.html` y `.php` que tengan etiqueta `<head>`

## Patron de busqueda

Buscar archivos con:
```
*.html
*.php
```

Que contengan:
```
<head>
```

Y NO contengan:
```
<link rel="icon"
```

## Implementacion

### Para archivos HTML

Buscar la linea `<head>` y agregar justo despues:
```html
<head>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <!-- resto del contenido head -->
```

### Para archivos PHP

Aplica lo mismo si el PHP genera HTML con etiqueta `<head>`:
```php
<html>
<head>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <?php // resto del contenido ?>
</head>
```

## Ejemplo de uso

Entrada:
```html
<!DOCTYPE html>
<html>
<head>
    <title>Mi Pagina</title>
</head>
<body>...</body>
</html>
```

Salida:
```html
<!DOCTYPE html>
<html>
<head>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <title>Mi Pagina</title>
</head>
<body>...</body>
</html>
```

## Resumen de reglas

1. SIEMPRE usar `<link rel="icon" href="favicon.ico" type="image/x-icon">`
2. SIEMPRE colocar despues de `<head>`
3. NUNCA duplicar si ya existe
4. BUSCAR solo archivos con `<head>`
5. APLICAR a archivos `.html` y `.php` visibles en navegador