<?php
// eliminar_pago.php
include('includes/auth.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();
checkFinancialAccess();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener información del pago para eliminar comprobante si existe
    $query = "SELECT comprobante FROM pagos WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    $pago = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Eliminar comprobante físico si existe
    if ($pago && $pago['comprobante']) {
        $file_path = 'uploads/comprobantes/' . $pago['comprobante'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    // Eliminar pago de la base de datos
    $deleteQuery = "DELETE FROM pagos WHERE id = ?";
    $deleteStmt = $db->prepare($deleteQuery);
    
    if ($deleteStmt->execute([$id])) {
        $_SESSION['success_message'] = "Pago eliminado correctamente";
    } else {
        $_SESSION['error_message'] = "Error al eliminar el pago";
    }
} else {
    $_SESSION['error_message'] = "ID de pago no especificado";
}

header('Location: pagos.php');
exit();
?>