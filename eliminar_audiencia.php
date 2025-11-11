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
$checkQuery = "SELECT id FROM audiencias WHERE id = :id";
$checkStmt = $db->prepare($checkQuery);
$checkStmt->bindParam(':id', $audiencia_id);
$checkStmt->execute();

if ($checkStmt->rowCount() == 0) {
    $_SESSION['error'] = "Audiencia no encontrada";
    header("Location: audiencias.php");
    exit();
}

// Eliminar audiencia
try {
    $query = "DELETE FROM audiencias WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $audiencia_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Audiencia eliminada exitosamente";
    } else {
        $_SESSION['error'] = "Error al eliminar la audiencia";
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error de base de datos: " . $e->getMessage();
}

header("Location: audiencias.php");
exit();
?>