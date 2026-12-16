---
name: number-to-text
description: Convertir numeros a su representacion en texto en español. Moneda: Guarani (Gs.). Ejemplo: 1500 -> "mil quinientos"
license: MIT
compatibility: opencode
---

## Comportamiento

Convertir numeros a su representacion textual en español. Util para recibos, facturas, documentos legales y cualquier contexto donde se requiera el monto en letras.

## Ejemplos

| Numero | Texto |
|--------|-------|
| 0 | cero |
| 1 | uno |
| 15 | quince |
| 100 | cien |
| 150 | ciento cincuenta |
| 1000 | mil |
| 1500 | mil quinientos |
| 1000000 | un millon |
| 2500000 | dos millones quinientos mil |
| 1234567 | un millon doscientos treinta y cuatro mil quinientos sesenta y siete |

### Moneda Guarani (Gs.)

| Monto | Texto |
|-------|-------|
| 15000 | Gs. quince mil |
| 2500000 | Gs. dos millones quinientos mil |
| 1234567 | Gs. un millon doscientos treinta y cuatro mil quinientos sesenta y siete |

## Reglas

1. **Sin decimales**: Truncar parte decimal (solo enteros)
2. **Idioma**: Español estándar
3. **Conector**: Usar "y" entre centenas y decenas (ej: ciento veintiuno)
4. **Mil**: No usar "un" antes de mil (decir "mil" no "un mil")
5. **Millon**: Usar "un millon" (con articulo)

## Implementacion JavaScript

### Funcion principal

```javascript
function numeroATexto(num) {
    var UNIDADES = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'];
    var ESPECIALES = ['diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciseis', 'diecisiete', 'dieciocho', 'diecinueve'];
    var DECENAS = ['', 'diez', 'veinte', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
    var CENTENAS = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];

    if (num === 0) return 'cero';
    if (num < 0) return 'menos ' + numeroATexto(Math.abs(num));

    var texto = '';

    // Millones
    if (num >= 1000000) {
        var millones = Math.floor(num / 1000000);
        texto += (millones === 1 ? 'un millon' : numeroATexto(millones) + ' millones');
        num %= 1000000;
        if (num > 0) texto += ' ';
    }

    // Miles
    if (num >= 1000) {
        var miles = Math.floor(num / 1000);
        texto += (miles === 1 ? 'mil' : numeroATexto(miles) + ' mil');
        num %= 1000;
        if (num > 0) texto += ' ';
    }

    // Centenas
    if (num >= 100) {
        var centena = Math.floor(num / 100);
        if (centena === 1 && num < 200) {
            texto += 'cien';
        } else {
            texto += CENTENAS[centena];
        }
        num %= 100;
        if (num > 0) texto += ' ';
    }

    // Decenas y unidades
    if (num >= 20) {
        var decena = Math.floor(num / 10);
        texto += DECENAS[decena];
        num %= 10;
        if (num > 0) texto += ' y ';
    } else if (num >= 10) {
        texto += ESPECIALES[num - 10];
        num = 0;
    }

    // Unidades
    if (num > 0 && num < 10) {
        texto += UNIDADES[num];
    }

    return texto;
}
```

### Funcion con formato de moneda (Guarani)

```javascript
function guaraniATexto(monto) {
    var entero = Math.floor(Math.abs(monto));
    var texto = 'Gs. ' + numeroATexto(entero);
    return texto;
}
```

## Uso en HTML

```javascript
// Convertir un numero a texto
var texto = numeroATexto(1500000);
// "un millon quinientos mil"

// Convertir monto a Guarani
var monto = guaraniATexto(2567890);
// "Gs. dos millones quinientos sesenta y siete mil ochocientos noventa"

// Mostrar en un elemento
document.getElementById('montoLetras').textContent = guaraniATexto(150000);
```

## Resumen de reglas

1. SIEMPRE en español
2. SIN decimales (truncar)
3. USAR "y" entre centenas y decenas
4. NO usar "un" antes de mil
5. USAR "un millon" (con articulo)
6. PARA MONEDAS: usar "Gs." (Guarani) sin centavos