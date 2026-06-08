<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
include 'config/database.php';

$titulo = $_POST['titulo'];
$descripcion = $_POST['descripcion'];
$prioridad = $_POST['prioridad'];
$usuario_id = $_SESSION['user_id'];

$sql = "INSERT INTO tickets (titulo, descripcion, prioridad, usuario_id) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssi", $titulo, $descripcion, $prioridad, $usuario_id);
$stmt->execute();

header('Location: index.php');
?>