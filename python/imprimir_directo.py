from escpos.printer import Win32Raw
import sys

ANCHO = 32  # POS-58 Font A: 32 caracteres por linea

def imprimir_ticket():
    try:
        p = Win32Raw("POS-58")
        
        # Inicializar
        p._raw(b'\x1b\x40')
        
        # Titulo: centrado, doble alto, negrita
        p._raw(b'\x1b\x61\x01')  # Centro
        p._raw(b'\x1d\x21\x01')  # Doble alto
        p._raw(b'\x1b\x45\x01')  # Negrita ON
        p.text("NOTA PEDIDO\n")
        p._raw(b'\x1b\x45\x00')  # Negrita OFF
        p._raw(b'\x1d\x21\x00')  # Normal
        p._raw(b'\x1b\x61\x00')  # Izquierda
        p.text("\n")
        
        # Datos de factura
        p.text("Factura Nro: 000509\n")
        p.text("Timbrado: None\n")
        p.text("Fecha: 2026-09-20\n")
        p.text("Cliente: Luis Aldama\n")
        p.text("Telefono:\n")
        p.text("\n")
        
        # Separador
        p.text("-" * ANCHO + "\n")
        
        # Encabezado columnas
        p.text(f"{'cant':<4} {'articulo':<11} {'precio':>7} {'total':>7}\n")
        
        # Separador
        p.text("-" * ANCHO + "\n")
        
        # Items
        items = [
            ("pancho", 1, "41.000", "41.000"),
        ]
        
        for nom, cant, prec, total in items:
            if len(nom) <= 11:
                p.text(f"{cant:<4} {nom:<11} {prec:>7} {total:>7}\n")
            else:
                p.text(nom[:ANCHO] + "\n")
                p.text(f"{cant:<4} {'':<11} {prec:>7} {total:>7}\n")
        
        p.text("\n")
        
        # Total - derecha, doble alto, negrita
        p._raw(b'\x1b\x61\x02')  # Derecha
        p._raw(b'\x1d\x21\x01')  # Doble alto
        p._raw(b'\x1b\x45\x01')  # Negrita ON
        p.text("TOTAL: 41.000\n")
        p._raw(b'\x1b\x45\x00')  # Negrita OFF
        p._raw(b'\x1d\x21\x00')  # Normal
        p._raw(b'\x1b\x61\x00')  # Izquierda
        p.text("\n")
        
        # Son en letras
        p.text("Son: CUARENTA Y UN MIL\n")
        p.text("GUARANIES\n")
        p.text("\n")
        
        # Separador
        p.text("-" * ANCHO + "\n")
        p.text("\n")
        
        # Footer centrado
        p._raw(b'\x1b\x61\x01')  # Centro
        p.text("Gracias por su compra\n")
        p.text("\n\n")
        p._raw(b'\x1b\x61\x00')  # Izquierda
        
        # Cortar
        p._raw(b'\x1d\x56\x01')
        
        p.close()
        
        print("OK: Ticket impreso correctamente")
        return True
        
    except Exception as e:
        print(f"ERROR: {str(e)}")
        return False

if __name__ == "__main__":
    imprimir_ticket()