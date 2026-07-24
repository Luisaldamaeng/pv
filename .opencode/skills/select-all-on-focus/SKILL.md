---
name: select-all-on-focus
description: En todos los campos de texto, al hacer click dentro se selecciona todo el texto, y al presionar Supr se borra el texto
license: MIT
compatibility: opencode
---

## Comportamiento

Al implementar campos de texto (inputs, textareas, etc.), aplicar esta logica:

1. **Click en el campo** -> seleccionar automaticamente todo el texto del campo (comportamiento similar a `select()` en JS)
2. **Presionar tecla Supr (Delete)** -> borrar todo el contenido del campo

## Implementacion sugerida

- Usar evento `onFocus` o `click` para ejecutar `select()`
- Usar evento `onKeyDown` para detectar la tecla Delete (codigo 46) y limpiar el valor
- Asegurar que funcione en todos los campos de texto del proyecto
