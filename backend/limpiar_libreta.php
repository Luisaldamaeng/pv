<?php
// --- CONFIGURACIÃ“N DE LA BASE DE DATOS ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "pv";

// Crear conexiÃ³n
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexiÃ³n
if ($conn->connect_error) {
    die("Error de ConexiÃ³n: " . $conn->connect_error);
}

// Truncar la tabla 'libreta'
$sql = "TRUNCATE TABLE libreta";

if ($conn->query($sql) === TRUE) {
    echo "Tabla 'libreta' limpiada exitosamente.";
} else {
    echo "Error al limpiar la tabla: " . $conn->error;
}

$conn->close();
?>