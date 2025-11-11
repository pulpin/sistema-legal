<?php
include('config/database.php');

header('Content-Type: application/json');

if (!isset($_GET['fecha'])) {
    echo json_encode(['error' => 'Fecha no proporcionada']);
    exit;
}

$fecha = $_GET['fecha'];

// Validar formato de fecha
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    echo json_encode(['error' => 'Formato de fecha inválido']);
    exit;
}

$dia_semana = date('N', strtotime($fecha)); // 1=Lunes, 7=Domingo

error_log("Solicitando horarios para fecha: $fecha, día semana: $dia_semana");

try {
    $database = new Database();
    $db = $database->getConnection();

    // Obtener horarios de disponibilidad para ese día
    $query = "SELECT hora_inicio, hora_fin, duracion_turno 
              FROM disponibilidad_abogados 
              WHERE dia_semana = :dia_semana AND activo = 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':dia_semana', $dia_semana);
    $stmt->execute();
    $disponibilidad = $stmt->fetchAll(PDO::FETCH_ASSOC);

    error_log("Disponibilidad encontrada: " . count($disponibilidad) . " bloques");

    $horarios_disponibles = [];

    if (count($disponibilidad) > 0) {
        // Obtener horarios ya reservados para esta fecha
        $query_reservados = "SELECT DATE_FORMAT(fecha_turno, '%H:%i') as hora_reservada
                            FROM turnos 
                            WHERE DATE(fecha_turno) = :fecha 
                            AND estado IN ('pendiente', 'confirmado')";
        
        $stmt_reservados = $db->prepare($query_reservados);
        $stmt_reservados->bindParam(':fecha', $fecha);
        $stmt_reservados->execute();
        $horarios_reservados = $stmt_reservados->fetchAll(PDO::FETCH_COLUMN, 0);
        
        error_log("Horarios reservados para $fecha: " . implode(', ', $horarios_reservados));

        foreach ($disponibilidad as $bloque) {
            error_log("Procesando bloque: " . $bloque['hora_inicio'] . " - " . $bloque['hora_fin'] . " (" . $bloque['duracion_turno'] . "min)");
            
            $hora_inicio = strtotime($bloque['hora_inicio']);
            $hora_fin = strtotime($bloque['hora_fin']);
            $duracion = $bloque['duracion_turno'] * 60; // Convertir a segundos

            // Generar horarios dentro del bloque
            for ($hora = $hora_inicio; $hora < $hora_fin; $hora += $duracion) {
                $hora_str = date('H:i', $hora);
                
                // Verificar si el horario no está reservado
                if (!in_array($hora_str, $horarios_reservados)) {
                    $horarios_disponibles[] = $hora_str;
                    error_log("Horario disponible: " . $hora_str);
                } else {
                    error_log("Horario reservado (excluido): " . $hora_str);
                }
            }
        }

        // Ordenar horarios
        sort($horarios_disponibles);
    } else {
        error_log("No se encontró disponibilidad para el día de la semana: $dia_semana");
    }

    error_log("Total horarios disponibles: " . count($horarios_disponibles));
    error_log("Horarios: " . implode(', ', $horarios_disponibles));

    echo json_encode($horarios_disponibles);

} catch (PDOException $e) {
    error_log("Error en get_horarios_disponibles.php: " . $e->getMessage());
    echo json_encode(['error' => 'Error de base de datos: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("Error general en get_horarios_disponibles.php: " . $e->getMessage());
    echo json_encode(['error' => 'Error general: ' . $e->getMessage()]);
}
?>