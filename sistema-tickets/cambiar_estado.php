<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}
include 'config/database.php';

$ticket_id = $_POST['ticket_id'];
$estado = $_POST['estado'];

$sql = "UPDATE tickets SET estado = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $estado, $ticket_id);
$stmt->execute();

// Registrar cambio como respuesta del sistema
$mensaje = "Estado cambiado a '" . $estado . "' por " . $_SESSION['user_name'];
$sql_resp = "INSERT INTO respuestas (ticket_id, mensaje) VALUES (?, ?)";
$stmt_resp = $conn->prepare($sql_resp);
$stmt_resp->bind_param("is", $ticket_id, $mensaje);
$stmt_resp->execute();

echo json_encode(['success' => true]);
?>