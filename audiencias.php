<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

// Búsqueda y filtros
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$estado = isset($_GET['estado']) ? sanitizeInput($_GET['estado']) : '';
$fecha_desde = isset($_GET['fecha_desde']) ? sanitizeInput($_GET['fecha_desde']) : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? sanitizeInput($_GET['fecha_hasta']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construir consulta con filtros
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(e.numero_expediente LIKE :search OR e.caratula LIKE :search OR c.nombre LIKE :search OR a.tipo_audiencia LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($estado)) {
    if ($estado == 'pendiente') {
        $whereConditions[] = "a.notificado = 0 AND a.fecha_audiencia >= CURDATE()";
    } elseif ($estado == 'notificado') {
        $whereConditions[] = "a.notificado = 1";
    } elseif ($estado == 'vencida') {
        $whereConditions[] = "a.fecha_audiencia < CURDATE() AND a.notificado = 0";
    }
}

if (!empty($fecha_desde)) {
    $whereConditions[] = "DATE(a.fecha_audiencia) >= :fecha_desde";
    $params[':fecha_desde'] = $fecha_desde;
}

if (!empty($fecha_hasta)) {
    $whereConditions[] = "DATE(a.fecha_audiencia) <= :fecha_hasta";
    $params[':fecha_hasta'] = $fecha_hasta;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Obtener total de audiencias para paginación
$countQuery = "SELECT COUNT(*) as total 
               FROM audiencias a 
               LEFT JOIN expedientes e ON a.expediente_id = e.id 
               LEFT JOIN clientes c ON e.cliente_id = c.id 
               $whereClause";
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalAudiencias = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalAudiencias / $limit);

// Obtener audiencias
$query = "SELECT a.*, e.numero_expediente, e.caratula, e.tipo as tipo_expediente,
          c.nombre as cliente_nombre, c.telefono as cliente_telefono
          FROM audiencias a 
          LEFT JOIN expedientes e ON a.expediente_id = e.id 
          LEFT JOIN clientes c ON e.cliente_id = c.id 
          $whereClause 
          ORDER BY a.fecha_audiencia ASC 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$audiencias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas rápidas
$statsQuery = "SELECT 
               COUNT(*) as total,
               SUM(CASE WHEN notificado = 0 AND fecha_audiencia >= CURDATE() THEN 1 ELSE 0 END) as pendientes,
               SUM(CASE WHEN notificado = 1 THEN 1 ELSE 0 END) as notificadas,
               SUM(CASE WHEN fecha_audiencia < CURDATE() AND notificado = 0 THEN 1 ELSE 0 END) as vencidas,
               SUM(CASE WHEN DATE(fecha_audiencia) = CURDATE() THEN 1 ELSE 0 END) as hoy
               FROM audiencias";
$stats = $db->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-gavel me-2"></i>
                    Gestión de Audiencias
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="nueva_audiencia.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-1"></i>
                        Nueva Audiencia
                    </a>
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
                                        Total</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-gavel fa-2x text-gray-300"></i>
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
                                        Pendientes</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pendientes']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clock fa-2x text-gray-300"></i>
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
                                        Notificadas</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['notificadas']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-bell fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 mb-4">
                    <div class="card border-left-danger shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                        Vencidas</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['vencidas']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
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
                                        Hoy</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['hoy']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar-day fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
                            <select class="form-select" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="pendiente" <?php echo $estado == 'pendiente' ? 'selected' : ''; ?>>Pendientes</option>
                                <option value="notificado" <?php echo $estado == 'notificado' ? 'selected' : ''; ?>>Notificadas</option>
                                <option value="vencida" <?php echo $estado == 'vencida' ? 'selected' : ''; ?>>Vencidas</option>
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
                        <div class="col-md-2">
                            <a href="audiencias.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">
                                <?php echo $totalAudiencias; ?> audiencia(s) encontrada(s)
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Lista de Audiencias -->
            <div class="card">
                <div class="card-body">
                    <?php if (count($audiencias) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha y Hora</th>
                                        <th>Expediente</th>
                                        <th>Cliente</th>
                                        <th>Tipo de Audiencia</th>
                                        <th>Descripción</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($audiencias as $audiencia): 
                                        $es_vencida = strtotime($audiencia['fecha_audiencia']) < time() && $audiencia['notificado'] == 0;
                                        $es_hoy = date('Y-m-d', strtotime($audiencia['fecha_audiencia'])) == date('Y-m-d');
                                    ?>
                                    <tr class="<?php echo $es_vencida ? 'table-danger' : ($es_hoy ? 'table-warning' : ''); ?>">
                                        <td>
                                            <div class="fw-bold"><?php echo formatDateTime($audiencia['fecha_audiencia']); ?></div>
                                            <?php if ($es_hoy): ?>
                                            <small class="text-warning"><i class="fas fa-exclamation-circle"></i> Hoy</small>
                                            <?php elseif ($es_vencida): ?>
                                            <small class="text-danger"><i class="fas fa-exclamation-triangle"></i> Vencida</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold">
                                                <a href="expediente_detalle.php?id=<?php echo $audiencia['expediente_id']; ?>" class="text-decoration-none">
                                                    <?php echo $audiencia['numero_expediente']; ?>
                                                </a>
                                            </div>
                                            <small class="text-muted"><?php echo getTipoExpediente($audiencia['tipo_expediente']); ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?php echo $audiencia['cliente_nombre']; ?></div>
                                            <?php if (!empty($audiencia['cliente_telefono'])): ?>
                                            <small class="text-muted"><?php echo $audiencia['cliente_telefono']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $audiencia['tipo_audiencia']; ?></span>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 200px;" 
                                                 title="<?php echo $audiencia['descripcion']; ?>">
                                                <?php echo $audiencia['descripcion'] ?: 'Sin descripción'; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($audiencia['notificado']): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-bell"></i> Notificada
                                                </span>
                                                <?php if ($audiencia['fecha_notificacion']): ?>
                                                <br>
                                                <small class="text-muted"><?php echo formatDate($audiencia['fecha_notificacion']); ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-warning">
                                                    <i class="fas fa-clock"></i> Pendiente
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="editar_audiencia.php?id=<?php echo $audiencia['id']; ?>" 
                                                   class="btn btn-outline-secondary" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if (!$audiencia['notificado']): ?>
                                                <a href="marcar_notificada.php?id=<?php echo $audiencia['id']; ?>" 
                                                   class="btn btn-outline-success" 
                                                   title="Marcar como notificada"
                                                   onclick="return confirm('¿Marcar esta audiencia como notificada al cliente?')">
                                                    <i class="fas fa-bell"></i>
                                                </a>
                                                <?php endif; ?>
                                                <a href="eliminar_audiencia.php?id=<?php echo $audiencia['id']; ?>" 
                                                   class="btn btn-outline-danger btn-delete" 
                                                   title="Eliminar"
                                                   onclick="return confirm('¿Está seguro de eliminar esta audiencia?')">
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&estado=<?php echo $estado; ?>&fecha_desde=<?php echo $fecha_desde; ?>&fecha_hasta=<?php echo $fecha_hasta; ?>">Anterior</a>
                                </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&estado=<?php echo $estado; ?>&fecha_desde=<?php echo $fecha_desde; ?>&fecha_hasta=<?php echo $fecha_hasta; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&estado=<?php echo $estado; ?>&fecha_desde=<?php echo $fecha_desde; ?>&fecha_hasta=<?php echo $fecha_hasta; ?>">Siguiente</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-gavel fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No se encontraron audiencias</h4>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($estado) || !empty($fecha_desde) || !empty($fecha_hasta)): ?>
                                Intenta con otros términos de búsqueda
                                <?php else: ?>
                                Comienza agregando tu primera audiencia
                                <?php endif; ?>
                            </p>
                            <a href="nueva_audiencia.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-1"></i>
                                Agregar Audiencia
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>