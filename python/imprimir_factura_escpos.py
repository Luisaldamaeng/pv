from escpos.printer import Win32Raw
from decimal import Decimal, ROUND_HALF_UP
import sys
import json

ANCHO = 32  # POS-58 Font A: 32 caracteres por linea

def imprimir_factura(jsonFile):
    try:
        with open(jsonFile, 'r', encoding='utf-8') as f:
            data = json.load(f)
        
        p = Win32Raw("POS-58")
        
        # Inicializar (Font A por defecto, 32 columnas)
        p._raw(b'\x1b\x40')
        
        # Titulo centrado y negrita (doble alto sin desbordar ancho)
        p._raw(b'\x1b\x61\x01')
        p._raw(b'\x1d\x21\x01')
        p._raw(b'\x1b\x45\x01')
        p.text("NOTA PEDIDO\n")
        p._raw(b'\x1b\x45\x00')
        p._raw(b'\x1d\x21\x00')
        p._raw(b'\x1b\x61\x00')
        p.text("\n")
        
        # Datos factura - izquierda
        p.text("Nota N°: " + str(data.get('boleta', '')) + "\n")
        p.text("Fecha: " + str(data.get('fecha', '')) + "\n")
        p.text("Cliente: " + str(data.get('cliente', '')) + "\n")
        telefono = str(data.get('celular', '')).strip()
        p.text("Telefono: " + telefono + "\n")
        p.text("\n")
        
        # Separador antes de detalle
        p.text("-" * ANCHO + "\n")
        
        # Encabezado columnas - alineado exactamente a 32 caracteres
        header = f"{'cant':<4} {'articulo':<11} {'precio':>7} {'total':>7}"
        p.text(header + "\n")
        p.text("-" * ANCHO + "\n")
        
        # Items ordenados y alineados (sin desbordar las 32 columnas)
        for item in data.get('items', []):
            cant = float(item.get('cantidad', 0))
            cantShow = str(int(cant)) if cant == int(cant) else f"{cant:.3f}".rstrip('0').rstrip('.')
            precio = formatNumber(float(item.get('precio', 0)))
            total = formatNumber(float(item.get('total', 0)))
            nombre = str(item.get('nombre', '')).strip()

            for linea in formatear_item_ticket(nombre, cantShow, precio, total, ANCHO):
                p.text(linea + "\n")
        
        # Separador
        p.text("-" * ANCHO + "\n")
        
        # Total - derecha (doble alto)
        p._raw(b'\x1b\x61\x02')
        p._raw(b'\x1d\x21\x01')
        p._raw(b'\x1b\x45\x01')
        p.text("TOTAL: " + str(data.get('total_fmt', '')) + "\n")
        p._raw(b'\x1b\x45\x00')
        p._raw(b'\x1d\x21\x00')
        p._raw(b'\x1b\x61\x00')
        p.text("\n")
        
        # Son en letras con salto sin cortar palabras
        texto = "Son: " + str(data.get('total_texto', ''))
        palabras = texto.split()
        linea_actual = ""
        for pal in palabras:
            if len(linea_actual) + len(pal) + (1 if linea_actual else 0) <= ANCHO:
                linea_actual += (" " if linea_actual else "") + pal
            else:
                if linea_actual:
                    p.text(linea_actual + "\n")
                linea_actual = pal
        if linea_actual:
            p.text(linea_actual + "\n")
        
        # Separador final
        p.text("-" * ANCHO + "\n\n")
        
        # Footer centrado
        p._raw(b'\x1b\x61\x01')
        p.text("Gracias por su compra\n\n")
        p._raw(b'\x1b\x61\x00')
        
        # Cortar
        p._raw(b'\x1d\x56\x01')
        
        p.close()
        
        print("OK: Factura impresa correctamente")
        return True
        
    except Exception as e:
        print(f"ERROR: {str(e)}")
        return False

def formatNumber(num):
    entero = int(Decimal(str(num)).quantize(Decimal('1'), rounding=ROUND_HALF_UP))
    return "{:,}".format(entero).replace(",", ".")

def formatear_item_ticket(nombre: str, cant_str: str, precio_str: str, total_str: str, ancho: int = 32) -> list[str]:
    """Formatea un item del ticket garantizando que ninguna linea supere `ancho` columnas."""
    p_col = precio_str.rjust(7)
    t_col = total_str.rjust(7)
    right_part = f"{p_col} {t_col}"
    if len(right_part) > ancho - 2:
        right_part = f"{precio_str} {total_str}"

    left_max = max(1, ancho - 1 - len(right_part))
    cant_col = cant_str.ljust(4) if len(cant_str) <= 4 else cant_str

    if nombre and len(cant_col) + 1 + len(nombre) <= left_max:
        izq = f"{cant_col} {nombre}".ljust(left_max)
        return [f"{izq} {right_part}"]

    lineas = []
    rest = nombre
    while len(rest) > ancho:
        corte = rest.rfind(" ", 0, ancho + 1)
        if corte <= 0:
            corte = ancho
        lineas.append(rest[:corte].rstrip())
        rest = rest[corte:].lstrip()
    if rest:
        lineas.append(rest)

    if len(cant_col) <= left_max:
        izq = cant_col.ljust(left_max)
        lineas.append(f"{izq} {right_part}")
    else:
        lineas.append(cant_str[:ancho])
        lineas.append(right_part.rjust(ancho))

    return lineas

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("ERROR: Falta archivo JSON")
        sys.exit(1)
    imprimir_factura(sys.argv[1])
