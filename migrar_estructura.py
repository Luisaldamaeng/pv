import dbfread
import mysql.connector
import os
import sys
import json
import shutil
import dbf
import tkinter as tk
from tkinter import filedialog

# --- CONFIGURACIÓN ---
MYSQL_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'pv'
}
# --- FIN DE LA CONFIGURACIÓN ---

DBF_TO_MYSQL_TYPEMAP = {
    'C': 'VARCHAR',   # Character -> VARCHAR(n)
    'N': 'DECIMAL',   # Numeric -> DECIMAL(width, precision)
    'F': 'FLOAT',     # Float -> FLOAT
    'D': 'DATE',      # Date -> DATE
    'T': 'DATETIME',  # DateTime -> DATETIME
    'L': 'BOOLEAN',   # Logical -> BOOLEAN (o TINYINT(1))
    'M': 'TEXT',      # Memo -> TEXT
}

def get_table_name_from_dbf(file_path):
    """Extrae un nombre de tabla válido del nombre del archivo DBF."""
    base_name = os.path.basename(file_path)
    table_name, _ = os.path.splitext(base_name)
    return "".join(c if c.isalnum() else '_' for c in table_name)

def action_browse():
    try:
        root = tk.Tk()
        root.withdraw()
        root.attributes("-topmost", True)
        file_path = filedialog.askopenfilename(
            title="Seleccionar archivo DBF",
            filetypes=[("Archivos DBF", "*.dbf"), ("Todos los archivos", "*.*")]
        )
        if file_path:
            print(json.dumps({"status": "success", "path": os.path.abspath(file_path)}))
        else:
            print(json.dumps({"status": "error", "message": "Selección cancelada por el usuario."}))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al abrir el explorador de archivos: {str(e)}"}))

def action_get_structure(filename, include_data=False):
    if not os.path.exists(filename):
        print(json.dumps({"status": "error", "message": f"El archivo '{filename}' no existe."}))
        return
    try:
        dbf_table = dbfread.DBF(filename, load=False)
        fields = []
        for field in dbf_table.fields:
            dbf_type = field.type
            if dbf_type in DBF_TO_MYSQL_TYPEMAP:
                mysql_type = DBF_TO_MYSQL_TYPEMAP[dbf_type]
                if mysql_type == 'VARCHAR':
                    mysql_type = f"VARCHAR({field.length})"
                elif mysql_type == 'DECIMAL':
                    mysql_type = f"DECIMAL({field.length}, {field.decimal_count})"
            else:
                mysql_type = "VARCHAR(255)"
                
            fields.append({
                "dbf_name": field.name,
                "dbf_type": field.type,
                "dbf_length": field.length if hasattr(field, 'length') else None,
                "dbf_decimal": field.decimal_count if hasattr(field, 'decimal_count') else None,
                "mysql_name": "".join(c if c.isalnum() else '_' for c in field.name).lower(),
                "mysql_type": mysql_type
            })
            
        response_data = {
            "status": "success",
            "table_name": get_table_name_from_dbf(filename),
            "fields": fields
        }
        
        if include_data:
            preview_records = []
            count = 0
            # Leemos los primeros 15 registros de manera eficiente sin cargar todo el archivo a memoria
            for record in dbfread.DBF(filename):
                if count >= 15:
                    break
                clean_rec = {}
                for k, v in record.items():
                    if isinstance(v, str):
                        clean_rec[k] = v.strip()
                    elif hasattr(v, 'isoformat'):
                        clean_rec[k] = v.isoformat()
                    elif isinstance(v, bytes):
                        clean_rec[k] = v.decode('utf-8', errors='replace')
                    else:
                        clean_rec[k] = v
                preview_records.append(clean_rec)
                count += 1
            response_data["preview_data"] = preview_records
            
        print(json.dumps(response_data))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al leer la estructura del DBF: {str(e)}"}))

def action_edit_header(filename, temp_json_file):
    if not os.path.exists(filename):
        print(json.dumps({"status": "error", "message": f"El archivo '{filename}' no existe."}))
        return
    if not os.path.exists(temp_json_file):
        print(json.dumps({"status": "error", "message": "No se encontró el archivo temporal de ediciones."}))
        return
    try:
        with open(temp_json_file, 'r', encoding='utf-8') as f:
            edits = json.load(f)
        if not edits:
            print(json.dumps({"status": "error", "message": "No hay ediciones que aplicar."}))
            return
            
        backup_file = filename + ".bak"
        shutil.copy2(filename, backup_file)
        
        table = dbf.Table(filename)
        table.open(mode=dbf.READ_WRITE)
        try:
            for edit in edits:
                old_name = edit['old_name']
                new_name = edit['new_name']
                table.rename_field(old_name, new_name)
        finally:
            table.close()
            
        print(json.dumps({
            "status": "success",
            "message": f"Cabecera del DBF modificada con éxito. Se modificaron {len(edits)} campos. Respaldo creado en: {os.path.basename(backup_file)}"
        }))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al modificar la cabecera del DBF: {str(e)}"}))

def action_migrate(filename, temp_json_file, tablename):
    if not os.path.exists(filename):
        print(json.dumps({"status": "error", "message": f"El archivo '{filename}' no existe."}))
        return
    if not os.path.exists(temp_json_file):
        print(json.dumps({"status": "error", "message": "No se encontró el archivo temporal de estructura."}))
        return
    connection = None
    try:
        with open(temp_json_file, 'r', encoding='utf-8') as f:
            structure = json.load(f)
        if not structure:
            print(json.dumps({"status": "error", "message": "Estructura de migración vacía."}))
            return
            
        columns_sql = []
        for field in structure:
            mysql_name = field['mysql_name']
            mysql_type = field['mysql_type']
            columns_sql.append(f"`{mysql_name}` {mysql_type}")
        create_table_query = f"CREATE TABLE IF NOT EXISTS `{tablename}` (\n  " + ",\n  ".join(columns_sql) + "\n);"
        
        connection = mysql.connector.connect(**MYSQL_CONFIG)
        cursor = connection.cursor()
        cursor.execute(create_table_query)
        connection.commit()
        
        dbf_data = dbfread.DBF(filename)
        
        dbf_field_names = [field['dbf_name'] for field in structure]
        mysql_field_names = [f"`{field['mysql_name']}`" for field in structure]
        
        placeholders = ", ".join(["%s"] * len(dbf_field_names))
        columns_list = ", ".join(mysql_field_names)
        insert_sql = f"INSERT INTO `{tablename}` ({columns_list}) VALUES ({placeholders})"
        
        records_to_insert = []
        for record in dbf_data:
            values = []
            for name in dbf_field_names:
                val = record[name]
                if isinstance(val, str):
                    val = val.strip()
                values.append(val)
            records_to_insert.append(tuple(values))
            
        inserted_count = 0
        if records_to_insert:
            batch_size = 1000
            for i in range(0, len(records_to_insert), batch_size):
                batch = records_to_insert[i:i+batch_size]
                cursor.executemany(insert_sql, batch)
                connection.commit()
                inserted_count += len(batch)
                
        print(json.dumps({
            "status": "success",
            "message": f"Migración completada con éxito. Tabla `{tablename}` creada/verificada. Se insertaron {inserted_count} registros."
        }))
    except mysql.connector.Error as err:
        print(json.dumps({"status": "error", "message": f"Error de MySQL: {str(err)}"}))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error durante la migración: {str(e)}"}))
    finally:
        if connection and connection.is_connected():
            cursor.close()
            connection.close()

def main():
    if len(sys.argv) < 2:
        # Modo por defecto original (sin argumentos, mantiene comportamiento previo de migración automática)
        print("Uso CLI interactivo: python migrar_estructura.py <argumentos>")
        print("Modo automático activado (usando ruta por defecto)...")
        # Para compatibilidad, si existe el archivo por defecto lo migramos, si no mostramos error.
        default_file = r'C:\xampp\htdocs\pv\producto.dbf'
        if os.path.exists(default_file):
            # Crear estructura temporal y migrar usando mysql por defecto
            temp_json_file = "temp_migrate_structure.json"
            try:
                dbf_table = dbfread.DBF(default_file, load=False)
                structure = []
                for field in dbf_table.fields:
                    dbf_type = field.type
                    mysql_type = DBF_TO_MYSQL_TYPEMAP.get(dbf_type, "VARCHAR(255)")
                    if mysql_type == 'VARCHAR':
                        mysql_type = f"VARCHAR({field.length})"
                    elif mysql_type == 'DECIMAL':
                        mysql_type = f"DECIMAL({field.length}, {field.decimal_count})"
                    
                    structure.append({
                        "dbf_name": field.name,
                        "mysql_name": "".join(c if c.isalnum() else '_' for c in field.name).lower(),
                        "mysql_type": mysql_type
                    })
                with open(temp_json_file, 'w', encoding='utf-8') as f:
                    json.dump(structure, f)
                
                action_migrate(default_file, temp_json_file, "producto")
            finally:
                if os.path.exists(temp_json_file):
                    os.remove(temp_json_file)
        else:
            print(f"ERROR: No se encontró el archivo DBF por defecto en '{default_file}'")
        return

    arg = sys.argv[1]
    if arg == '--browse':
        action_browse()
    elif arg == '--get-structure' and len(sys.argv) >= 3:
        include_data = '--include-data' in sys.argv
        action_get_structure(sys.argv[2], include_data)
    elif arg == '--edit-header' and len(sys.argv) >= 4:
        action_edit_header(sys.argv[2], sys.argv[3])
    elif arg == '--migrate' and len(sys.argv) >= 5:
        action_migrate(sys.argv[2], sys.argv[3], sys.argv[4])
    else:
        print(json.dumps({"status": "error", "message": f"Argumentos inválidos: {sys.argv}"}))

if __name__ == '__main__':
    main()