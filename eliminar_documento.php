<?php
include('includes/auth.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "ID de documento no proporcionado";
    header("Location: documentos.php");
    exit();
}

$id = (int)$_GET['id'];

$database = new Database();
$db = $database->getConnection();

try {
    // Obtener información del documento
    $query = "SELECT * FROM documentos WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    $documento = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$documento) {
        $_SESSION['error'] = "Documento no encontrado";
        header("Location: documentos.php");
        exit();
    }
    
    // Eliminar archivo físico si existe
    if ($documento['tipo_contenido'] == 'texto' && file_exists($documento['ruta_archivo'])) {
        unlink($documento['ruta_archivo']);
    }
    
    // Eliminar registro de la base de datos
    $deleteQuery = "DELETE FROM documentos WHERE id = :id";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $id);
    
    if ($deleteStmt->execute()) {
        $_SESSION['success'] = "Documento eliminado exitosamente";
    } else {
        $_SESSION['error'] = "Error al eliminar el documento";
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error de base de datos: " . $e->getMessage();
}

header("Location: documentos.php");
exit();
?>