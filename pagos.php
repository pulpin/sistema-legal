<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();
checkFinancialAccess(); // Solo administradores

$database = new Database();
$db = $database->getConnection();

// Búsqueda y filtros
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$tipo_pago = isset($_GET['tipo_pago']) ? sanitizeInput($_GET['tipo_pago']) : '';
$metodo_pago = isset($_GET['metodo_pago']) ? sanitizeInput($_GET['metodo_pago']) : '';
$fecha_desde = isset($_GET['fecha_desde']) ? sanitizeInput($_GET['fecha_desde']) : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? sanitizeInput($_GET['fecha_hasta']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construir consulta con filtros
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(e.numero_expediente LIKE :search OR e.caratula LIKE :search OR c.nombre LIKE :search OR p.descripcion LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($tipo_pago)) {
    $whereConditions[] = "p.tipo_pago = :tipo_pago";
    $params[':tipo_pago'] = $tipo_pago;
}

if (!empty($metodo_pago)) {
    $whereConditions[] = "p.metodo_pago = :metodo_pago";
    $params[':metodo_pago'] = $metodo_pago;
}

if (!empty($fecha_desde)) {
    $whereConditions[] = "p.fecha_pago >= :fecha_desde";
    $params[':fecha_desde'] = $fecha_desde;
}

if (!empty($fecha_hasta)) {
    $whereConditions[] = "p.fecha_pago <= :fecha_hasta";
    $params[':fecha_hasta'] = $fecha_hasta;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Obtener total de pagos para paginación
$countQuery = "SELECT COUNT(*) as total 
               FROM pagos p 
               LEFT JOIN expedientes e ON p.expediente_id = e.id 
               LEFT JOIN clientes c ON e.cliente_id = c.id 
               $whereClause";
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalPagos = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalPagos / $limit);

// Obtener pagos
/*$query = "SELECT p.*, e.numero_expediente, e.caratula, e.honorarios as honorarios_expediente,
          c.nombre as cliente_nombre, c.telefono as cliente_telefono
          FROM pagos p 
          LEFT JOIN expedientes e ON p.expediente_id = e.id 
          LEFT JOIN clientes c ON e.cliente_id = c.id 
          $whereClause 
          ORDER BY p.fecha_pago DESC, p.fecha_creacion DESC 
          LIMIT :limit OFFSET :offset";*/

// En la consulta SQL, modifica el LEFT JOIN para manejar NULL
$query = "SELECT p.*, 
          e.numero_expediente, e.caratula, e.honorarios as honorarios_expediente, e.tipo as tipo_expediente,
          c.nombre as cliente_nombre, c.telefono as cliente_telefono, c.dni as cliente_dni
          FROM pagos p 
          LEFT JOIN expedientes e ON p.expediente_id = e.id 
          LEFT JOIN clientes c ON (e.cliente_id = c.id OR p.expediente_id IS NULL) 
          $whereClause 
          ORDER BY p.fecha_pago DESC, p.fecha_creacion DESC 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas financieras
$statsQuery = "SELECT 
               COUNT(*) as total_pagos,
               COALESCE(SUM(monto), 0) as total_ingresos,
               COALESCE(SUM(CASE WHEN tipo_pago = 'honorario' THEN monto ELSE 0 END), 0) as total_honorarios,
               COALESCE(SUM(CASE WHEN tipo_pago = 'gastos' THEN monto ELSE 0 END), 0) as total_gastos,
               COALESCE(SUM(CASE WHEN tipo_pago = 'adelanto' THEN monto ELSE 0 END), 0) as total_adelantos,
               COALESCE(SUM(CASE WHEN MONTH(fecha_pago) = MONTH(CURDATE()) AND YEAR(fecha_pago) = YEAR(CURDATE()) THEN monto ELSE 0 END), 0) as ingresos_mes
               FROM pagos";
$stats = $db->query($statsQuery)->fetch(PDO::FETCH_ASSOC);

// Totales por método de pago
$metodosQuery = "SELECT metodo_pago, COUNT(*) as cantidad, COALESCE(SUM(monto), 0) as total
                 FROM pagos 
                 GROUP BY metodo_pago 
                 ORDER BY total DESC";
$metodosStats = $db->query($metodosQuery)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-chart-bar me-2"></i>
                    Control Financiero
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="registrar_pago.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-1"></i>
                        Registrar Pago
                    </a>
                </div>
            </div>

            <!-- Estadísticas Financieras -->
            <div class="row mb-4">
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Ingresos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($stats['total_ingresos'], 2, ',', '.'); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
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
                                        Honorarios</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($stats['total_honorarios'], 2, ',', '.'); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-briefcase fa-2x text-gray-300"></i>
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
                                        Gastos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($stats['total_gastos'], 2, ',', '.'); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-receipt fa-2x text-gray-300"></i>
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
                                        Adelantos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($stats['total_adelantos'], 2, ',', '.'); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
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
                                        Este Mes</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($stats['ingresos_mes'], 2, ',', '.'); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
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
                                        Total Pagos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_pagos']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-list fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Métodos de Pago -->
            <div class="row mb-4">
                <?php foreach ($metodosStats as $metodo): ?>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title text-muted mb-1"><?php echo ucfirst($metodo['metodo_pago']); ?></h6>
                                    <h4 class="mb-0">$<?php echo number_format($metodo['total'], 2, ',', '.'); ?></h4>
                                </div>
                                <div class="align-self-center">
                                    <span class="badge bg-primary"><?php echo $metodo['cantidad']; ?> pagos</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Filtros y Búsqueda -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Buscar por expediente, cliente..." 
                                   value="<?php echo $search; ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="tipo_pago">
                                <option value="">Todos los tipos</option>
                                <option value="honorario" <?php echo $tipo_pago == 'honorario' ? 'selected' : ''; ?>>Honorarios</option>
                                <option value="gastos" <?php echo $tipo_pago == 'gastos' ? 'selected' : ''; ?>>Gastos</option>
                                <option value="adelanto" <?php echo $tipo_pago == 'adelanto' ? 'selected' : ''; ?>>Adelantos</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="metodo_pago">
                                <option value="">Todos los métodos</option>
                                <option value="efectivo" <?php echo $metodo_pago == 'efectivo' ? 'selected' : ''; ?>>Efectivo</option>
                                <option value="transferencia" <?php echo $metodo_pago == 'transferencia' ? 'selected' : ''; ?>>Transferencia</option>
                                <option value="tarjeta" <?php echo $metodo_pago == 'tarjeta' ? 'selected' : ''; ?>>Tarjeta</option>
                                <option value="cheque" <?php echo $metodo_pago == 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="fecha_desde" 
                                   value="<?php echo $fecha_desde; ?>" 
                                   placeholder="Desde">
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="fecha_hasta" 
                                   value="<?php echo $fecha_hasta; ?>" 
                                   placeholder="Hasta">
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-outline-primary w-100" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">
                                <?php echo $totalPagos; ?> pago(s) encontrado(s)
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Lista de Pagos -->
            <div class="card">
                <div class="card-body">
                    <?php if (count($pagos) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Expediente</th>
                                        <th>Cliente</th>
                                        <th>Monto</th>
                                        <th>Tipo</th>
                                        <th>Método</th>
                                        <th>Descripción</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pagos as $pago): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo formatDate($pago['fecha_pago']); ?></div>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($pago['fecha_creacion'])); ?></small>
                                        </td>
                                        <td>
    <?php if (!empty($pago['numero_expediente'])): ?>
        <div class="fw-bold">
            <a href="expediente_detalle.php?id=<?php echo $pago['expediente_id']; ?>" class="text-decoration-none">
                <?php echo $pago['numero_expediente']; ?>
            </a>
        </div>
        <small class="text-muted"><?php echo substr($pago['caratula'], 0, 30); ?>...</small>
        <div>
            <small class="badge bg-secondary"><?php echo $pago['tipo_expediente'] ?? ''; ?></small>
        </div>
    <?php else: ?>
        <div class="fw-bold text-info">
            <i class="fas fa-stethoscope me-1"></i>CONSULTA
        </div>
        <small class="text-muted">Sin expediente asociado</small>
    <?php endif; ?>
</td>
                                        <td>
                                            <div class="fw-bold"><?php echo $pago['cliente_nombre']; ?></div>
                                            <?php if (!empty($pago['cliente_telefono'])): ?>
                                            <small class="text-muted"><?php echo $pago['cliente_telefono']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-success">$<?php echo number_format($pago['monto'], 2, ',', '.'); ?></div>
                                            <?php if ($pago['honorarios_expediente'] > 0): ?>
                                            <?php 
                                                $porcentaje = ($pago['monto'] / $pago['honorarios_expediente']) * 100;
                                                if ($pago['tipo_pago'] == 'honorario'):
                                            ?>
                                            <small class="text-muted"><?php echo number_format($porcentaje, 1); ?>% del total</small>
                                            <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $tipo_colors = [
                                                'honorario' => 'success',
                                                'gastos' => 'warning',
                                                'adelanto' => 'info'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $tipo_colors[$pago['tipo_pago']] ?? 'secondary'; ?>">
                                                <?php echo ucfirst($pago['tipo_pago']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $metodo_icons = [
                                                'efectivo' => 'money-bill',
                                                'transferencia' => 'exchange-alt',
                                                'tarjeta' => 'credit-card',
                                                'cheque' => 'file-invoice-dollar'
                                            ];
                                            ?>
                                            <span class="badge bg-light text-dark">
                                                <i class="fas fa-<?php echo $metodo_icons[$pago['metodo_pago']] ?? 'money-bill'; ?> me-1"></i>
                                                <?php echo ucfirst($pago['metodo_pago']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 150px;" 
                                                 title="<?php echo $pago['descripcion']; ?>">
                                                <?php echo $pago['descripcion'] ?: 'Sin descripción'; ?>
                                            </div>
                                            <?php if (!empty($pago['comprobante'])): ?>
                                            <small class="text-primary">
                                                <i class="fas fa-paperclip"></i> Comprobante
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="editar_pago.php?id=<?php echo $pago['id']; ?>" 
                                                   class="btn btn-outline-secondary" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="eliminar_pago.php?id=<?php echo $pago['id']; ?>" 
                                                   class="btn btn-outline-danger btn-delete" 
                                                   title="Eliminar"
                                                   onclick="return confirm('¿Está seguro de eliminar este pago?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginación -->
                        <?php if ($totalPages > 1): ?>
                        <nav aria-label="Paginación">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&tipo_pago=<?php echo $tipo_pago; ?>&metodo_pago=<?php echo $metodo_pago; ?>&fecha_desde=<?php echo $fecha_desde; ?>&fecha_hasta=<?php echo $fecha_hasta; ?>">Anterior</a>
                                </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&tipo_pago=<?php echo $tipo_pago; ?>&metodo_pago=<?php echo $metodo_pago; ?>&fecha_desde=<?php echo $fecha_desde; ?>&fecha_hasta=<?php echo $fecha_hasta; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&tipo_pago=<?php echo $tipo_pago; ?>&metodo_pago=<?php echo $metodo_pago; ?>&fecha_desde=<?php echo $fecha_desde; ?>&fecha_hasta=<?php echo $fecha_hasta; ?>">Siguiente</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No se encontraron pagos</h4>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($tipo_pago) || !empty($metodo_pago) || !empty($fecha_desde) || !empty($fecha_hasta)): ?>
                                Intenta con otros términos de búsqueda
                                <?php else: ?>
                                Comienza registrando tu primer pago
                                <?php endif; ?>
                            </p>
                            <a href="registrar_pago.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-1"></i>
                                Registrar Pago
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>