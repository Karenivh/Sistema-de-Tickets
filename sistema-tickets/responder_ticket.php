<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}
include 'config/database.php';

$ticket_id = $_POST['ticket_id'];
$mensaje = $_POST['mensaje'];
$usuario_id = $_SESSION['user_id'];

$sql = "INSERT INTO respuestas (ticket_id, usuario_id, mensaje) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iis", $ticket_id, $usuario_id, $mensaje);
$stmt->execute();

// Si el ticket estaba abierto, pasar a proceso
$conn->query("UPDATE tickets SET estado = 'proceso' WHERE id = $ticket_id AND estado = 'abierto'");

echo json_encode(['success' => true]);
?>