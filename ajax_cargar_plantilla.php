<?php
include('includes/auth.php');
include('config/database.php');

redirectIfNotLoggedIn();

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'ID no proporcionado']);
    exit();
}

$id = (int)$_GET['id'];

$database = new Database();
$db = $database->getConnection();

try {
    $query = "SELECT nombre, contenido FROM plantillas_documentos WHERE id = :id AND activo = 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();

    $plantilla = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($plantilla) {
        echo json_encode([
            'success' => true,
            'nombre' => $plantilla['nombre'],
            'contenido' => $plantilla['contenido']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Plantilla no encontrada o inactiva']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Error de base de datos: ' . $e->getMessage()]);
}
?>