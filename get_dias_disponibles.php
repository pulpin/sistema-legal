<?php
include('config/database.php');

header('Content-Type: application/json');

if (!isset($_GET['year']) || !isset($_GET['month'])) {
    echo json_encode([]);
    exit;
}

$year = (int)$_GET['year'];
$month = (int)$_GET['month'];

try {
    $database = new Database();
    $db = $database->getConnection();

    // Consulta más simple: días que tienen disponibilidad configurada
    $query = "
        SELECT DISTINCT a.dia_semana 
        FROM disponibilidad_abogados a 
        WHERE a.activo = 1
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $dias_semana_disponibles = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    // Generar todas las fechas del mes que coinciden con los días disponibles
    $fechas_disponibles = [];
    $dias_en_mes = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    
    for ($dia = 1; $dia <= $dias_en_mes; $dia++) {
        $fecha = sprintf('%04d-%02d-%02d', $year, $month, $dia);
        $dia_semana = date('N', strtotime($fecha)); // 1=Lunes, 7=Domingo
        
        // Verificar si este día de la semana está disponible
        if (in_array($dia_semana, $dias_semana_disponibles)) {
            // Verificar que no sea una fecha pasada
            if (strtotime($fecha) >= strtotime(date('Y-m-d'))) {
                // Verificar si hay al menos un horario disponible en este día
                $query_horarios = "SELECT COUNT(*) as total_horarios 
                                  FROM disponibilidad_abogados da
                                  WHERE da.dia_semana = :dia_semana 
                                  AND da.activo = 1";
                
                $stmt_horarios = $db->prepare($query_horarios);
                $stmt_horarios->bindParam(':dia_semana', $dia_semana);
                $stmt_horarios->execute();
                $total_horarios = $stmt_horarios->fetch(PDO::FETCH_ASSOC)['total_horarios'];
                
                if ($total_horarios > 0) {
                    $fechas_disponibles[] = $fecha;
                }
            }
        }
    }
    
    echo json_encode($fechas_disponibles);

} catch (PDOException $e) {
    error_log("Error en get_dias_disponibles.php: " . $e->getMessage());
    echo json_encode([]);
}
?>  