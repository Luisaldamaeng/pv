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

def action_migrate(filename, temp_json_file, tablename, overwrite=False):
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
        primary_keys = []
        for field in structure:
            mysql_name = field['mysql_name']
            mysql_type = field['mysql_type']
            is_pk = field.get('is_pk', False)
            columns_sql.append(f"`{mysql_name}` {mysql_type}")
            if is_pk:
                primary_keys.append(f"`{mysql_name}`")
        if primary_keys:
            columns_sql.append("PRIMARY KEY (" + ", ".join(primary_keys) + ")")
        create_table_query = f"CREATE TABLE IF NOT EXISTS `{tablename}` (\n  " + ",\n  ".join(columns_sql) + "\n);"
        
        connection = mysql.connector.connect(**MYSQL_CONFIG)
        cursor = connection.cursor()
        
        if overwrite:
            cursor.execute(f"DROP TABLE IF EXISTS `{tablename}`")
            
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

def action_alter_mysql_table(tablename, temp_json_file):
    if not os.path.exists(temp_json_file):
        print(json.dumps({"status": "error", "message": "No se encontró el archivo temporal de estructura."}))
        return
    connection = None
    try:
        with open(temp_json_file, 'r', encoding='utf-8') as f:
            structure = json.load(f)
            
        if not structure:
            print(json.dumps({"status": "error", "message": "Estructura vacía."}))
            return
            
        connection = mysql.connector.connect(**MYSQL_CONFIG)
        cursor = connection.cursor()
        
        clean_tablename = "".join(c if c.isalnum() else '_' for c in tablename)
        
        cursor.execute(f"SHOW KEYS FROM `{clean_tablename}` WHERE Key_name = 'PRIMARY'")
        current_pks_rows = cursor.fetchall()
        has_primary_key = len(current_pks_rows) > 0
        current_pk_columns = [f"`{row[4]}`" for row in current_pks_rows]
        
        alter_statements = []
        new_primary_keys = []
        
        for field in structure:
            old_name = field['old_name']
            new_name = field['new_name']
            f_type = field['type']
            
            # Sanitizar tipo en caso de error del frontend
            if f_type.startswith('('):
                f_type = f"VARCHAR{f_type}"
                
            is_null = "NULL" if field.get('is_null', True) else "NOT NULL"
            is_pk = field.get('is_pk', False)
            
            if not old_name:
                alter_statements.append(f"ADD COLUMN `{new_name}` {f_type} {is_null}")
            else:
                alter_statements.append(f"CHANGE COLUMN `{old_name}` `{new_name}` {f_type} {is_null}")
            
            if is_pk:
                new_primary_keys.append(f"`{new_name}`")
                
        alter_parts = alter_statements.copy()
        
        if set(current_pk_columns) != set(new_primary_keys):
            if has_primary_key:
                alter_parts.append("DROP PRIMARY KEY")
            if new_primary_keys:
                alter_parts.append("ADD PRIMARY KEY (" + ", ".join(new_primary_keys) + ")")
            
        alter_query = f"ALTER TABLE `{clean_tablename}`\n  " + ",\n  ".join(alter_parts) + ";"
        
        cursor.execute(alter_query)
        connection.commit()
        
        print(json.dumps({
            "status": "success",
            "message": f"Tabla `{clean_tablename}` modificada con éxito."
        }))
    except mysql.connector.Error as err:
        print(json.dumps({"status": "error", "message": f"Error de MySQL: {str(err)}"}))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al modificar tabla: {str(e)}"}))
    finally:
        if connection and connection.is_connected():
            cursor.close()
            connection.close()

def action_delete_mysql_record(tablename, temp_json_file):
    if not os.path.exists(temp_json_file):
        print(json.dumps({"status": "error", "message": "No se encontró el archivo de datos."}))
        return
    connection = None
    try:
        with open(temp_json_file, 'r', encoding='utf-8') as f:
            record_data = json.load(f)
            
        connection = mysql.connector.connect(**MYSQL_CONFIG)
        cursor = connection.cursor()
        
        clean_tablename = "".join(c if c.isalnum() else '_' for c in tablename)
        
        conditions = []
        values = []
        for k, v in record_data.items():
            if v is None:
                conditions.append(f"`{k}` IS NULL")
            else:
                conditions.append(f"`{k}` = %s")
                values.append(v)
                
        where_clause = " AND ".join(conditions)
        delete_query = f"DELETE FROM `{clean_tablename}` WHERE {where_clause} LIMIT 1"
        
        cursor.execute(delete_query, tuple(values))
        connection.commit()
        
        if cursor.rowcount == 0:
            print(json.dumps({
                "status": "error",
                "message": "No se encontró el registro exacto en la base de datos para eliminarlo."
            }))
        else:
            print(json.dumps({
                "status": "success",
                "message": f"Registro eliminado (filas afectadas: {cursor.rowcount})."
            }))
    except mysql.connector.Error as err:
        print(json.dumps({"status": "error", "message": f"Error de MySQL: {str(err)}"}))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al eliminar registro: {str(e)}"}))
    finally:
        if connection and connection.is_connected():
            cursor.close()
            connection.close()

def action_update_mysql_record(tablename, temp_json_file):
    if not os.path.exists(temp_json_file):
        print(json.dumps({"status": "error", "message": "No se encontró el archivo de datos."}))
        return
    connection = None
    try:
        with open(temp_json_file, 'r', encoding='utf-8') as f:
            data = json.load(f)
        
        original_data = data.get('original', {})
        new_data = data.get('new', {})
            
        connection = mysql.connector.connect(**MYSQL_CONFIG)
        cursor = connection.cursor()
        
        clean_tablename = "".join(c if c.isalnum() else '_' for c in tablename)
        
        # Construir WHERE con los valores originales
        conditions = []
        values = []
        for k, v in original_data.items():
            if v is None:
                conditions.append(f"`{k}` IS NULL")
            else:
                conditions.append(f"`{k}` = %s")
                values.append(v)
                
        where_clause = " AND ".join(conditions)
        
        # Construir SET con los nuevos valores
        set_parts = []
        set_values = []
        for k, v in new_data.items():
            set_parts.append(f"`{k}` = %s")
            set_values.append(v)
        
        if not set_parts:
            print(json.dumps({"status": "error", "message": "No hay datos para actualizar."}))
            return
            
        set_clause = ", ".join(set_parts)
        update_query = f"UPDATE `{clean_tablename}` SET {set_clause} WHERE {where_clause} LIMIT 1"
        
        cursor.execute(update_query, tuple(set_values) + tuple(values))
        connection.commit()
        
        if cursor.rowcount == 0:
            print(json.dumps({
                "status": "error",
                "message": "No se encontró el registro exacto en la base de datos para actualizarlo."
            }))
        else:
            print(json.dumps({
                "status": "success",
                "message": f"Registro actualizado (filas afectadas: {cursor.rowcount})."
            }))
    except mysql.connector.Error as err:
        print(json.dumps({"status": "error", "message": f"Error de MySQL: {str(err)}"}))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al actualizar registro: {str(e)}"}))
    finally:
        if connection and connection.is_connected():
            cursor.close()
            connection.close()

def action_get_mysql_tables():
    connection = None
    try:
        connection = mysql.connector.connect(**MYSQL_CONFIG)
        cursor = connection.cursor()
        cursor.execute("SHOW TABLES")
        tables = [row[0] for row in cursor.fetchall()]
        print(json.dumps({
            "status": "success",
            "tables": tables
        }))
    except mysql.connector.Error as err:
        print(json.dumps({"status": "error", "message": f"Error de MySQL: {str(err)}"}))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al listar tablas: {str(e)}"}))
    finally:
        if connection and connection.is_connected():
            cursor.close()
            connection.close()

def action_get_mysql_structure(tablename):
    connection = None
    try:
        connection = mysql.connector.connect(**MYSQL_CONFIG)
        cursor = connection.cursor()
        clean_tablename = "".join(c if c.isalnum() else '_' for c in tablename)
        cursor.execute(f"SHOW COLUMNS FROM `{clean_tablename}`")
        columns = cursor.fetchall()
        
        fields = []
        for col in columns:
            fields.append({
                "field": col[0],
                "type": col[1].decode('utf-8') if isinstance(col[1], bytes) else col[1],
                "null": col[2].decode('utf-8') if isinstance(col[2], bytes) else col[2],
                "key": col[3].decode('utf-8') if isinstance(col[3], bytes) else col[3],
                "default": col[4].decode('utf-8') if isinstance(col[4], bytes) else (col[4] if col[4] is not None else ""),
                "extra": col[5].decode('utf-8') if isinstance(col[5], bytes) else col[5]
            })
            
        print(json.dumps({
            "status": "success",
            "table_name": clean_tablename,
            "fields": fields
        }))
    except mysql.connector.Error as err:
        print(json.dumps({"status": "error", "message": f"Error de MySQL: {str(err)}"}))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al obtener estructura de tabla: {str(e)}"}))
    finally:
        if connection and connection.is_connected():
            cursor.close()
            connection.close()

def action_get_mysql_data(tablename, limit=100):
    connection = None
    try:
        connection = mysql.connector.connect(**MYSQL_CONFIG)
        cursor = connection.cursor(dictionary=True)
        clean_tablename = "".join(c if c.isalnum() else '_' for c in tablename)
        cursor.execute(f"SELECT * FROM `{clean_tablename}` LIMIT {int(limit)}")
        records = cursor.fetchall()
        
        import decimal
        # Clean data for JSON serialization
        clean_records = []
        for row in records:
            clean_row = {}
            for k, v in row.items():
                if isinstance(v, str):
                    clean_row[k] = v  # No hacemos strip() para no perder exactitud al borrar
                elif hasattr(v, 'isoformat'):
                    clean_row[k] = str(v) # Usamos str() que da formato MySQL (YYYY-MM-DD HH:MM:SS)
                elif isinstance(v, decimal.Decimal):
                    clean_row[k] = str(v) # Evitamos perder precisión de float
                elif isinstance(v, bytes):
                    clean_row[k] = v.decode('utf-8', errors='replace')
                else:
                    clean_row[k] = v
            clean_records.append(clean_row)
            
        print(json.dumps({
            "status": "success",
            "table_name": clean_tablename,
            "data": clean_records
        }))
    except mysql.connector.Error as err:
        print(json.dumps({"status": "error", "message": f"Error de MySQL: {str(err)}"}))
    except Exception as e:
        print(json.dumps({"status": "error", "message": f"Error al obtener registros: {str(e)}"}))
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
        overwrite = '--overwrite' in sys.argv
        action_migrate(sys.argv[2], sys.argv[3], sys.argv[4], overwrite)
    elif arg == '--alter-mysql-table' and len(sys.argv) >= 4:
        action_alter_mysql_table(sys.argv[2], sys.argv[3])
    elif arg == '--delete-mysql-record' and len(sys.argv) >= 4:
        action_delete_mysql_record(sys.argv[2], sys.argv[3])
    elif arg == '--update-mysql-record' and len(sys.argv) >= 4:
        action_update_mysql_record(sys.argv[2], sys.argv[3])
    elif arg == '--get-mysql-tables':
        action_get_mysql_tables()
    elif arg == '--get-mysql-structure' and len(sys.argv) >= 3:
        action_get_mysql_structure(sys.argv[2])
    elif arg == '--get-mysql-data' and len(sys.argv) >= 3:
        action_get_mysql_data(sys.argv[2])
    else:
        print(json.dumps({"status": "error", "message": f"Argumentos inválidos: {sys.argv}"}))

if __name__ == '__main__':
    main()