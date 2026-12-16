#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
Genera la imagen del ticket de factura usando Pillow.
Se invoca via HTTP: generar_ticket_imagen.py?movifact=123
Devuelve una imagen JPEG por stdout (CGI mode) o se puede llamar desde PHP.
"""

import sys
import os
import io
import pymysql
from PIL import Image, ImageDraw, ImageFont

# --- Configuracion de BD (misma que config.php) ---
DB_HOST = "localhost"
DB_USER = "root"
DB_PASS = ""
DB_NAME = "pv"


def format_number(num):
    """Formato numerico paraguayo: 1.000.500"""
    num = int(round(num))
    if num < 0:
        return "-" + format_number(-num)
    result = ""
    s = str(num)
    for i, c in enumerate(reversed(s)):
        if i > 0 and i % 3 == 0:
            result = "." + result
        result = c + result
    return result


def numero_letras_simple(num):
    unidades = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO',
                'SEIS', 'SIETE', 'OCHO', 'NUEVE']
    especiales = ['DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE',
                  'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE']
    decenas = ['', '', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA',
               'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA']
    centenas = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS',
                'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS',
                'NOVECIENTOS']

    resultado = ""
    if num >= 100:
        c = num // 100
        resultado += centenas[c] + " "
        num = num % 100

    if num >= 20:
        d = num // 10
        resultado += decenas[d]
        num = num % 10
        if num > 0:
            resultado += " Y "
    elif num >= 10:
        resultado += especiales[num - 10]
        num = 0

    if num > 0:
        resultado += unidades[num]

    return resultado.strip()


def numero_letras(num):
    if num == 0:
        return "CERO GUARANIES"
    if num == 100:
        return "CIEN GUARANIES"

    parte = int(num)
    decimales = round((num - parte) * 100)
    resultado = ""

    if parte >= 1000000:
        millones = parte // 1000000
        if millones == 1:
            resultado = "UN MILLON "
        else:
            resultado = numero_letras_simple(millones) + " MILLONES "
        parte = parte % 1000000

    if parte >= 1000:
        miles = parte // 1000
        if miles == 1:
            resultado += "MIL "
        else:
            resultado += numero_letras_simple(miles) + " MIL "
        parte = parte % 1000

    if parte > 0:
        resultado += numero_letras_simple(parte)

    resultado += " GUARANIES"

    if decimales > 0:
        resultado += " " + str(decimales).zfill(2) + "/100"

    return resultado


def get_font(size, bold=False):
    """Carga fuente monoespaciada para columnas, Arial para resto."""
    font_names = []
    if bold:
        font_names = ["arialbd.ttf", "Arial Bold.ttf", "arial.ttf"]
    else:
        font_names = ["arial.ttf", "Arial.ttf"]

    for name in font_names:
        try:
            return ImageFont.truetype(name, size)
        except (OSError, IOError):
            pass
    return ImageFont.load_default()


def get_mono_font(size):
    """Carga fuente monoespaciada (Courier New)."""
    mono_names = ["cour.ttf", "Courier New.ttf", "consola.ttf", "consolab.ttf"]
    for name in mono_names:
        try:
            return ImageFont.truetype(name, size)
        except (OSError, IOError):
            pass
    return ImageFont.load_default()


def wrap_text(text, font, max_width, draw):
    """Divide texto en multiples lineas segun ancho maximo."""
    words = text.split()
    lines = []
    current_line = ""
    for word in words:
        test = (current_line + " " + word).strip()
        bbox = draw.textbbox((0, 0), test, font=font)
        w = bbox[2] - bbox[0]
        if w <= max_width:
            current_line = test
        else:
            if current_line:
                lines.append(current_line)
            current_line = word
    if current_line:
        lines.append(current_line)
    return lines


def generar_ticket(movifact):
    """Genera la imagen del ticket y retorna bytes JPEG."""

    conn = pymysql.connect(
        host=DB_HOST, user=DB_USER, password=DB_PASS,
        database=DB_NAME, charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor
    )

    try:
        with conn.cursor() as cur:
            cur.execute("""
                SELECT h.*, c.NOMBRE, c.APELLIDO, c.CEDULA, c.RUC, c.NOM_EMPRE
                FROM head_fact h
                LEFT JOIN clientes c ON h.CLIENTE = c.codigo
                WHERE h.MOVIFACT = %s
            """, (movifact,))
            factura = cur.fetchone()

            if not factura:
                return None

            cur.execute("SELECT * FROM detalle WHERE movifact = %s", (movifact,))
            detalle = cur.fetchall()
    finally:
        conn.close()

    # Datos del cliente
    nom_cli = ((factura.get("NOMBRE") or "") + " " + (factura.get("APELLIDO") or "")).strip()
    if not nom_cli and factura.get("NOM_EMPRE"):
        nom_cli = factura["NOM_EMPRE"].strip()
    ruc = (factura.get("RUC") or factura.get("CEDULA") or "").strip()

    # --- Fuentes ---
    font_title = get_font(22, bold=True)
    font_header = get_font(13, bold=True)
    font_normal = get_font(12)
    font_total = get_font(16, bold=True)
    font_small = get_font(11)
    font_mono = get_mono_font(12)
    font_mono_header = get_mono_font(12)

    # --- Parametros de dibujo ---
    ancho = 440  # 55mm a 8 dots/mm
    margen = 10
    ancho_util = ancho - (margen * 2)
    line_height = 22
    line_height_small = 18

    # --- Construir lineas ---
    lineas = []  # (texto, fuente, align, extra_top_margin)

    lineas.append(("FACTURA DE PRUEBA", font_title, "center", 6))
    lineas.append(("", font_normal, "center", 2))
    lineas.append(("Nota N°: " + str(factura.get("BOLETA", "")), font_normal, "left", 0))
    lineas.append(("Fecha: " + str(factura.get("FECHA", "")), font_normal, "left", 0))
    lineas.append(("Cliente: " + nom_cli, font_normal, "left", 0))
    if ruc:
        lineas.append(("RUC/Cedula: " + ruc, font_normal, "left", 0))
    lineas.append(("", font_normal, "center", 2))

    # Separador antes de detalle
    sep = "+" + "-" * (ancho_util - 2) + "+"
    lineas.append((sep, font_mono, "center", 0))

    # Encabezado de columnas
    lineas.append(("CANT  ARTICULO                    PRECIO      TOTAL", font_mono_header, "left", 2))
    lineas.append((sep, font_mono, "center", 0))

    total_general = 0
    for item in detalle:
        subtotal = float(item.get("total", 0))
        cant = float(item.get("cantidad", 0))
        cant_show = int(cant) if cant == int(cant) else cant
        precio = float(item.get("precio", 0))
        total_general += subtotal

        nom = item.get("nombre", "")
        if len(nom) > 23:
            nom = nom[:23] + ".."

        # Formatear linea de detalle con columnas alineadas
        linea_det = f"{str(cant_show):<5} {nom:<28} {format_number(precio):>9}  {format_number(subtotal):>10}"
        lineas.append((linea_det, font_mono, "left", 0))

    lineas.append((sep, font_mono, "center", 2))
    lineas.append(("TOTAL:  " + format_number(total_general), font_total, "right", 2))
    lineas.append(("", font_normal, "center", 4))

    # "Son:" en letras
    son_texto = "Son: " + numero_letras(total_general)
    lineas.append((son_texto, font_mono, "left", 0))

    lineas.append((sep, font_mono, "center", 4))
    lineas.append(("", font_normal, "center", 2))
    lineas.append(("Gracias por su compra", font_normal, "center", 0))

    # --- Calcular alto total (pre-render para wrap de texto largo) ---
    # Necesitamos un canvas temporal para medir texto
    tmp_img = Image.new("RGB", (ancho, 100), "white")
    tmp_draw = ImageDraw.Draw(tmp_img)

    total_height = margen
    rendered_lines = []  # (list_of_sublines, font, align, extra_margin)

    for texto, fuente, align, extra in lineas:
        total_height += extra
        if not texto:
            total_height += line_height_small
            rendered_lines.append(([""], fuente, align, extra))
            continue

        # Verificar si necesita wrap
        bbox = tmp_draw.textbbox((0, 0), texto, font=fuente)
        tw = bbox[2] - bbox[0]
        if tw > ancho_util:
            sub_lines = wrap_text(texto, fuente, ancho_util, tmp_draw)
        else:
            sub_lines = [texto]

        for sl in sub_lines:
            total_height += line_height

        rendered_lines.append((sub_lines, fuente, align, extra))

    total_height += margen

    # --- Crear imagen final ---
    img = Image.new("RGB", (ancho, total_height), "#FFFFFF")
    draw = ImageDraw.Draw(img)

    # Borde
    draw.rectangle([0, 0, ancho - 1, total_height - 1], outline="#888888", width=2)

    # Linea decorativa superior
    draw.rectangle([0, 0, ancho - 1, 4], fill="#333333")

    y = margen + 4

    for sub_lines, fuente, align, extra in rendered_lines:
        y += extra
        for texto in sub_lines:
            if not texto:
                y += line_height_small
                continue

            bbox = draw.textbbox((0, 0), texto, font=fuente)
            tw = bbox[2] - bbox[0]

            if align == "center":
                x = (ancho - tw) // 2
            elif align == "right":
                x = ancho - margen - tw
            else:
                x = margen

            draw.text((x, y), texto, fill="#000000", font=fuente)
            y += line_height

    # Linea decorativa inferior
    draw.rectangle([0, total_height - 4, ancho - 1, total_height - 1], fill="#333333")

    # Exportar a JPEG en memoria
    buffer = io.BytesIO()
    img.save(buffer, format="JPEG", optimize=True, quality=85)
    return buffer.getvalue()


def main():
    """Punto de entrada CLI (llamado desde PHP wrapper)."""
    movifact = 0

    # Modo CLI: python generar_ticket_imagen.py 123
    if len(sys.argv) > 1:
        try:
            movifact = int(sys.argv[1])
        except ValueError:
            pass

    if not movifact:
        sys.stderr.write("Falta parametro movifact\n")
        sys.exit(1)

    jpeg_data = generar_ticket(movifact)

    if not jpeg_data:
        sys.stderr.write("Factura no encontrada\n")
        sys.exit(1)

    # Modo guardar archivo
    if len(sys.argv) > 2 and sys.argv[2] == "--save":
        filename = f"ticket_{movifact}.jpg"
        with open(filename, "wb") as f:
            f.write(jpeg_data)
        print(f"Imagen guardada: {filename}")
        return

    # Modo normal: escribir JPEG binario a stdout
    if sys.platform == "win32":
        import msvcrt
        msvcrt.setmode(sys.stdout.fileno(), os.O_BINARY)
    sys.stdout.buffer.write(jpeg_data)


if __name__ == "__main__":
    main()
