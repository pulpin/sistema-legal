<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

// Obtener estadísticas (diferentes según el rol)
$stats = [];
$queries = [
    'expedientes_activos' => "SELECT COUNT(*) as total FROM expedientes WHERE estado = 'activo'",
    'expedientes_por_tipo' => "SELECT tipo, COUNT(*) as total FROM expedientes WHERE estado = 'activo' GROUP BY tipo",
    'clientes_activos' => "SELECT COUNT(DISTINCT cliente_id) as total FROM expedientes WHERE estado = 'activo'",
    'audiencias_semana' => "SELECT COUNT(*) as total FROM audiencias WHERE fecha_audiencia BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
    'turnos_hoy' => "SELECT COUNT(*) as total FROM turnos WHERE DATE(fecha_turno) = CURDATE() AND estado IN ('pendiente', 'confirmado')",
    'turnos_semana' => "SELECT COUNT(*) as total FROM turnos WHERE fecha_turno BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY) AND estado IN ('pendiente', 'confirmado')"
];

// Solo administradores ven información financiera
if (isAdmin()) {
    $queries['pagos_mes'] = "SELECT COALESCE(SUM(monto),0) as total FROM pagos WHERE MONTH(fecha_pago) = MONTH(CURDATE()) AND YEAR(fecha_pago) = YEAR(CURDATE())";
}

foreach ($queries as $key => $query) {
    if ($key == 'expedientes_por_tipo') {
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats[$key] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
}

// Expedientes urgentes (con límite próximo)
$query = "SELECT e.*, c.nombre as cliente_nombre, DATEDIFF(e.fecha_limite, CURDATE()) as dias_restantes 
          FROM expedientes e 
          LEFT JOIN clientes c ON e.cliente_id = c.id 
          WHERE e.estado = 'activo' 
          AND e.fecha_limite IS NOT NULL 
          AND e.fecha_limite >= CURDATE() 
          ORDER BY e.fecha_limite ASC 
          LIMIT 5";
$expedientes_urgentes = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Actividad reciente
$query = "SELECT m.*, e.numero_expediente, e.caratula, c.nombre as cliente_nombre 
          FROM movimientos m 
          JOIN expedientes e ON m.expediente_id = e.id 
          JOIN clientes c ON e.cliente_id = c.id 
          ORDER BY m.fecha_creacion DESC 
          LIMIT 6";
$actividad_reciente = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Turnos de hoy
$query = "SELECT t.*, c.nombre as cliente_nombre, u.nombre as abogado_nombre,
          CASE 
              WHEN t.cliente_id IS NOT NULL THEN c.nombre 
              ELSE t.nombre_apellido 
          END as nombre_completo
          FROM turnos t 
          LEFT JOIN clientes c ON t.cliente_id = c.id 
          LEFT JOIN usuarios u ON t.abogado_id = u.id 
          WHERE DATE(t.fecha_turno) = CURDATE() 
          AND t.estado IN ('pendiente', 'confirmado')
          ORDER BY t.fecha_turno ASC 
          LIMIT 8";
$turnos_hoy = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Turnos de las próximas 2 semanas
$query = "SELECT t.*, c.nombre as cliente_nombre, u.nombre as abogado_nombre,
          CASE 
              WHEN t.cliente_id IS NOT NULL THEN c.nombre 
              ELSE t.nombre_apellido 
          END as nombre_completo
          FROM turnos t 
          LEFT JOIN clientes c ON t.cliente_id = c.id 
          LEFT JOIN usuarios u ON t.abogado_id = u.id 
          WHERE t.fecha_turno BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
          AND t.estado IN ('pendiente', 'confirmado')
          ORDER BY t.fecha_turno ASC";
$turnos_semana = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Audiencias de las próximas 2 semanas
$query = "SELECT a.*, e.numero_expediente, e.caratula, c.nombre as cliente_nombre,
          DATEDIFF(a.fecha_audiencia, CURDATE()) as dias_restantes
          FROM audiencias a 
          JOIN expedientes e ON a.expediente_id = e.id 
          JOIN clientes c ON e.cliente_id = c.id 
          WHERE a.fecha_audiencia BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
          ORDER BY a.fecha_audiencia ASC
          LIMIT 10";
$audiencias_semana = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Movimientos con recordatorio activo (próximos 14 días)
$query = "SELECT m.*, e.numero_expediente, e.caratula, c.nombre as cliente_nombre,
          DATEDIFF(m.fecha_recordatorio, CURDATE()) as dias_restantes
          FROM movimientos m 
          JOIN expedientes e ON m.expediente_id = e.id 
          JOIN clientes c ON e.cliente_id = c.id 
          WHERE m.registrar_en_calendario = 1 
          AND m.fecha_recordatorio BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
          ORDER BY m.fecha_recordatorio ASC
          LIMIT 10";
$recordatorios_movimientos = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Preparar datos para tooltips
$eventos_por_fecha = [];

// Procesar turnos
foreach ($turnos_semana as $turno) {
    $fecha = date('Y-m-d', strtotime($turno['fecha_turno']));
    if (!isset($eventos_por_fecha[$fecha])) {
        $eventos_por_fecha[$fecha] = [];
    }
    $eventos_por_fecha[$fecha]['turnos'][] = $turno;
}

// Procesar audiencias
foreach ($audiencias_semana as $audiencia) {
    $fecha = date('Y-m-d', strtotime($audiencia['fecha_audiencia']));
    if (!isset($eventos_por_fecha[$fecha])) {
        $eventos_por_fecha[$fecha] = [];
    }
    $eventos_por_fecha[$fecha]['audiencias'][] = $audiencia;
}

// Procesar recordatorios
foreach ($recordatorios_movimientos as $recordatorio) {
    $fecha = date('Y-m-d', strtotime($recordatorio['fecha_recordatorio']));
    if (!isset($eventos_por_fecha[$fecha])) {
        $eventos_por_fecha[$fecha] = [];
    }
    $eventos_por_fecha[$fecha]['recordatorios'][] = $recordatorio;
}
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar actualizado con cerrar sesión -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2 text-white-oscuro">
                    <i class="fas fa-chart-line me-2"></i>
                    Panel de Control de PatagonLex
                </h1>
                <div class="text-muted-oscuro">
                    <i class="fas fa-calendar me-2"></i>
                    <?php echo date('d F Y'); ?>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="row g-4 mb-4">
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card stat-card-oscuro h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-folder fa-2x text-primary mb-3"></i>
                            <h3 class="stat-number-oscuro"><?php echo $stats['expedientes_activos']; ?></h3>
                            <p class="stat-text-oscuro">Expedientes Activos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card stat-card-oscuro h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-users fa-2x text-success mb-3"></i>
                            <h3 class="stat-number-oscuro"><?php echo $stats['clientes_activos']; ?></h3>
                            <p class="stat-text-oscuro">Clientes Activos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card stat-card-oscuro h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar-day fa-2x text-warning mb-3"></i>
                            <h3 class="stat-number-oscuro"><?php echo $stats['turnos_hoy']; ?></h3>
                            <p class="stat-text-oscuro">Turnos Hoy</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card stat-card-oscuro h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar-check fa-2x text-info mb-3"></i>
                            <h3 class="stat-number-oscuro"><?php echo $stats['audiencias_semana']; ?></h3>
                            <p class="stat-text-oscuro">Aud. Esta Semana</p>
                        </div>
                    </div>
                </div>
                
                <?php if (isAdmin()): ?>
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card stat-card-oscuro h-100 admin-only">
                        <div class="card-body text-center">
                            <i class="fas fa-money-bill-wave fa-2x text-success mb-3"></i>
                            <h3 class="stat-number-oscuro">$<?php echo number_format($stats['pagos_mes'], 0, ',', '.'); ?></h3>
                            <p class="stat-text-oscuro">Ingresos del Mes</p>
                            <small class="text-warning"><i class="fas fa-lock"></i> Solo Admin</small>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="col-xl-<?php echo isAdmin() ? '2' : '4'; ?> col-md-8">
                    <div class="card card-oscuro h-100">
                        <div class="card-body">
                            <h6 class="card-title text-white-oscuro mb-3">Distribución por Tipo</h6>
                            <?php foreach ($stats['expedientes_por_tipo'] as $tipo): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted-oscuro"><?php echo ucfirst($tipo['tipo']); ?></span>
                                <span class="text-white-oscuro"><?php echo $tipo['total']; ?></span>
                            </div>
                            <div class="progress progress-oscuro mb-3">
                                <div class="progress-bar progress-bar-oscuro" 
                                     style="width: <?php echo ($tipo['total'] / $stats['expedientes_activos']) * 100; ?>%">
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Turnos de Hoy -->
                <div class="col-lg-4">
                    <div class="card card-oscuro h-100">
                        <div class="card-header border-bottom-0 d-flex justify-content-between align-items-center">
                            <h5 class="card-title text-white-oscuro mb-0">
                                <i class="fas fa-clock me-2 text-warning"></i>
                                Turnos de Hoy
                            </h5>
                            <a href="nuevo_turno.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i>
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (count($turnos_hoy) > 0): ?>
                                <?php foreach ($turnos_hoy as $turno): ?>
                                <div class="turno-item turno-<?php echo $turno['estado']; ?> mb-3 p-3 rounded">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="turno-time fw-bold text-white-oscuro mb-1">
                                                <i class="fas fa-clock me-2"></i>
                                                <?php echo date('H:i', strtotime($turno['fecha_turno'])); ?>
                                            </div>
                                            <div class="turno-cliente text-white-oscuro mb-1">
                                                <?php echo $turno['nombre_completo']; ?>
                                            </div>
                                            <div class="turno-tipo text-muted-oscuro small">
                                                <?php echo ucfirst($turno['tipo_consulta']); ?>
                                                <?php if ($turno['abogado_nombre']): ?>
                                                 - <?php echo $turno['abogado_nombre']; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <span class="badge bg-<?php 
                                                switch($turno['estado']) {
                                                    case 'confirmado': echo 'success'; break;
                                                    case 'pendiente': echo 'warning'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>">
                                                <?php echo ucfirst($turno['estado']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted-oscuro py-4">
                                    <i class="fas fa-calendar-times fa-2x mb-2"></i>
                                    <p>No hay turnos para hoy</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Calendario Extendido -->
                <div class="col-lg-8">
                    <div class="card card-oscuro">
                        <div class="card-header border-bottom-0">
                            <h5 class="card-title text-white-oscuro mb-0">
                                <i class="fas fa-calendar-alt me-2 text-info"></i>
                                Calendario - Próximas 2 Semanas
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="calendar-extended">
                                <?php
                                // Generar 14 días (2 semanas)
                                $dias_semana = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
                                $hoy = date('Y-m-d');
                                
                                for ($semana = 0; $semana < 2; $semana++):
                                ?>
                                <div class="calendar-week mb-4">
                                    <h6 class="text-white-oscuro mb-3 border-bottom pb-2">
                                        Semana <?php echo $semana + 1; ?> 
                                        (<?php echo date('d/m', strtotime("+".($semana*7)." days")); ?> - <?php echo date('d/m', strtotime("+".(($semana+1)*7-1)." days")); ?>)
                                    </h6>
                                    <div class="row g-2">
                                        <?php
                                        for ($i = 0; $i < 7; $i++):
                                            $dias_offset = ($semana * 7) + $i;
                                            $fecha = date('Y-m-d', strtotime("+$dias_offset days"));
                                            $es_hoy = $fecha === $hoy;
                                            
                                            // Contar eventos por día
                                            $turnos_dia = isset($eventos_por_fecha[$fecha]['turnos']) ? $eventos_por_fecha[$fecha]['turnos'] : [];
                                            $audiencias_dia = isset($eventos_por_fecha[$fecha]['audiencias']) ? $eventos_por_fecha[$fecha]['audiencias'] : [];
                                            $recordatorios_dia = isset($eventos_por_fecha[$fecha]['recordatorios']) ? $eventos_por_fecha[$fecha]['recordatorios'] : [];
                                            
                                            $total_eventos = count($turnos_dia) + count($audiencias_dia) + count($recordatorios_dia);
                                            
                                            // Preparar tooltip content
                                            $tooltip_content = "<strong>" . formatDate($fecha) . "</strong><br>";
                                            
                                            if (count($turnos_dia) > 0) {
                                                $tooltip_content .= "<br><strong>Turnos (" . count($turnos_dia) . "):</strong><br>";
                                                foreach ($turnos_dia as $turno) {
                                                    $tooltip_content .= "• " . date('H:i', strtotime($turno['fecha_turno'])) . " - " . $turno['nombre_completo'] . "<br>";
                                                }
                                            }
                                            
                                           if (count($audiencias_dia) > 0) {
                                                $tooltip_content .= "<br><strong>Audiencias (" . count($audiencias_dia) . "):</strong><br>";
                                                foreach ($audiencias_dia as $audiencia) {
                                                    $tooltip_content .= "• " . $audiencia['tipo_audiencia'] . " - " . $audiencia['numero_expediente'] . "<br>";
                                                    // Agregar la carátula del expediente
                                                    $caratula = !empty($audiencia['caratula']) ? $audiencia['caratula'] : 'Sin carátula';
                                                    $caratula_corta = strlen($caratula) > 60 ? substr($caratula, 0, 60) . '...' : $caratula;
                                                    $tooltip_content .= "&nbsp;&nbsp;<em>" . htmlspecialchars($caratula_corta) . "</em><br>";
                                                }
                                            }
                                            
                                           if (count($recordatorios_dia) > 0) {
                                                $tooltip_content .= "<br><strong>Recordatorios (" . count($recordatorios_dia) . "):</strong><br>";
                                                foreach ($recordatorios_dia as $recordatorio) {
                                                    $tooltip_content .= "• " . $recordatorio['tipo_movimiento'] . " - " . $recordatorio['numero_expediente'] . "<br>";
                                                    // Agregar la descripción del movimiento
                                                    $descripcion = !empty($recordatorio['descripcion']) ? $recordatorio['descripcion'] : 'Sin descripción';
                                                    $descripcion_corta = strlen($descripcion) > 50 ? substr($descripcion, 0, 50) . '...' : $descripcion;
                                                    $tooltip_content .= "&nbsp;&nbsp;<em>" . htmlspecialchars($descripcion_corta) . "</em><br>";
                                                }
                                            }
                                                                                        
                                            if ($total_eventos === 0) {
                                                $tooltip_content .= "<br>No hay actividades programadas";
                                            }
                                        ?>
                                        <div class="col">
                                            <div class="calendar-day-extended <?php echo $es_hoy ? 'today' : ''; ?> <?php echo $total_eventos > 0 ? 'has-events' : ''; ?>"
                                                 data-bs-toggle="tooltip" 
                                                 data-bs-html="true"
                                                 data-bs-placement="top"
                                                 title="<?php echo htmlspecialchars($tooltip_content); ?>">
                                                <div class="calendar-day-header">
                                                    <div class="day-name"><?php echo $dias_semana[$i]; ?></div>
                                                    <div class="day-number <?php echo $es_hoy ? 'today-number' : ''; ?>">
                                                        <?php echo date('d', strtotime($fecha)); ?>
                                                    </div>
                                                </div>
                                                
                                                <div class="calendar-events">
                                                    <?php if (count($turnos_dia) > 0): ?>
                                                    <div class="event-group">
                                                        <small class="event-type turno">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?php echo count($turnos_dia); ?> turno(s)
                                                        </small>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (count($audiencias_dia) > 0): ?>
                                                    <div class="event-group">
                                                        <small class="event-type audiencia">
                                                            <i class="fas fa-gavel me-1"></i>
                                                            <?php echo count($audiencias_dia); ?> aud.
                                                        </small>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (count($recordatorios_dia) > 0): ?>
                                                    <div class="event-group">
                                                        <small class="event-type recordatorio">
                                                            <i class="fas fa-bell me-1"></i>
                                                            <?php echo count($recordatorios_dia); ?> rec.
                                                        </small>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mt-4">
                <!-- Audiencias Próximas -->
                <div class="col-lg-4">
                    <div class="card card-oscuro h-100">
                        <div class="card-header border-bottom-0 d-flex justify-content-between align-items-center">
                            <h5 class="card-title text-white-oscuro mb-0">
                                <i class="fas fa-gavel me-2 text-warning"></i>
                                Audiencias Próximas
                            </h5>
                            <a href="nueva_audiencia.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i>
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (count($audiencias_semana) > 0): ?>
                                <?php foreach ($audiencias_semana as $audiencia): ?>
                                <div class="audiencia-item mb-3 p-3 rounded">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="audiencia-fecha fw-bold text-white-oscuro mb-1">
                                                <i class="fas fa-calendar-day me-2"></i>
                                                <?php echo formatDate($audiencia['fecha_audiencia']); ?>
                                            </div>
                                            <div class="audiencia-expediente text-white-oscuro mb-1">
                                                <?php echo $audiencia['numero_expediente']; ?>
                                            </div>
                                            <div class="audiencia-tipo text-muted-oscuro small mb-1">
                                                <?php echo $audiencia['tipo_audiencia']; ?>
                                            </div>
                                            <div class="audiencia-cliente text-muted-oscuro small">
                                                <?php echo $audiencia['cliente_nombre']; ?>
                                            </div>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <span class="badge bg-<?php echo $audiencia['dias_restantes'] <= 2 ? 'danger' : ($audiencia['dias_restantes'] <= 5 ? 'warning' : 'info'); ?>">
                                                <?php echo $audiencia['dias_restantes']; ?> días
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted-oscuro py-4">
                                    <i class="fas fa-gavel fa-2x mb-2"></i>
                                    <p>No hay audiencias próximas</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recordatorios de Movimientos -->
                <div class="col-lg-4">
                    <div class="card card-oscuro h-100">
                        <div class="card-header border-bottom-0 d-flex justify-content-between align-items-center">
                            <h5 class="card-title text-white-oscuro mb-0">
                                <i class="fas fa-bell me-2 text-info"></i>
                                Recordatorios Activos
                            </h5>
                            <span class="badge bg-warning"><?php echo count($recordatorios_movimientos); ?></span>
                        </div>
                        <div class="card-body">
                            <?php if (count($recordatorios_movimientos) > 0): ?>
                                <?php foreach ($recordatorios_movimientos as $recordatorio): ?>
                                <div class="recordatorio-item mb-3 p-3 rounded">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="recordatorio-fecha fw-bold text-white-oscuro mb-1">
                                                <i class="fas fa-calendar-check me-2"></i>
                                                <?php echo formatDate($recordatorio['fecha_recordatorio']); ?>
                                            </div>
                                            <div class="recordatorio-tipo text-warning mb-1">
                                                <?php echo $recordatorio['tipo_movimiento']; ?>
                                            </div>
                                            <div class="recordatorio-expediente text-white-oscuro small mb-1">
                                                <?php echo $recordatorio['numero_expediente']; ?>
                                            </div>
                                            <div class="recordatorio-descripcion text-muted-oscuro small">
                                                <?php echo substr($recordatorio['descripcion'], 0, 80); ?>...
                                            </div>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <span class="badge bg-<?php echo $recordatorio['dias_restantes'] <= 2 ? 'danger' : ($recordatorio['dias_restantes'] <= 5 ? 'warning' : 'success'); ?>">
                                                <?php echo $recordatorio['dias_restantes']; ?> días
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted-oscuro py-4">
                                    <i class="fas fa-bell-slash fa-2x mb-2"></i>
                                    <p>No hay recordatorios activos</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Expedientes Urgentes -->
                <div class="col-lg-4">
                    <div class="card card-oscuro h-100">
                        <div class="card-header border-bottom-0">
                            <h5 class="card-title text-white-oscuro mb-0">
                                <i class="fas fa-exclamation-triangle me-2 text-danger"></i>
                                Expedientes Urgentes
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($expedientes_urgentes) > 0): ?>
                                <?php foreach ($expedientes_urgentes as $urgente): ?>
                                <div class="urgente-item mb-3 p-3 rounded">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0 me-3">
                                            <div class="urgente-dias bg-danger rounded-circle text-white text-center d-flex align-items-center justify-content-center" 
                                                 style="width: 50px; height: 50px;">
                                                <div>
                                                    <div class="fw-bold"><?php echo $urgente['dias_restantes']; ?></div>
                                                    <small>días</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="text-white-oscuro mb-1"><?php echo $urgente['numero_expediente']; ?></h6>
                                            <p class="text-muted-oscuro mb-1 small"><?php echo $urgente['cliente_nombre']; ?></p>
                                            <small class="text-danger">
                                                <i class="fas fa-clock me-1"></i>
                                                Vence: <?php echo formatDate($urgente['fecha_limite']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted-oscuro py-4">
                                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                                    <p>No hay expedientes urgentes</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row g-4 mt-4">
                <div class="col-12">
                    <div class="card card-oscuro">
                        <div class="card-body">
                            <h5 class="card-title text-white-oscuro mb-4">Acciones Inmediatas</h5>
                            <div class="row g-3">
                                <div class="col-md-2 col-6">
                                    <a href="nuevo_turno.php" class="btn btn-primary w-100 py-3">
                                        <i class="fas fa-calendar-plus me-2"></i>
                                        Nuevo Turno
                                    </a>
                                </div>
                                <div class="col-md-2 col-6">
                                    <a href="nuevo_expediente.php" class="btn btn-success w-100 py-3">
                                        <i class="fas fa-folder-plus me-2"></i>
                                        Nuevo Expediente
                                    </a>
                                </div>
                                <div class="col-md-2 col-6">
                                    <a href="nuevo_cliente.php" class="btn btn-info w-100 py-3">
                                        <i class="fas fa-user-plus me-2"></i>
                                        Nuevo Cliente
                                    </a>
                                </div>
                                <div class="col-md-2 col-6">
                                    <a href="nueva_audiencia.php" class="btn btn-warning w-100 py-3">
                                        <i class="fas fa-gavel me-2"></i>
                                        Nueva Audiencia
                                    </a>
                                </div>
                                <?php if (isAdmin()): ?>
                                <div class="col-md-2 col-6">
                                    <a href="registrar_pago.php" class="btn btn-secondary w-100 py-3">
                                        <i class="fas fa-money-bill me-2"></i>
                                        Registrar Pago
                                    </a>
                                </div>
                                <?php endif; ?>
                                <div class="col-md-2 col-6">
                                    <a href="reportes.php" class="btn btn-dark w-100 py-3">
                                        <i class="fas fa-chart-pie me-2"></i>
                                        Ver Reportes
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
.calendar-extended .calendar-week {
    margin-bottom: 1.5rem;
}

.calendar-day-extended {
    border: 1px solid #444;
    border-radius: 8px;
    padding: 8px;
    background: #2d3748;
    transition: all 0.3s ease;
    min-height: 120px;
    cursor: pointer;
}

.calendar-day-extended:hover {
    background: #374151;
    transform: translateY(-2px);
}

.calendar-day-extended.today {
    border-color: #3b82f6;
    background: #1e3a8a;
}

.calendar-day-extended.has-events {
    border-color: #f59e0b;
}

.calendar-day-header {
    text-align: center;
    margin-bottom: 8px;
    padding-bottom: 8px;
    border-bottom: 1px solid #444;
}

.day-name {
    font-size: 0.75rem;
    color: #9ca3af;
    text-transform: uppercase;
}

.day-number {
    font-size: 1.25rem;
    font-weight: bold;
    color: #fff;
}

.day-number.today-number {
    color: #3b82f6;
}

.calendar-events {
    font-size: 0.7rem;
}

.event-group {
    margin-bottom: 4px;
}

.event-type {
    display: block;
    padding: 2px 4px;
    border-radius: 4px;
    text-align: center;
}

.event-type.turno {
    background: rgba(245, 158, 11, 0.2);
    color: #f59e0b;
}

.event-type.audiencia {
    background: rgba(59, 130, 246, 0.2);
    color: #3b82f6;
}

.event-type.recordatorio {
    background: rgba(16, 185, 129, 0.2);
    color: #10b981;
}

.turno-item, .audiencia-item, .recordatorio-item, .urgente-item {
    background: rgba(255, 255, 255, 0.05);
    border-left: 4px solid;
    transition: all 0.3s ease;
}

.turno-item {
    border-left-color: #f59e0b;
}

.audiencia-item {
    border-left-color: #3b82f6;
}

.recordatorio-item {
    border-left-color: #10b981;
}

.urgente-item {
    border-left-color: #ef4444;
}

.turno-item:hover, .audiencia-item:hover, .recordatorio-item:hover, .urgente-item:hover {
    background: rgba(255, 255, 255, 0.1);
    transform: translateX(4px);
}

.urgente-dias {
    font-size: 0.8rem;
    line-height: 1.2;
}

/* Estilos para tooltips personalizados */
.tooltip {
    --bs-tooltip-bg: #1f2937;
    --bs-tooltip-color: #fff;
    --bs-tooltip-border-radius: 8px;
}

.tooltip .tooltip-inner {
    background-color: var(--bs-tooltip-bg);
    color: var(--bs-tooltip-color);
    border-radius: var(--bs-tooltip-border-radius);
    padding: 12px;
    max-width: 400px;
    text-align: left;
    font-size: 0.875rem;
    line-height: 1.4;
}

.tooltip .tooltip-arrow::before {
    background-color: var(--bs-tooltip-bg);
}
</style>

<script>
// Inicializar tooltips de Bootstrap
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl, {
            delay: { show: 300, hide: 100 }
        });
    });
});
</script>

<?php include('includes/footer.php'); ?>