---
name: select-all-on-focus
description: Reglas de interfaz para campos de texto, comboboxes, casillas de verificación y radio buttons (borde oscuro, selección completa al foco, borrado con Supr, y radios/checkboxes rojos de alta visibilidad).
license: MIT
compatibility: opencode
---

## Comportamiento

Al implementar elementos de formulario (inputs, textareas, comboboxes, checkboxes y radio buttons), aplicar esta lógica:

1. **Click/Enfoque en campo de texto** -> seleccionar automáticamente todo el texto del campo (comportamiento similar a `select()` en JS).
2. **Presionar tecla Supr (Delete)** -> borrar todo el contenido del campo de texto.
3. **Borde oscuro en campos de texto/comboboxes** -> todos los cuadros de texto e inputs deben tener un borde oscuro para que se puedan visualizar claramente.
4. **Radio buttons y Checkboxes de color rojo y alta visibilidad**:
   - Deben ser perfectamente visibles y contrastados **aun cuando no estén marcados**.
   - Deben llevar borde y/o acento de color rojo (ej. `#dc3545` / `#c0392b`).
   - Al marcarse, mantener el color rojo prominente con indicador claro.

## Implementación sugerida

- Usar evento `onFocus` o `click` para ejecutar `select()` en campos de texto.
- Usar evento `onKeyDown` para detectar la tecla Delete (código 46) y limpiar el valor.
- Aplicar estilo CSS para inputs/comboboxes: `border: 1px solid #333` o similar.
- Aplicar estilo CSS para radio buttons y checkboxes (`.form-check-input`, `input[type="checkbox"]`, `input[type="radio"]`):
  ```css
  input[type="checkbox"],
  input[type="radio"],
  .form-check-input {
      border: 2px solid #dc3545 !important;
      accent-color: #dc3545;
  }
  input[type="checkbox"]:not(:checked),
  input[type="radio"]:not(:checked),
  .form-check-input:not(:checked) {
      background-color: #fff;
      border-color: #dc3545 !important;
  }
  input[type="checkbox"]:checked,
  input[type="radio"]:checked,
  .form-check-input:checked {
      background-color: #dc3545 !important;
      border-color: #dc3545 !important;
  }
  ```
