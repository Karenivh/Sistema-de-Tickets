<?php
session_start();
if($_SESSION['user_role'] != 'admin') {
    header('Location: index.php');
    exit();
}
include 'config/database.php';

$ticket_id = $_POST['ticket_id'];
$soporte_id = $_POST['soporte_id'];

$sql = "UPDATE tickets SET asignado_a = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $soporte_id, $ticket_id);
$stmt->execute();

// Registrar asignación
$soporte = $conn->query("SELECT nombre FROM usuarios WHERE id = $soporte_id")->fetch_assoc();
$mensaje = "Ticket asignado a " . $soporte['nombre'];
$sql_resp = "INSERT INTO respuestas (ticket_id, mensaje) VALUES (?, ?)";
$stmt_resp = $conn->prepare($sql_resp);
$stmt_resp->bind_param("is", $ticket_id, $mensaje);
$stmt_resp->execute();

header('Location: index.php');
?>