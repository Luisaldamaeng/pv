#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Script para inyectar favicon.ico en archivos HTML/PHP con interfaz visual.
"""

import os
import re
import sys

WORKSPACE_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "..", "..", ".."))

def obtener_archivos_menu(menu_path):
    archivos = set()
    if not os.path.exists(menu_path):
        return archivos
    
    with open(menu_path, 'r', encoding='utf-8', errors='ignore') as f:
        content = f.read()
    
    # Buscar patrones tipo /PV/archivo.ext o /libreta/archivo.ext
    matches = re.findall(r"window\.open\(['\"]([^'\"]+)['\"]", content)
    for m in matches:
        clean_path = m.split('?')[0].split('#')[0]
        if clean_path.startswith('/PV/'):
            filename = clean_path.replace('/PV/', '')
            archivos.add(os.path.join(WORKSPACE_DIR, filename))
        elif clean_path.startswith('/libreta/'):
            filename = clean_path.replace('/libreta/', '')
            parent_htdocs = os.path.abspath(os.path.join(WORKSPACE_DIR, '..'))
            archivos.add(os.path.join(parent_htdocs, 'libreta', filename))
        elif not clean_path.startswith('http'):
            archivos.add(os.path.join(WORKSPACE_DIR, clean_path.lstrip('/')))
            
    return archivos

def procesar_archivo(file_path):
    if not os.path.exists(file_path):
        return False, "Archivo no encontrado"
    
    try:
        with open(file_path, 'r', encoding='utf-8', errors='ignore') as f:
            content = f.read()
    except Exception as e:
        return False, f"Error de lectura: {e}"
    
    # Comprobar si ya tiene favicon
    if re.search(r'<link[^>]+rel=["\'](?:shortcut )?icon["\']', content, re.IGNORECASE):
        return False, "Ya tiene favicon"
    
    # Comprobar si tiene etiqueta <head>
    head_match = re.search(r'(<head[^>]*>)', content, re.IGNORECASE)
    if not head_match:
        return False, "No tiene etiqueta <head>"
    
    # Determinar ruta relativa de favicon segun ubicacion
    favicon_tag = '\n  <link rel="icon" href="favicon.ico" type="image/x-icon">'
    
    # Insertar despues de <head> o despues de <meta charset...>
    meta_charset = re.search(r'(<meta\s+charset=[^>]+>)', content, re.IGNORECASE)
    if meta_charset:
        insert_pos = meta_charset.end()
        new_content = content[:insert_pos] + favicon_tag + content[insert_pos:]
    else:
        insert_pos = head_match.end()
        new_content = content[:insert_pos] + favicon_tag + content[insert_pos:]
    
    try:
        with open(file_path, 'w', encoding='utf-8') as f:
            f.write(new_content)
        return True, "Favicon inyectado correctamente"
    except Exception as e:
        return False, f"Error al escribir: {e}"

def main():
    print(f"Buscando archivos con interfaz en workspace: {WORKSPACE_DIR}")
    
    menu_file = os.path.join(WORKSPACE_DIR, "menu.html")
    archivos_objetivo = obtener_archivos_menu(menu_file)
    
    # Anadir tambien archivos HTML y PHP en el workspace que tengan <head> y <body>
    for root, dirs, files in os.walk(WORKSPACE_DIR):
        # Ignorar carpetas ocultas o de dependencias
        dirs[:] = [d for d in dirs if not d.startswith('.') and d not in ['vendor', 'node_modules', 'FacturaXML', 'scriptemp']]
        for file in files:
            if file.endswith(('.html', '.php')):
                full_path = os.path.join(root, file)
                try:
                    with open(full_path, 'r', encoding='utf-8', errors='ignore') as f:
                        snippet = f.read(1500)
                        if '<head' in snippet.lower() and ('<body' in snippet.lower() or '<title' in snippet.lower()):
                            archivos_objetivo.add(full_path)
                except:
                    pass
    
    modificados = 0
    ya_tenian = 0
    omitidos = 0
    
    print("\n--- Procesando Archivos ---")
    for fpath in sorted(archivos_objetivo):
        rel_name = os.path.relpath(fpath, WORKSPACE_DIR) if fpath.startswith(WORKSPACE_DIR) else fpath
        success, msg = procesar_archivo(fpath)
        if success:
            print(f"[OK] Modificado: {rel_name}")
            modificados += 1
        elif msg == "Ya tiene favicon":
            print(f"[--] Ya tenia favicon: {rel_name}")
            ya_tenian += 1
        else:
            print(f"[SKIP] Omitido ({msg}): {rel_name}")
            omitidos += 1
            
    print(f"\nResumen: {modificados} modificados, {ya_tenian} ya con favicon, {omitidos} omitidos.")

if __name__ == "__main__":
    main()
