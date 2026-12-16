<?php
$conn = new mysqli('localhost', 'root', '', 'pv');
if ($conn->connect_error) { die('Connection failed: ' . $conn->connect_error); }
$tables = $conn->query('SHOW TABLES');
echo "Tables:\n";
while ($row = $tables->fetch_array()) {
    echo $row[0] . "\n";
}
$conn->close();
