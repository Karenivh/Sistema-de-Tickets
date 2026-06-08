<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}
include 'config/database.php';

$id = $_GET['id'];

$sql = "SELECT t.*, u.nombre as usuario_nombre, a.nombre as asignado_nombre 
        FROM tickets t 
        LEFT JOIN usuarios u ON t.usuario_id = u.id 
        LEFT JOIN usuarios a ON t.asignado_a = a.id 
        WHERE t.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$ticket = $stmt->get_result()->fetch_assoc();

$resp_sql = "SELECT r.*, u.nombre as autor_nombre 
             FROM respuestas r 
             LEFT JOIN usuarios u ON r.usuario_id = u.id 
             WHERE r.ticket_id = ? 
             ORDER BY r.creado_en ASC";
$stmt = $conn->prepare($resp_sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$respuestas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ticket['respuestas'] = array_map(function($r) {
    return [
        'autor' => $r['autor_nombre'] ?? 'Sistema',
        'fecha' => date('d/m/Y H:i', strtotime($r['creado_en'])),
        'mensaje' => $r['mensaje']
    ];
}, $respuestas);

$ticket['fecha'] = date('d/m/Y H:i', strtotime($ticket['creado_en']));

echo json_encode($ticket);
?>