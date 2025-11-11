<?php
include('includes/auth.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id']) || empty($_GET['id']) || !isset($_GET['estado'])) {
    $_SESSION['error'] = "Parámetros incorrectos";
    header("Location: turnos.php");
    exit();
}

$turno_id = (int)$_GET['id'];
$nuevo_estado = sanitizeInput($_GET['estado']);

// Validar estado
$estados_permitidos = ['pendiente', 'confirmado', 'realizado', 'cancelado', 'no_asistio'];
if (!in_array($nuevo_estado, $estados_permitidos)) {
    $_SESSION['error'] = "Estado no válido";
    header("Location: turnos.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Verificar que el turno existe
$checkQuery = "SELECT id FROM turnos WHERE id = :id";
$checkStmt = $db->prepare($checkQuery);
$checkStmt->bindParam(':id', $turno_id);
$checkStmt->execute();

if ($checkStmt->rowCount() == 0) {
    $_SESSION['error'] = "Turno no encontrado";
    header("Location: turnos.php");
    exit();
}

// Actualizar estado
try {
    $query = "UPDATE turnos SET estado = :estado WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':estado', $nuevo_estado);
    $stmt->bindParam(':id', $turno_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Estado del turno actualizado exitosamente";
    } else {
        $_SESSION['error'] = "Error al actualizar el estado del turno";
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error de base de datos: " . $e->getMessage();
}

header("Location: turnos.php");
exit();
?>