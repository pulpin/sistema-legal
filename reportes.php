<?php
// reportes.php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

// Parámetros para filtros
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : date('Y-m-01');
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : date('Y-m-d');
$tipo_reporte = isset($_GET['tipo_reporte']) ? $_GET['tipo_reporte'] : 'financiero';
$agrupacion = isset($_GET['agrupacion']) ? $_GET['agrupacion'] : 'mensual';

// Validar fechas
if ($fecha_desde > $fecha_hasta) {
    $fecha_desde = date('Y-m-01');
    $fecha_hasta = date('Y-m-d');
}

// Estadísticas generales CORREGIDAS
$statsQuery = "
    SELECT 
        (SELECT COUNT(*) FROM expedientes) as total_expedientes,
        (SELECT COUNT(*) FROM clientes) as total_clientes,
        (SELECT COUNT(*) FROM expedientes WHERE estado = 'activo') as expedientes_activos,
        (SELECT COUNT(*) FROM expedientes WHERE estado = 'archivado') as expedientes_archivados,
        COALESCE((SELECT SUM(monto) FROM pagos WHERE fecha_pago BETWEEN :fecha_desde AND :fecha_hasta), 0) as total_ingresos,
        (SELECT COUNT(*) FROM pagos WHERE fecha_pago BETWEEN :fecha_desde2 AND :fecha_hasta2) as total_pagos
";
$statsStmt = $db->prepare($statsQuery);
$statsStmt->execute([
    ':fecha_desde' => $fecha_desde, 
    ':fecha_hasta' => $fecha_hasta,
    ':fecha_desde2' => $fecha_desde,
    ':fecha_hasta2' => $fecha_hasta
]);
$estadisticas = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Reporte Financiero CORREGIDO
if ($tipo_reporte == 'financiero') {
    if ($agrupacion == 'mensual') {
        $financieroQuery = "
            SELECT 
                DATE_FORMAT(fecha_pago, '%Y-%m') as periodo,
                DATE_FORMAT(fecha_pago, '%M %Y') as periodo_nombre,
                COUNT(*) as cantidad_pagos,
                COALESCE(SUM(monto), 0) as total,
                COALESCE(SUM(CASE WHEN tipo_pago = 'honorario' THEN monto ELSE 0 END), 0) as honorarios,
                COALESCE(SUM(CASE WHEN tipo_pago = 'gastos' THEN monto ELSE 0 END), 0) as gastos,
                COALESCE(SUM(CASE WHEN tipo_pago = 'adelanto' THEN monto ELSE 0 END), 0) as adelantos
            FROM pagos 
            WHERE fecha_pago BETWEEN :fecha_desde AND :fecha_hasta
            GROUP BY DATE_FORMAT(fecha_pago, '%Y-%m'), DATE_FORMAT(fecha_pago, '%M %Y')
            ORDER BY periodo DESC
        ";
    } else {
        $financieroQuery = "
            SELECT 
                fecha_pago as periodo,
                DATE_FORMAT(fecha_pago, '%d/%m/%Y') as periodo_nombre,
                COUNT(*) as cantidad_pagos,
                COALESCE(SUM(monto), 0) as total,
                COALESCE(SUM(CASE WHEN tipo_pago = 'honorario' THEN monto ELSE 0 END), 0) as honorarios,
                COALESCE(SUM(CASE WHEN tipo_pago = 'gastos' THEN monto ELSE 0 END), 0) as gastos,
                COALESCE(SUM(CASE WHEN tipo_pago = 'adelanto' THEN monto ELSE 0 END), 0) as adelantos
            FROM pagos 
            WHERE fecha_pago BETWEEN :fecha_desde AND :fecha_hasta
            GROUP BY fecha_pago, DATE_FORMAT(fecha_pago, '%d/%m/%Y')
            ORDER BY fecha_pago DESC
        ";
    }
    
    $financieroStmt = $db->prepare($financieroQuery);
    $financieroStmt->execute([':fecha_desde' => $fecha_desde, ':fecha_hasta' => $fecha_hasta]);
    $datos_financieros = $financieroStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Reporte de Expedientes CORREGIDO
if ($tipo_reporte == 'expedientes') {
    $expedientesQuery = "
        SELECT 
            e.tipo,
            e.estado,
            COUNT(*) as cantidad,
            COALESCE(SUM(e.honorarios), 0) as honorarios_totales,
            COALESCE(SUM(
                (SELECT COALESCE(SUM(p.monto), 0) 
                 FROM pagos p 
                 WHERE p.expediente_id = e.id AND p.tipo_pago = 'honorario')
            ), 0) as honorarios_pagados
        FROM expedientes e
        WHERE e.fecha_creacion BETWEEN :fecha_desde AND :fecha_hasta
        GROUP BY e.tipo, e.estado
        ORDER BY e.tipo, e.estado
    ";
    
    $expedientesStmt = $db->prepare($expedientesQuery);
    $expedientesStmt->execute([':fecha_desde' => $fecha_desde, ':fecha_hasta' => $fecha_hasta]);
    $datos_expedientes = $expedientesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular promedios después de obtener los datos
    foreach ($datos_expedientes as &$fila) {
        $fila['honorarios_promedio'] = $fila['cantidad'] > 0 ? $fila['honorarios_totales'] / $fila['cantidad'] : 0;
    }
    unset($fila); // Liberar referencia
}

// Reporte de Métodos de Pago CORREGIDO
if ($tipo_reporte == 'metodos_pago') {
    // Primero obtener totales para calcular porcentajes
    $totalesQuery = "
        SELECT 
            COUNT(*) as total_cantidad,
            COALESCE(SUM(monto), 1) as total_monto
        FROM pagos 
        WHERE fecha_pago BETWEEN :fecha_desde AND :fecha_hasta
    ";
    $totalesStmt = $db->prepare($totalesQuery);
    $totalesStmt->execute([':fecha_desde' => $fecha_desde, ':fecha_hasta' => $fecha_hasta]);
    $totales = $totalesStmt->fetch(PDO::FETCH_ASSOC);
    
    $metodosQuery = "
        SELECT 
            metodo_pago,
            COUNT(*) as cantidad,
            COALESCE(SUM(monto), 0) as total
        FROM pagos 
        WHERE fecha_pago BETWEEN :fecha_desde AND :fecha_hasta
        GROUP BY metodo_pago
        ORDER BY total DESC
    ";
    
    $metodosStmt = $db->prepare($metodosQuery);
    $metodosStmt->execute([':fecha_desde' => $fecha_desde, ':fecha_hasta' => $fecha_hasta]);
    $datos_metodos = $metodosStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular porcentajes
    foreach ($datos_metodos as &$metodo) {
        $metodo['porcentaje_cantidad'] = $totales['total_cantidad'] > 0 ? 
            ($metodo['cantidad'] / $totales['total_cantidad']) * 100 : 0;
        $metodo['porcentaje_monto'] = $totales['total_monto'] > 0 ? 
            ($metodo['total'] / $totales['total_monto']) * 100 : 0;
    }
    unset($metodo); // Liberar referencia
}

// Top Clientes CORREGIDO
if ($tipo_reporte == 'top_clientes') {
    $clientesQuery = "
        SELECT 
            c.nombre,
            c.dni,
            COUNT(DISTINCT e.id) as cantidad_expedientes,
            COALESCE(SUM(e.honorarios), 0) as honorarios_totales,
            COALESCE(SUM(
                (SELECT COALESCE(SUM(p.monto), 0) 
                 FROM pagos p 
                 WHERE p.expediente_id = e.id AND p.tipo_pago = 'honorario')
            ), 0) as total_pagado
        FROM clientes c
        LEFT JOIN expedientes e ON e.cliente_id = c.id
        WHERE e.fecha_creacion BETWEEN :fecha_desde AND :fecha_hasta
        GROUP BY c.id, c.nombre, c.dni
        HAVING honorarios_totales > 0
        ORDER BY honorarios_totales DESC
        LIMIT 10
    ";
    
    $clientesStmt = $db->prepare($clientesQuery);
    $clientesStmt->execute([':fecha_desde' => $fecha_desde, ':fecha_hasta' => $fecha_hasta]);
    $datos_clientes = $clientesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular saldo pendiente
    foreach ($datos_clientes as &$cliente) {
        $cliente['saldo_pendiente'] = $cliente['honorarios_totales'] - $cliente['total_pagado'];
    }
    unset($cliente); // Liberar referencia
}
?>

<div class="container-fluid">
    <div class="row">
        <?php include('includes/sidebar.php'); ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-chart-pie me-2"></i>
                    Reportes y Estadísticas
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <button class="btn btn-outline-primary me-2" onclick="window.print()">
                        <i class="fas fa-print me-1"></i>
                        Imprimir
                    </button>
                    <button class="btn btn-success" onclick="exportToExcel()">
                        <i class="fas fa-file-excel me-1"></i>
                        Exportar Excel
                    </button>
                </div>
            </div>

            <!-- Filtros -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-filter me-2"></i>
                        Filtros del Reporte
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <label for="tipo_reporte" class="form-label">Tipo de Reporte</label>
                            <select class="form-select" id="tipo_reporte" name="tipo_reporte" onchange="this.form.submit()">
                                <option value="financiero" <?php echo $tipo_reporte == 'financiero' ? 'selected' : ''; ?>>Reporte Financiero</option>
                                <option value="expedientes" <?php echo $tipo_reporte == 'expedientes' ? 'selected' : ''; ?>>Reporte de Expedientes</option>
                                <option value="metodos_pago" <?php echo $tipo_reporte == 'metodos_pago' ? 'selected' : ''; ?>>Métodos de Pago</option>
                                <option value="top_clientes" <?php echo $tipo_reporte == 'top_clientes' ? 'selected' : ''; ?>>Top Clientes</option>
                            </select>
                        </div>
                        
                        <?php if ($tipo_reporte == 'financiero'): ?>
                        <div class="col-md-2">
                            <label for="agrupacion" class="form-label">Agrupación</label>
                            <select class="form-select" id="agrupacion" name="agrupacion" onchange="this.form.submit()">
                                <option value="diario" <?php echo $agrupacion == 'diario' ? 'selected' : ''; ?>>Diario</option>
                                <option value="mensual" <?php echo $agrupacion == 'mensual' ? 'selected' : ''; ?>>Mensual</option>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="col-md-3">
                            <label for="fecha_desde" class="form-label">Fecha Desde</label>
                            <input type="date" class="form-control" id="fecha_desde" name="fecha_desde" 
                                   value="<?php echo $fecha_desde; ?>" max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="fecha_hasta" class="form-label">Fecha Hasta</label>
                            <input type="date" class="form-control" id="fecha_hasta" name="fecha_hasta" 
                                   value="<?php echo $fecha_hasta; ?>" max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Estadísticas Rápidas -->
            <div class="row mb-4">
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Expedientes Activos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $estadisticas['expedientes_activos']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-folder fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Total Clientes</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $estadisticas['total_clientes']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-users fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Total Pagos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $estadisticas['total_pagos']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Ingresos Totales</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($estadisticas['total_ingresos'], 2, ',', '.'); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-secondary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                        Expedientes Archivados</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $estadisticas['expedientes_archivados']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-archive fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-dark shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-dark text-uppercase mb-1">
                                        Total Expedientes</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $estadisticas['total_expedientes']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-folder-open fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reporte Financiero -->
            <?php if ($tipo_reporte == 'financiero'): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line me-2"></i>
                        Reporte Financiero - <?php echo $agrupacion == 'mensual' ? 'Mensual' : 'Diario'; ?>
                        <small class="text-muted ms-2">(<?php echo date('d/m/Y', strtotime($fecha_desde)); ?> al <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>)</small>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (count($datos_financieros) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="tablaReporte">
                                <thead class="table-light">
                                    <tr>
                                        <th>Periodo</th>
                                        <th>Cantidad de Pagos</th>
                                        <th>Honorarios</th>
                                        <th>Gastos</th>
                                        <th>Adelantos</th>
                                        <th>Total</th>
                                        <th>Promedio por Pago</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_general = 0;
                                    $total_honorarios = 0;
                                    $total_gastos = 0;
                                    $total_adelantos = 0;
                                    $total_pagos = 0;
                                    ?>
                                    <?php foreach ($datos_financieros as $fila): ?>
                                    <?php
                                        $total_general += $fila['total'];
                                        $total_honorarios += $fila['honorarios'];
                                        $total_gastos += $fila['gastos'];
                                        $total_adelantos += $fila['adelantos'];
                                        $total_pagos += $fila['cantidad_pagos'];
                                        $promedio = $fila['cantidad_pagos'] > 0 ? $fila['total'] / $fila['cantidad_pagos'] : 0;
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo $fila['periodo_nombre']; ?></td>
                                        <td><?php echo $fila['cantidad_pagos']; ?></td>
                                        <td class="text-success">$<?php echo number_format($fila['honorarios'], 2, ',', '.'); ?></td>
                                        <td class="text-warning">$<?php echo number_format($fila['gastos'], 2, ',', '.'); ?></td>
                                        <td class="text-info">$<?php echo number_format($fila['adelantos'], 2, ',', '.'); ?></td>
                                        <td class="fw-bold text-primary">$<?php echo number_format($fila['total'], 2, ',', '.'); ?></td>
                                        <td>$<?php echo number_format($promedio, 2, ',', '.'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-dark">
                                    <tr>
                                        <td class="fw-bold">TOTALES</td>
                                        <td class="fw-bold"><?php echo $total_pagos; ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_honorarios, 2, ',', '.'); ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_gastos, 2, ',', '.'); ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_adelantos, 2, ',', '.'); ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_general, 2, ',', '.'); ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_pagos > 0 ? $total_general / $total_pagos : 0, 2, ',', '.'); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No hay datos financieros para el período seleccionado</h4>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Reporte de Expedientes -->
            <?php if ($tipo_reporte == 'expedientes'): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-folder me-2"></i>
                        Reporte de Expedientes por Tipo y Estado
                        <small class="text-muted ms-2">(<?php echo date('d/m/Y', strtotime($fecha_desde)); ?> al <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>)</small>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (count($datos_expedientes) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="tablaReporte">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Cantidad</th>
                                        <th>Honorarios Totales</th>
                                        <th>Honorarios Pagados</th>
                                        <th>Saldo Pendiente</th>
                                        <th>Honorarios Promedio</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_expedientes = 0;
                                    $total_honorarios = 0;
                                    $total_pagado = 0;
                                    ?>
                                    <?php foreach ($datos_expedientes as $fila): ?>
                                    <?php
                                        $saldo = $fila['honorarios_totales'] - $fila['honorarios_pagados'];
                                        $total_expedientes += $fila['cantidad'];
                                        $total_honorarios += $fila['honorarios_totales'];
                                        $total_pagado += $fila['honorarios_pagados'];
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo ucfirst($fila['tipo']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $fila['estado'] == 'activo' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($fila['estado']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $fila['cantidad']; ?></td>
                                        <td class="text-primary">$<?php echo number_format($fila['honorarios_totales'], 2, ',', '.'); ?></td>
                                        <td class="text-success">$<?php echo number_format($fila['honorarios_pagados'], 2, ',', '.'); ?></td>
                                        <td class="text-<?php echo $saldo > 0 ? 'danger' : 'success'; ?>">
                                            $<?php echo number_format($saldo, 2, ',', '.'); ?>
                                        </td>
                                        <td>$<?php echo number_format($fila['honorarios_promedio'], 2, ',', '.'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-dark">
                                    <tr>
                                        <td colspan="2" class="fw-bold">TOTALES</td>
                                        <td class="fw-bold"><?php echo $total_expedientes; ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_honorarios, 2, ',', '.'); ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_pagado, 2, ',', '.'); ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_honorarios - $total_pagado, 2, ',', '.'); ?></td>
                                        <td class="fw-bold">$<?php echo number_format($total_expedientes > 0 ? $total_honorarios / $total_expedientes : 0, 2, ',', '.'); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No hay datos de expedientes para el período seleccionado</h4>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Métodos de Pago -->
            <?php if ($tipo_reporte == 'metodos_pago'): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-credit-card me-2"></i>
                        Distribución por Métodos de Pago
                        <small class="text-muted ms-2">(<?php echo date('d/m/Y', strtotime($fecha_desde)); ?> al <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>)</small>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (count($datos_metodos) > 0): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover" id="tablaReporte">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Método de Pago</th>
                                                <th>Cantidad</th>
                                                <th>Total</th>
                                                <th>% Cantidad</th>
                                                <th>% Monto</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($datos_metodos as $fila): ?>
                                            <tr>
                                                <td class="fw-bold">
                                                    <i class="fas fa-<?php echo getMetodoPagoIcon($fila['metodo_pago']); ?> me-2"></i>
                                                    <?php echo ucfirst($fila['metodo_pago']); ?>
                                                </td>
                                                <td><?php echo $fila['cantidad']; ?></td>
                                                <td class="text-success">$<?php echo number_format($fila['total'], 2, ',', '.'); ?></td>
                                                <td><?php echo number_format($fila['porcentaje_cantidad'], 1); ?>%</td>
                                                <td><?php echo number_format($fila['porcentaje_monto'], 1); ?>%</td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <canvas id="graficoMetodos" width="400" height="300"></canvas>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No hay datos de métodos de pago para el período seleccionado</h4>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Top Clientes -->
            <?php if ($tipo_reporte == 'top_clientes'): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-trophy me-2"></i>
                        Top 10 Clientes por Honorarios
                        <small class="text-muted ms-2">(<?php echo date('d/m/Y', strtotime($fecha_desde)); ?> al <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>)</small>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (count($datos_clientes) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="tablaReporte">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Cliente</th>
                                        <th>DNI</th>
                                        <th>Expedientes</th>
                                        <th>Honorarios Totales</th>
                                        <th>Total Pagado</th>
                                        <th>Saldo Pendiente</th>
                                        <th>% Pagado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($datos_clientes as $index => $cliente): ?>
                                    <?php
                                        $porcentaje_pagado = $cliente['honorarios_totales'] > 0 ? 
                                            ($cliente['total_pagado'] / $cliente['honorarios_totales']) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo $index + 1; ?></td>
                                        <td class="fw-bold"><?php echo $cliente['nombre']; ?></td>
                                        <td><?php echo $cliente['dni'] ?: 'N/A'; ?></td>
                                        <td><?php echo $cliente['cantidad_expedientes']; ?></td>
                                        <td class="text-primary">$<?php echo number_format($cliente['honorarios_totales'], 2, ',', '.'); ?></td>
                                        <td class="text-success">$<?php echo number_format($cliente['total_pagado'], 2, ',', '.'); ?></td>
                                        <td class="text-<?php echo $cliente['saldo_pendiente'] > 0 ? 'danger' : 'success'; ?>">
                                            $<?php echo number_format($cliente['saldo_pendiente'], 2, ',', '.'); ?>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar <?php echo $porcentaje_pagado == 100 ? 'bg-success' : ($porcentaje_pagado >= 50 ? 'bg-warning' : 'bg-danger'); ?>" 
                                                     role="progressbar" 
                                                     style="width: <?php echo $porcentaje_pagado; ?>%"
                                                     aria-valuenow="<?php echo $porcentaje_pagado; ?>" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="100">
                                                    <?php echo number_format($porcentaje_pagado, 1); ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No hay datos de clientes para el período seleccionado</h4>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function exportToExcel() {
    const tabla = document.getElementById('tablaReporte');
    if (!tabla) {
        alert('No hay datos para exportar');
        return;
    }
    
    const html = tabla.outerHTML;
    
    // Crear un blob con la tabla HTML
    const blob = new Blob([html], { type: 'application/vnd.ms-excel' });
    
    // Crear un enlace de descarga
    const enlace = document.createElement('a');
    enlace.href = URL.createObjectURL(blob);
    enlace.download = 'reporte_<?php echo $tipo_reporte; ?>_<?php echo date('Y-m-d'); ?>.xls';
    enlace.click();
}

// Gráfico para métodos de pago
<?php if ($tipo_reporte == 'metodos_pago' && count($datos_metodos) > 0): ?>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('graficoMetodos').getContext('2d');
    const datos = <?php echo json_encode($datos_metodos); ?>;
    
    const labels = datos.map(item => {
        const metodos = {
            'efectivo': 'Efectivo',
            'transferencia': 'Transferencia',
            'tarjeta': 'Tarjeta',
            'cheque': 'Cheque'
        };
        return metodos[item.metodo_pago] || item.metodo_pago;
    });
    
    const montos = datos.map(item => parseFloat(item.total));
    const colores = ['#28a745', '#17a2b8', '#ffc107', '#dc3545', '#6c757d'];
    
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: montos,
                backgroundColor: colores,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                title: {
                    display: true,
                    text: 'Distribución por Métodos de Pago'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: $${value.toLocaleString('es-AR')} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
});
<?php endif; ?>

// Auto-submit al cambiar fechas
document.getElementById('fecha_desde').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('fecha_hasta').addEventListener('change', function() {
    this.form.submit();
});
</script>

<?php 
// Función auxiliar para íconos de métodos de pago
function getMetodoPagoIcon($metodo) {
    $iconos = [
        'efectivo' => 'money-bill-wave',
        'transferencia' => 'exchange-alt',
        'tarjeta' => 'credit-card',
        'cheque' => 'file-invoice-dollar'
    ];
    return $iconos[$metodo] ?? 'money-bill-wave';
}
?>

<?php include('includes/footer.php'); ?>