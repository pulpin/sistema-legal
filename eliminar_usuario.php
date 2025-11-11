<?php
include('includes/auth.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();
checkAdminAccess();

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id == 0) {
    $_SESSION['error'] = "ID de usuario inválido";
    header("Location: usuarios.php");
    exit();
}

// Verificar que no sea el usuario actual
if ($id == $_SESSION['user_id']) {
    $_SESSION['error'] = "No puedes eliminar tu propio usuario";
    header("Location: usuarios.php");
    exit();
}

// Verificar si el usuario tiene expedientes asignados
$checkExpedientesQuery = "SELECT COUNT(*) as total FROM expedientes WHERE abogado_id = :id";
$checkStmt = $db->prepare($checkExpedientesQuery);
$checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
$checkStmt->execute();
$result = $checkStmt->fetch(PDO::FETCH_ASSOC);

if ($result['total'] > 0) {
    $_SESSION['error'] = "No se puede eliminar el usuario porque tiene expedientes asignados. Primero reassigna los expedientes.";
    header("Location: usuarios.php");
    exit();
}

try {
    $query = "DELETE FROM usuarios WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Usuario eliminado correctamente";
    } else {
        $_SESSION['error'] = "Error al eliminar el usuario";
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error de base de datos: " . $e->getMessage();
}

header("Location: usuarios.php");
exit();
?>