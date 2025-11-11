<?php
include('config/database.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    // Sanitizar datos
    $nombre = htmlspecialchars($_POST['nombre']);
    $telefono = htmlspecialchars($_POST['telefono']);
    $email = htmlspecialchars($_POST['email'] ?? '');
    $area_consulta = htmlspecialchars($_POST['area_consulta']);
    $motivo = htmlspecialchars($_POST['motivo']);
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    
    // Combinar fecha y hora
    $fecha_turno = $fecha . ' ' . $hora . ':00';
    
    try {
        // Insertar en la tabla de turnos
        $query = "INSERT INTO turnos (nombre_apellido, telefono, email, tipo_consulta, motivo_consulta, fecha_turno, estado) 
                  VALUES (:nombre, :telefono, :email, :tipo_consulta, :motivo, :fecha_turno, 'pendiente')";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':tipo_consulta', $area_consulta);
        $stmt->bindParam(':motivo', $motivo);
        $stmt->bindParam(':fecha_turno', $fecha_turno);
        
        if ($stmt->execute()) {
            // Éxito - redirigir con mensaje
            header('Location: index.php?success=1#turnos');
            exit();
        } else {
            header('Location: index.php?error=1#turnos');
            exit();
        }
        
    } catch (PDOException $e) {
        header('Location: index.php?error=1#turnos');
        exit();
    }
} else {
    header('Location: index.php');
    exit();
}
?>