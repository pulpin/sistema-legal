<?php
include('includes/auth.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "ID de audiencia no especificado";
    header("Location: audiencias.php");
    exit();
}

$audiencia_id = (int)$_GET['id'];
$database = new Database();
$db = $database->getConnection();

// Verificar que la audiencia existe
$checkQuery = "SELECT id, expediente_id, tipo_audiencia FROM audiencias WHERE id = :id";
$checkStmt = $db->prepare($checkQuery);
$checkStmt->bindParam(':id', $audiencia_id);
$checkStmt->execute();

if ($checkStmt->rowCount() == 0) {
    $_SESSION['error'] = "Audiencia no encontrada";
    header("Location: audiencias.php");
    exit();
}

$audiencia = $checkStmt->fetch(PDO::FETCH_ASSOC);

// Actualizar como notificada
try {
    $query = "UPDATE audiencias SET notificado = 1, fecha_notificacion = CURDATE() WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $audiencia_id);
    
    if ($stmt->execute()) {
        // Crear movimiento en el expediente
        $movimientoQuery = "INSERT INTO movimientos (expediente_id, tipo_movimiento, descripcion, fecha_movimiento) 
                           VALUES (:expediente_id, 'Notificación', :descripcion, CURDATE())";
        $movimientoStmt = $db->prepare($movimientoQuery);
        $descripcion = "Cliente notificado sobre audiencia: " . $audiencia['tipo_audiencia'];
        $movimientoStmt->bindParam(':expediente_id', $audiencia['expediente_id']);
        $movimientoStmt->bindParam(':descripcion', $descripcion);
        $movimientoStmt->execute();

        $_SESSION['success'] = "Audiencia marcada como notificada exitosamente";
    } else {
        $_SESSION['error'] = "Error al marcar la audiencia como notificada";
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error de base de datos: " . $e->getMessage();
}

header("Location: audiencias.php");
exit();
?>