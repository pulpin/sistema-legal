<?php
include('includes/auth.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();
checkAdminAccess();

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$accion = isset($_GET['accion']) ? $_GET['accion'] : '';

if ($id == 0 || empty($accion)) {
    $_SESSION['error'] = "Parámetros inválidos";
    header("Location: usuarios.php");
    exit();
}

// Verificar que no sea el usuario actual
if ($id == $_SESSION['user_id']) {
    $_SESSION['error'] = "No puedes modificar tu propio estado";
    header("Location: usuarios.php");
    exit();
}

try {
    $nuevo_estado = ($accion == 'activar') ? 1 : 0;
    
    $query = "UPDATE usuarios SET activo = :activo WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':activo', $nuevo_estado, PDO::PARAM_INT);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        $accion_texto = ($accion == 'activar') ? 'activado' : 'desactivado';
        $_SESSION['success'] = "Usuario $accion_texto correctamente";
    } else {
        $_SESSION['error'] = "Error al cambiar el estado del usuario";
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error de base de datos: " . $e->getMessage();
}

header("Location: usuarios.php");
exit();
?>