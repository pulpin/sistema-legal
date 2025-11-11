<?php
include('includes/auth.php');
include('includes/functions.php'); // AÑADIR ESTA LÍNEA
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "ID de cliente no especificado";
    header("Location: clientes.php");
    exit();
}

$cliente_id = (int)$_GET['id'];
$database = new Database();
$db = $database->getConnection();

// Verificar si el cliente existe
$query = "SELECT * FROM clientes WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $cliente_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Cliente no encontrado";
    header("Location: clientes.php");
    exit();
}

$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

// Verificar si el cliente tiene expedientes activos
$expedientesQuery = "SELECT COUNT(*) as total FROM expedientes WHERE cliente_id = :cliente_id AND estado = 'activo'";
$expedientesStmt = $db->prepare($expedientesQuery);
$expedientesStmt->bindParam(':cliente_id', $cliente_id);
$expedientesStmt->execute();
$expedientesActivos = $expedientesStmt->fetch(PDO::FETCH_ASSOC)['total'];

if ($expedientesActivos > 0) {
    $_SESSION['error'] = "No se puede eliminar el cliente porque tiene expedientes activos. Archive los expedientes primero.";
    header("Location: clientes.php");
    exit();
}

// Proceder con la eliminación
try {
    // Iniciar transacción
    $db->beginTransaction();

    // Eliminar turnos del cliente
    $deleteTurnosQuery = "DELETE FROM turnos WHERE cliente_id = :cliente_id";
    $deleteTurnosStmt = $db->prepare($deleteTurnosQuery);
    $deleteTurnosStmt->bindParam(':cliente_id', $cliente_id);
    $deleteTurnosStmt->execute();

    // Eliminar cliente
    $deleteClienteQuery = "DELETE FROM clientes WHERE id = :id";
    $deleteClienteStmt = $db->prepare($deleteClienteQuery);
    $deleteClienteStmt->bindParam(':id', $cliente_id);
    $deleteClienteStmt->execute();

    // Confirmar transacción
    $db->commit();

    $_SESSION['success'] = "Cliente eliminado exitosamente";
} catch (PDOException $e) {
    // Revertir transacción en caso de error
    $db->rollBack();
    $_SESSION['error'] = "Error al eliminar el cliente: " . $e->getMessage();
}

header("Location: clientes.php");
exit();
?>