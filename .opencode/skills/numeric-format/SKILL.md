---
name: numeric-format
description: Aplicar SIEMPRE separador de miles (punto) en campos de texto numericos, sin parte decimal. Ejemplo: 1500 -> 1.500
license: MIT
compatibility: opencode
---

## Comportamiento

Al implementar campos de texto de tipo numerico (inputs con `type="number"` o inputs de texto que representan valores numericos), aplicar formato de miles automatico en tiempo real:

1. **Miles con punto**: SIEMPRE usar punto (`.`) como separador de miles.
2. **Sin decimales**: Los valores se redondean a numero entero (no mostrar decimales).
3. **En tiempo real**: Formatear mientras se escribe, manteniendo el cursor en la posicion correcta.
4. **Al enfocar**: Seleccionar todo el contenido para facilitar la edicion.
5. **Al enviar formulario**: Enviar valor numerico limpio (sin puntos) al backend.

## Reglas de formato

| Valor real | Formato visible |
|------------|-----------------|
| 1500       | 1.500           |
| 10000      | 10.000          |
| 1234567    | 1.234.567       |
| 0          | 0               |
| 999        | 999             |
| 1000       | 1.000           |

## Implementacion JavaScript

### Funcion para formatear (num -> string con punto)

```javascript
function formatMiles(num) {
    var n = Math.round(Number(num));
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
```

### Funcion para parsear (string con punto -> numero)

```javascript
function parseMiles(str) {
    return Number(str.replace(/\./g, ''));
}
```

### Auto-formato en tiempo real en inputs

```javascript
// Aplicar a todo input con clase .miles-input
document.querySelectorAll('.miles-input').forEach(function(input) {
    // Formatear en tiempo real mientras se escribe
    input.addEventListener('input', function(e) {
        var cursorPos = this.selectionStart;
        var oldVal = this.value;
        var oldLen = oldVal.length;

        // Limpiar: solo numeros
        var clean = oldVal.replace(/[^0-9]/g, '');

        // Formatear con separador de miles
        var formatted = clean ? formatMiles(clean) : '0';

        // Calcular nueva posicion del cursor
        var dotsBefore = (oldVal.substring(0, cursorPos).match(/\./g) || []).length;
        var newCursorPos = cursorPos + (formatted.length - oldLen) + 
                          ((formatted.match(/\./g) || []).length - dotsBefore);

        this.value = formatted;

        // Restaurar cursor (ajustar si esta al final)
        if (cursorPos >= oldLen) {
            this.selectionStart = this.selectionEnd = formatted.length;
        } else {
            this.selectionStart = this.selectionEnd = Math.max(0, newCursorPos);
        }
    });

    // Seleccionar todo al enfocar para facilitar edicion
    input.addEventListener('focus', function() {
        this.select();
    });

    // Valor inicial
    if (!input.value) input.value = '0';
});
```

### Obtener valor numerico limpio para envio

```javascript
// Para obtener el valor numerico sin formato
var valorLimpio = parseMiles(document.getElementById('campo').value);
// 1.500 -> 1500
```

## HTML - Clase a usar

```html
<!-- Input numerico con formato de miles automatico -->
<input type="text" class="miles-input" id="precio" value="0">

<!-- NO usar type="number" cuando se necesita formato visual de miles -->
<!-- Usar type="text" con clase .miles-input en su lugar -->
```

## Resumen de reglas

1. SIEMPRE usar clase `.miles-input` en campos numericos visibles
2. SIEMPRE formatear con punto como separador de miles
3. SIEMPRE redondear a entero (sin decimales)
4. ENVIAR valor limpio (sin puntos) al backend
5. FORMATEAR EN TIEMPO REAL mientras se escribe
6. ENFOQUE -> seleccionar todo el contenido
