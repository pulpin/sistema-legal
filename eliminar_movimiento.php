<?php
session_start();
include('includes/auth.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Debug: Verificar que los datos están llegando
    error_log("Datos recibidos - movimiento_id: " . $_POST['movimiento_id'] . ", expediente_id: " . $_POST['expediente_id']);

    if (!isset($_POST['movimiento_id']) || empty($_POST['movimiento_id']) || !isset($_POST['expediente_id']) || empty($_POST['expediente_id'])) {
        $_SESSION['error'] = "Datos incompletos para eliminar el movimiento";
        header("Location: expedientes.php");
        exit();
    }

    $movimiento_id = (int)$_POST['movimiento_id'];
    $expediente_id = (int)$_POST['expediente_id'];

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar que el movimiento existe y pertenece al expediente
        $verifyQuery = "SELECT id FROM movimientos WHERE id = :movimiento_id AND expediente_id = :expediente_id";
        $verifyStmt = $db->prepare($verifyQuery);
        $verifyStmt->bindParam(':movimiento_id', $movimiento_id, PDO::PARAM_INT);
        $verifyStmt->bindParam(':expediente_id', $expediente_id, PDO::PARAM_INT);
        $verifyStmt->execute();

        if ($verifyStmt->rowCount() == 0) {
            $_SESSION['error'] = "Movimiento no encontrado o no pertenece al expediente";
            header("Location: expediente_detalle.php?id=" . $expediente_id);
            exit();
        }

        // Eliminar el movimiento
        $deleteQuery = "DELETE FROM movimientos WHERE id = :movimiento_id";
        $deleteStmt = $db->prepare($deleteQuery);
        $deleteStmt->bindParam(':movimiento_id', $movimiento_id, PDO::PARAM_INT);

        if ($deleteStmt->execute()) {
            $_SESSION['success'] = "Movimiento eliminado exitosamente";
           // error_log("Movimiento $movimiento_id eliminado correctamente");
        } else {
            $_SESSION['error'] = "Error al eliminar el movimiento";
            error_log("Error al ejecutar DELETE para movimiento $movimiento_id");
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error de base de datos: " . $e->getMessage();
       // error_log("Error PDO: " . $e->getMessage());
    }

    header("Location: expediente_detalle.php?id=" . $expediente_id);
    exit();
} else {
    $_SESSION['error'] = "Método no permitido";
    header("Location: expedientes.php");
    exit();
}
?>