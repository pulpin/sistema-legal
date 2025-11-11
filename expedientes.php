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
$tipo = isset($_GET['tipo']) ? sanitizeInput($_GET['tipo']) : '';
$estado = isset($_GET['estado']) ? sanitizeInput($_GET['estado']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construir consulta con filtros
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(e.numero_expediente LIKE :search OR e.caratula LIKE :search OR c.nombre LIKE :search OR e.juzgado LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($tipo)) {
    $whereConditions[] = "e.tipo = :tipo";
    $params[':tipo'] = $tipo;
}

if (!empty($estado)) {
    $whereConditions[] = "e.estado = :estado";
    $params[':estado'] = $estado;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Obtener total de expedientes para paginación
$countQuery = "SELECT COUNT(*) as total 
               FROM expedientes e 
               LEFT JOIN clientes c ON e.cliente_id = c.id 
               $whereClause";
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalExpedientes = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalExpedientes / $limit);

// Obtener expedientes
$query = "SELECT e.*, c.nombre as cliente_nombre, c.telefono as cliente_telefono,
          u.nombre as abogado_nombre,
          (SELECT COUNT(*) FROM movimientos m WHERE m.expediente_id = e.id) as total_movimientos,
          (SELECT COUNT(*) FROM audiencias a WHERE a.expediente_id = e.id AND a.fecha_audiencia >= CURDATE()) as audiencias_pendientes
          FROM expedientes e 
          LEFT JOIN clientes c ON e.cliente_id = c.id 
          LEFT JOIN usuarios u ON e.abogado_id = u.id 
          $whereClause 
          ORDER BY e.fecha_creacion DESC 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$expedientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-folder me-2"></i>
                    Gestión de Expedientes
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="nuevo_expediente.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-1"></i>
                        Nuevo Expediente
                    </a>
                </div>
            </div>

            <!-- Filtros y Búsqueda -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Buscar por número, carátula, cliente..." 
                                   value="<?php echo $search; ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="tipo">
                                <option value="">Todos los tipos</option>
                                <option value="civil" <?php echo $tipo == 'civil' ? 'selected' : ''; ?>>Civil</option>
                                <option value="penal" <?php echo $tipo == 'penal' ? 'selected' : ''; ?>>Penal</option>
                                <option value="familia" <?php echo $tipo == 'familia' ? 'selected' : ''; ?>>Familia</option>
                                <option value="laboral" <?php echo $tipo == 'laboral' ? 'selected' : ''; ?>>Laboral</option>
                                <option value="comercial" <?php echo $tipo == 'comercial' ? 'selected' : ''; ?>>Comercial</option>
                                <option value="administrativo" <?php echo $tipo == 'administrativo' ? 'selected' : ''; ?>>Administrativo</option>
                                <option value="otros" <?php echo $tipo == 'otros' ? 'selected' : ''; ?>>Otros</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="activo" <?php echo $estado == 'activo' ? 'selected' : ''; ?>>Activo</option>
                                <option value="archivado" <?php echo $estado == 'archivado' ? 'selected' : ''; ?>>Archivado</option>
                                <option value="finalizado" <?php echo $estado == 'finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-primary w-100" type="submit">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="expedientes.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">
                                <?php echo $totalExpedientes; ?> expediente(s) encontrado(s)
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Lista de Expedientes -->
            <div class="card">
                <div class="card-body">
                    <?php if (count($expedientes) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>N° Expediente</th>
                                        <th>Cliente</th>
                                        <th>Carátula</th>
                                        <th>Tipo</th>
                                        <th>Juzgado</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expedientes as $expediente): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo $expediente['numero_expediente']; ?></div>
                                            <small class="text-muted">
                                                <?php echo formatDate($expediente['fecha_inicio']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?php echo $expediente['cliente_nombre']; ?></div>
                                            <?php if (!empty($expediente['cliente_telefono'])): ?>
                                            <small class="text-muted"><?php echo $expediente['cliente_telefono']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 200px;" 
                                                 title="<?php echo $expediente['caratula']; ?>">
                                                <?php echo $expediente['caratula']; ?>
                                            </div>
                                            <?php if ($expediente['total_movimientos'] > 0): ?>
                                            <small class="text-muted">
                                                <?php echo $expediente['total_movimientos']; ?> movimiento(s)
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php $color = getColorByTipo($expediente['tipo']); ?>
                                            <span class="badge" style="background-color: <?php echo $color; ?>">
                                                <?php echo getTipoExpediente($expediente['tipo']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($expediente['juzgado'])): ?>
                                            <small><?php echo $expediente['juzgado']; ?></small>
                                            <?php if (!empty($expediente['secretaria'])): ?>
                                            <br><small class="text-muted">Sec: <?php echo $expediente['secretaria']; ?></small>
                                            <?php endif; ?>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php $estadoInfo = getEstadoExpediente($expediente['estado']); ?>
                                            <span class="badge bg-<?php echo $estadoInfo['class']; ?>">
                                                <?php echo $estadoInfo['label']; ?>
                                            </span>
                                            <?php if ($expediente['audiencias_pendientes'] > 0): ?>
                                            <br>
                                            <small class="text-warning">
                                                <i class="fas fa-calendar"></i> <?php echo $expediente['audiencias_pendientes']; ?> aud.
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="expediente_detalle.php?id=<?php echo $expediente['id']; ?>" 
                                                   class="btn btn-outline-primary" 
                                                   title="Ver detalle">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="editar_expediente.php?id=<?php echo $expediente['id']; ?>" 
                                                   class="btn btn-outline-secondary" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="nuevo_movimiento.php?expediente_id=<?php echo $expediente['id']; ?>" 
                                                   class="btn btn-outline-success" 
                                                   title="Agregar movimiento">
                                                    <i class="fas fa-plus"></i>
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&tipo=<?php echo $tipo; ?>&estado=<?php echo $estado; ?>">Anterior</a>
                                </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&tipo=<?php echo $tipo; ?>&estado=<?php echo $estado; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&tipo=<?php echo $tipo; ?>&estado=<?php echo $estado; ?>">Siguiente</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No se encontraron expedientes</h4>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($tipo) || !empty($estado)): ?>
                                Intenta con otros términos de búsqueda
                                <?php else: ?>
                                Comienza agregando tu primer expediente
                                <?php endif; ?>
                            </p>
                            <a href="nuevo_expediente.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-1"></i>
                                Agregar Expediente
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>