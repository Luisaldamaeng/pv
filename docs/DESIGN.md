# DESIGN.md - Dynamic Payment Invoice Form

> Extraido desde Stitch MCP - Proyecto: "Dynamic Payment Invoice Form"
> Fecha: 2026-08-25

---

## Brand & Style

Diseñado para el panorama financiero de Paraguay, enfocado en estabilidad institucional, transparencia y eficiencia moderna. Personalidad **confiable y ágil**, puente entre banca tradicional y economía digital.

- **Estilo:** Corporate Modern
- **Enfoque:** Arquitectura de información de alta claridad
- **Blanco de espacio:** Generoso para minimizar carga cognitiva
- **Seguridad:** Paleta azul inspira confianza

---

## Colors

### Primary
| Token | Hex | Uso |
|-------|-----|-----|
| `primary` | `#00216e` | Acciones principales, headers |
| `primary_container` | `#0033a0` | Contenedores primarios, branding |
| `on_primary` | `#ffffff` | Texto sobre primario |
| `on_primary_container` | `#8ea6ff` | Texto sobre contenedor primario |

### Secondary
| Token | Hex | Uso |
|-------|-----|-----|
| `secondary` | `#5b5f62` | Texto secundario, iconos |
| `secondary_container` | `#dde0e3` | Contenedores secundarios |
| `on_secondary` | `#ffffff` | Texto sobre secundario |
| `on_secondary_container` | `#5f6366` | Texto sobre contenedor secundario |

### Tertiary (Success)
| Token | Hex | Uso |
|-------|-----|-----|
| `tertiary` | `#00310c` | Éxito, pagos completados |
| `tertiary_container` | `#004a16` | Contenedores de éxito |
| `on_tertiary` | `#ffffff` | Texto sobre terciario |
| `on_tertiary_container` | `#48c15b` | Texto verde éxito |

### Surface (Background)
| Token | Hex | Uso |
|-------|-----|-----|
| `surface` | `#f6faff` | Fondo principal |
| `surface_dim` | `#d2dbe4` | Fondo atenuado |
| `surface_bright` | `#f6faff` | Fondo brillante |
| `surface_container_lowest` | `#ffffff` | Contenedor más claro |
| `surface_container_low` | `#ecf5fe` | Contenedor claro |
| `surface_container` | `#e6eff8` | Contenedor base |
| `surface_container_high` | `#e0e9f2` | Contenedor alto |
| `surface_container_highest` | `#dbe4ed` | Contenedor más alto |
| `surface_variant` | `#dbe4ed` | Variante de superficie |
| `surface_tint` | `#3456c1` | Tinte de superficie |

### Text
| Token | Hex | Uso |
|-------|-----|-----|
| `on_surface` | `#141d23` | Texto principal |
| `on_surface_variant` | `#444653` | Texto secundario |
| `on_background` | `#141d23` | Texto sobre fondo |

### Outline
| Token | Hex | Uso |
|-------|-----|-----|
| `outline` | `#747684` | Bordes principales |
| `outline_variant` | `#c4c5d5` | Bordes secundarios |

### Error
| Token | Hex | Uso |
|-------|-----|-----|
| `error` | `#ba1a1a` | Errores |
| `error_container` | `#ffdad6` | Contenedor de error |
| `on_error` | `#ffffff` | Texto sobre error |
| `on_error_container` | `#93000a` | Texto sobre contenedor error |

### Inverse
| Token | Hex | Uso |
|-------|-----|-----|
| `inverse_surface` | `#293138` | Superficie invertida |
| `inverse_on_surface` | `#e9f2fb` | Texto invertido |
| `inverse_primary` | `#b6c4ff` | Primario invertido |

### Fixed
| Token | Hex |
|-------|-----|
| `primary_fixed` | `#dce1ff` |
| `primary_fixed_dim` | `#b6c4ff` |
| `secondary_fixed` | `#e0e3e6` |
| `secondary_fixed_dim` | `#c3c7ca` |
| `tertiary_fixed` | `#83fc8e` |
| `tertiary_fixed_dim` | `#66df75` |

### Palette Resumen
```
Primary:    #00216e  #0033a0  #8ea6ff  #b6c4ff  #dce1ff
Secondary:  #5b5f62  #dde0e3  #c3c7ca  #e0e3e6
Tertiary:   #00310c  #004a16  #48c15b  #66df75  #83fc8e
Surface:    #f6faff  #e6eff8  #dbe4ed  #d2dbe4
Error:      #ba1a1a  #ffdad6  #93000a
```

---

## Typography

**Fuente principal:** Inter

| Nivel | Font Size | Font Weight | Line Height | Letter Spacing | Uso |
|-------|-----------|-------------|-------------|----------------|-----|
| `display-amount` | 40px | 700 | 48px | -0.02em | Montos principales |
| `display-amount-mobile` | 32px | 700 | 40px | - | Montos en móvil |
| `headline-lg` | 24px | 600 | 32px | - | Títulos grandes |
| `headline-md` | 20px | 600 | 28px | - | Títulos medianos |
| `body-lg` | 16px | 400 | 24px | - | Texto cuerpo grande |
| `body-sm` | 14px | 400 | 20px | - | Texto cuerpo pequeño |
| `label-caps` | 12px | 600 | 16px | 0.05em | Etiquetas, caps |

### CSS Variables
```css
--font-primary: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
--fs-display: 40px;
--fs-display-mobile: 32px;
--fs-headline-lg: 24px;
--fs-headline-md: 20px;
--fs-body-lg: 16px;
--fs-body-sm: 14px;
--fs-label: 12px;
--fw-regular: 400;
--fw-semibold: 600;
--fw-bold: 700;
```

---

## Spacing

Base: **4px** (increments de 4px)

| Token | Valor | Uso |
|-------|-------|-----|
| `xs` | 4px | Espaciado mínimo |
| `sm` | 8px | Padding interno pequeño |
| `md` | 16px | Margen estándar, gutters |
| `lg` | 24px | Secciones |
| `xl` | 32px | Espaciado amplio |
| `gutter` | 16px | Separación entre columnas |
| `container-max` | 1200px | Ancho máximo del contenedor |

### CSS Variables
```css
--space-xs: 4px;
--space-sm: 8px;
--space-md: 16px;
--space-lg: 24px;
--space-xl: 32px;
--space-gutter: 16px;
--container-max: 1200px;
```

---

## Border Radius (Rounded)

| Token | Valor | Uso |
|-------|-------|-----|
| `sm` | 0.25rem (4px) | Elementos pequeños |
| `DEFAULT` | 0.5rem (8px) | **Estándar** - Botones, inputs, cards |
| `md` | 0.75rem (12px) | Elementos medianos |
| `lg` | 1rem (16px) | Contenedores grandes |
| `xl` | 1.5rem (24px) | Modales, bottom sheets |
| `full` | 9999px | Pills, badges, avatares |

### CSS Variables
```css
--radius-sm: 4px;
--radius: 8px;
--radius-md: 12px;
--radius-lg: 16px;
--radius-xl: 24px;
--radius-full: 9999px;
```

---

## Elevation & Shadow

| Nivel | Shadow | Uso |
|-------|--------|-----|
| `card` | `0px 4px 20px rgba(0, 0, 0, 0.05)` | Tarjetas de formulario |
| `focus` | `0 0 0 2px #0033a0` | Input enfocado |
| `dropdown` | `0 4px 12px rgba(0,0,0,0.15)` | Listas desplegables |

---

## Layout

### Grid
- **Mobile:** 4 columnas, 16px margenes
- **Desktop:** 12 columnas, centrado en 1200px

### Breakpoints
```css
--bp-mobile: 480px;
--bp-tablet: 768px;
--bp-desktop: 1024px;
--bp-wide: 1200px;
```

---

## Components

### Buttons
- **Primary:** Fondo `#0033a0`, texto blanco, radio 8px, padding 12px 24px
- **Success:** Fondo `#28a745`, full-width en pasos de pago
- **Hover:** Oscurecer 10%

### Input Fields
- Fondo blanco puro
- Borde: 1px `#DEE2E6`
- Focus: Borde `#0033a0` + glow 2px
- Labels: Siempre visibles arriba (nunca floating labels)

### Cards
- Fondo: `surface_container_lowest` (#ffffff)
- Sombra: `0px 4px 20px rgba(0, 0, 0, 0.05)`
- Padding: 24px
- Radio: 8px

### Status Chips
- **Éxito:** Fondo verde claro, texto verde oscuro
- **Pendiente:** Fondo azul claro, texto azul primario
- Radio: `full` (pills)

### Transaction Lists
- Filas limpias con 16px padding vertical
- Divisores de 1px sutiles
- Iconos para categorizar tipos de pago

---

## Currency (PYG - Guaraníes)

- No usa decimales
- Formato: `1.000.000` (punto como separador de miles)
- Símbolo: `Gs.` en peso ligero
- Monto principal: Bold, espaciado apretado

---

## Quick Reference CSS

```css
:root {
  /* Colors */
  --primary: #00216e;
  --primary-container: #0033a0;
  --on-primary: #ffffff;
  --secondary: #5b5f62;
  --surface: #f6faff;
  --on-surface: #141d23;
  --error: #ba1a1a;
  --success: #00310c;
  --outline: #747684;
  
  /* Typography */
  --font: 'Inter', system-ui, sans-serif;
  
  /* Spacing */
  --space-xs: 4px;
  --space-sm: 8px;
  --space-md: 16px;
  --space-lg: 24px;
  --space-xl: 32px;
  
  /* Radius */
  --radius: 8px;
  --radius-lg: 16px;
  --radius-full: 9999px;
  
  /* Shadow */
  --shadow-card: 0px 4px 20px rgba(0, 0, 0, 0.05);
  --shadow-dropdown: 0 4px 12px rgba(0,0,0,0.15);
}
```
