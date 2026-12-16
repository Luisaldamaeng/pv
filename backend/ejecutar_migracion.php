<?php
/**
 * Script Enrutador / API para la Migración de Archivos DBF a MySQL.
 * 
 * Este archivo actúa como un puente (wrapper) entre la interfaz web en HTML/JS 
 * y el script de backend en Python (`migrar_estructura.py`). 
 * Recibe peticiones HTTP POST, ejecuta los comandos correspondientes de Python en el 
 * sistema operativo a través de `shell_exec`, y devuelve los resultados en formato JSON.
 */

// Eliminar el límite de tiempo de ejecución de PHP.
// Esto es crucial para la migración de archivos DBF grandes, ya que la inserción
// masiva de cientos de miles de registros puede tardar varios minutos y PHP
// cortaría la conexión por defecto a los 30 segundos.
set_time_limit(0);

// Forzar que la respuesta del script sea siempre en formato JSON.
header('Content-Type: application/json');

// Función helper para asegurar que la salida del comando sea UTF-8 válido.
function clean_output_utf8($output) {
    if ($output === null || $output === false) {
        return '';
    }
    if (mb_check_encoding($output, 'UTF-8')) {
        return $output;
    }
    // En entornos Windows, la salida redirigida suele venir en Windows-1252.
    return mb_convert_encoding($output, 'UTF-8', 'Windows-1252');
}

// --- 1. RECEPCIÓN DE DATOS ---
// Obtener los datos enviados por la interfaz (fetch) mediante POST.
// $action define qué tarea realizará el script (browse, get_structure, edit_dbf_header, migrate).
$action = isset($_POST['action']) ? $_POST['action'] : '';

// $filename contiene la ruta absoluta del archivo DBF (ej. C:\ruta\archivo.dbf).
$filename = isset($_POST['file']) ? trim($_POST['file']) : '';

// --- 2. CONFIGURACIÓN DEL ENTORNO ---
// Es vital utilizar la ruta absoluta al ejecutable de Python dentro del entorno virtual (.venv).
// Si usáramos solo 'python', el sistema podría usar una instalación global que no tenga
// las librerías requeridas instaladas (dbfread, mysql-connector-python, dbf).
$python_exe = __DIR__ . '/.venv/Scripts/python.exe';

// Ruta absoluta al script de Python que hace el trabajo pesado.
$script_path = dirname(__DIR__) . '/python/migrar_estructura.py';

// --- 3. VALIDACIÓN INICIAL ---
if (!$action) {
    echo json_encode(['status' => 'error', 'message' => 'Falta el parámetro de acción.']);
    exit;
}

// --- 4. MANEJO DE ACCIONES (RUTEO) ---

/**
 * ACCIÓN: 'browse'
 * 
 * Abre el explorador nativo de archivos de Windows (usando tkinter en Python)
 * para que el usuario seleccione el archivo .dbf de forma visual.
 */
if ($action === 'browse') {
    // Construir el comando. Se usa escapeshellarg para prevenir inyección de comandos.
    // El "2>&1" redirige los errores estándar (stderr) a la salida estándar (stdout) para poder leerlos.
    $cmd = sprintf('%s %s --browse 2>&1', escapeshellarg($python_exe), escapeshellarg($script_path));
    $output = clean_output_utf8(shell_exec($cmd));
    
    // Verificamos si Python devolvió un JSON válido.
    $json = json_decode($output, true);
    if ($json) {
        echo $output;
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al abrir el explorador:\n" . $output]);
    }
    exit;
}

// Para todas las siguientes acciones, la ruta del archivo ($filename) es obligatoria, excepto para estas excepciones.
if (!$filename && $action !== 'get_mysql_tables' && $action !== 'alter_mysql_table' && $action !== 'delete_mysql_record') {
    echo json_encode(['status' => 'error', 'message' => 'Falta el parámetro file requerido para esta acción.']);
    exit;
}

/**
 * ACCIÓN: 'get_structure'
 * 
 * Lee la estructura del DBF (sus columnas, tipos y longitudes) y devuelve 
 * un JSON con los campos listos para que la interfaz web los muestre en una tabla.
 */
if ($action === 'get_structure') {
    $include_data = isset($_POST['include_data']) ? $_POST['include_data'] : 'false';
    if ($include_data === 'true') {
        $cmd = sprintf('%s %s --get-structure %s --include-data 2>&1', escapeshellarg($python_exe), escapeshellarg($script_path), escapeshellarg($filename));
    } else {
        $cmd = sprintf('%s %s --get-structure %s 2>&1', escapeshellarg($python_exe), escapeshellarg($script_path), escapeshellarg($filename));
    }
    $output = clean_output_utf8(shell_exec($cmd));
    
    $json = json_decode($output, true);
    if ($json) {
        echo $output; // Si es un JSON válido generado por Python, lo retransmitimos directo a JS.
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al procesar DBF. Salida del script:\n" . $output]);
    }
    exit;

/**
 * ACCIÓN: 'edit_dbf_header'
 * 
 * Renombra los campos (columnas) internamente en el archivo DBF original.
 */
} elseif ($action === 'edit_dbf_header') {
    $edits = isset($_POST['edits']) ? $_POST['edits'] : '';
    
    if (!$edits) {
        echo json_encode(['status' => 'error', 'message' => 'Falta la estructura JSON de ediciones.']);
        exit;
    }
    
    // GUARDADO EN ARCHIVO TEMPORAL:
    // En lugar de pasar un string JSON muy largo por la línea de comandos de Windows 
    // (lo cual rompería las comillas dobles y el formato), guardamos el JSON en un 
    // archivo temporal y le pasamos solo la ruta de ese archivo al script de Python.
    $temp_json_file = tempnam(sys_get_temp_dir(), 'dbf_edits_');
    file_put_contents($temp_json_file, $edits);
    
    $cmd = sprintf('%s %s --edit-header %s %s 2>&1', 
        escapeshellarg($python_exe), 
        escapeshellarg($script_path), 
        escapeshellarg($filename),
        escapeshellarg($temp_json_file)
    );
    
    $output = clean_output_utf8(shell_exec($cmd));
    
    // Eliminamos el archivo temporal para no dejar basura en el servidor.
    @unlink($temp_json_file);
    
    $json = json_decode($output, true);
    if ($json) {
        echo $output;
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al editar DBF. Salida del script:\n" . $output]);
    }
    exit;

/**
 * ACCIÓN: 'migrate'
 * 
 * Proceso final de migración. Crea la nueva tabla en MySQL (si no existe) usando la 
 * estructura mapeada por el usuario en la web y luego extrae los datos del DBF para 
 * insertarlos en la nueva tabla de MySQL.
 */
} elseif ($action === 'migrate') {
    $structure = isset($_POST['structure']) ? $_POST['structure'] : '';
    $table_name = isset($_POST['table_name']) ? trim($_POST['table_name']) : '';
    $overwrite = isset($_POST['overwrite']) && $_POST['overwrite'] === 'true' ? '--overwrite' : '';
    
    if (!$structure) {
        echo json_encode(['status' => 'error', 'message' => 'Falta la estructura JSON.']);
        exit;
    }
    
    // Archivo temporal para evitar los límites de tamaño y problemas de comillas del CMD en Windows.
    $temp_json_file = tempnam(sys_get_temp_dir(), 'dbf_json_');
    file_put_contents($temp_json_file, $structure);
    
    if ($overwrite) {
        $cmd = sprintf('%s %s --migrate %s %s %s %s 2>&1', 
            escapeshellarg($python_exe), 
            escapeshellarg($script_path), 
            escapeshellarg($filename),
            escapeshellarg($temp_json_file),
            escapeshellarg($table_name),
            escapeshellarg($overwrite)
        );
    } else {
        $cmd = sprintf('%s %s --migrate %s %s %s 2>&1', 
            escapeshellarg($python_exe), 
            escapeshellarg($script_path), 
            escapeshellarg($filename),
            escapeshellarg($temp_json_file),
            escapeshellarg($table_name)
        );
    }
    
    $output = clean_output_utf8(shell_exec($cmd));
    @unlink($temp_json_file); 
    
    $json = json_decode($output, true);
    if ($json) {
        echo $output; 
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error en migración. Salida del script:\n" . $output]);
    }
    exit;
} elseif ($action === 'alter_mysql_table') {
    $structure = isset($_POST['structure']) ? $_POST['structure'] : '';
    $table_name = isset($_POST['table_name']) ? trim($_POST['table_name']) : '';
    
    if (!$structure || !$table_name) {
        echo json_encode(['status' => 'error', 'message' => 'Falta la estructura JSON o el nombre de tabla.']);
        exit;
    }
    
    $temp_json_file = tempnam(sys_get_temp_dir(), 'mysql_alter_');
    file_put_contents($temp_json_file, $structure);
    
    $cmd = sprintf('%s %s --alter-mysql-table %s %s 2>&1', 
        escapeshellarg($python_exe), 
        escapeshellarg($script_path), 
        escapeshellarg($table_name),
        escapeshellarg($temp_json_file)
    );
    
    $output = clean_output_utf8(shell_exec($cmd));
    @unlink($temp_json_file);
    
    $json = json_decode($output, true);
    if ($json) {
        echo $output;
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al modificar la tabla MySQL. Salida:\n" . $output]);
    }
    exit;
} elseif ($action === 'delete_mysql_record') {
    $table_name = isset($_POST['table_name']) ? trim($_POST['table_name']) : '';
    $record_data = isset($_POST['record_data']) ? $_POST['record_data'] : '';
    
    if (!$table_name || !$record_data) {
        echo json_encode(['status' => 'error', 'message' => 'Faltan datos para eliminar.']);
        exit;
    }
    
    $temp_json_file = tempnam(sys_get_temp_dir(), 'mysql_del_');
    file_put_contents($temp_json_file, $record_data);
    
    $cmd = sprintf('%s %s --delete-mysql-record %s %s 2>&1', 
        escapeshellarg($python_exe), 
        escapeshellarg($script_path), 
        escapeshellarg($table_name),
        escapeshellarg($temp_json_file)
    );
    
    $output = clean_output_utf8(shell_exec($cmd));
    @unlink($temp_json_file);
    
    $json = json_decode($output, true);
    if ($json) {
        echo $output;
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al eliminar registro. Salida:\n" . $output]);
    }
    exit;
} elseif ($action === 'update_mysql_record') {
    $table_name = isset($_POST['table_name']) ? trim($_POST['table_name']) : '';
    $record_data = isset($_POST['record_data']) ? $_POST['record_data'] : '';
    
    if (!$table_name || !$record_data) {
        echo json_encode(['status' => 'error', 'message' => 'Faltan datos para actualizar.']);
        exit;
    }
    
    $temp_json_file = tempnam(sys_get_temp_dir(), 'mysql_upd_');
    file_put_contents($temp_json_file, $record_data);
    
    $cmd = sprintf('%s %s --update-mysql-record %s %s 2>&1', 
        escapeshellarg($python_exe), 
        escapeshellarg($script_path), 
        escapeshellarg($table_name),
        escapeshellarg($temp_json_file)
    );
    
    $output = clean_output_utf8(shell_exec($cmd));
    @unlink($temp_json_file);
    
    $json = json_decode($output, true);
    if ($json) {
        echo $output;
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al actualizar registro. Salida:\n" . $output]);
    }
    exit;
} elseif ($action === 'get_mysql_tables') {
    $cmd = sprintf('%s %s --get-mysql-tables 2>&1', escapeshellarg($python_exe), escapeshellarg($script_path));
    $output = clean_output_utf8(shell_exec($cmd));
    $json = json_decode($output, true);
    if ($json) {
        echo $output;
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al obtener tablas. Salida:\n" . $output]);
    }
    exit;
} elseif ($action === 'get_mysql_structure') {
    if (!$filename) {
        echo json_encode(['status' => 'error', 'message' => 'Falta el nombre de la tabla MySQL.']);
        exit;
    }
    $cmd = sprintf('%s %s --get-mysql-structure %s 2>&1', escapeshellarg($python_exe), escapeshellarg($script_path), escapeshellarg($filename));
    $output = clean_output_utf8(shell_exec($cmd));
    $json = json_decode($output, true);
    if ($json) {
        echo $output;
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al obtener estructura de tabla. Salida:\n" . $output]);
    }
    exit;
} elseif ($action === 'get_mysql_data') {
    if (!$filename) {
        echo json_encode(['status' => 'error', 'message' => 'Falta el nombre de la tabla MySQL.']);
        exit;
    }
    $cmd = sprintf('%s %s --get-mysql-data %s 2>&1', escapeshellarg($python_exe), escapeshellarg($script_path), escapeshellarg($filename));
    $output = clean_output_utf8(shell_exec($cmd));
    $json = json_decode($output, true);
    if ($json) {
        echo $output;
    } else {
        echo json_encode(['status' => 'error', 'message' => "Error al obtener datos de tabla. Salida:\n" . $output]);
    }
    exit;
} else {
    // Si la acción enviada no existe en los if/else.
    echo json_encode(['status' => 'error', 'message' => 'Acción no válida.']);
    exit;
}
?>
