<?php
// config/database.php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'sistema_tickets';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Para usar caracteres especiales
$conn->set_charset("utf8");
?>