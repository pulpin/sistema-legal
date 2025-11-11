<?php
include('includes/auth.php');
include('config/database.php');

redirectIfNotLoggedIn();

header('Content-Type: application/json');

if (!isset($_GET['expediente_id'])) {
    echo json_encode([]);
    exit();
}

$expediente_id = (int)$_GET['expediente_id'];

$database = new Database();
$db = $database->getConnection();

$query = "SELECT id, tipo_movimiento, fecha_movimiento, descripcion 
          FROM movimientos 
          WHERE expediente_id = :expediente_id 
          ORDER BY fecha_movimiento DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':expediente_id', $expediente_id);
$stmt->execute();

$movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($movimientos);
?>