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
$tipo_consulta = isset($_GET['tipo_consulta']) ? sanitizeInput($_GET['tipo_consulta']) : '';
$fecha = isset($_GET['fecha']) ? sanitizeInput($_GET['fecha']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construir consulta con filtros
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(t.nombre_apellido LIKE :search OR c.nombre LIKE :search OR t.telefono LIKE :search OR t.email LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($estado)) {
    $whereConditions[] = "t.estado = :estado";
    $params[':estado'] = $estado;
}

if (!empty($tipo_consulta)) {
    $whereConditions[] = "t.tipo_consulta = :tipo_consulta";
    $params[':tipo_consulta'] = $tipo_consulta;
}

if (!empty($fecha)) {
    $whereConditions[] = "DATE(t.fecha_turno) = :fecha";
    $params[':fecha'] = $fecha;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Obtener total de turnos para paginación
$countQuery = "SELECT COUNT(*) as total 
               FROM turnos t 
               LEFT JOIN clientes c ON t.cliente_id = c.id 
               LEFT JOIN usuarios u ON t.abogado_id = u.id 
               $whereClause";
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalTurnos = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalTurnos / $limit);

// Obtener turnos
$query = "SELECT t.*, c.nombre as cliente_nombre, u.nombre as abogado_nombre,
          CASE 
              WHEN t.cliente_id IS NOT NULL THEN c.nombre 
              ELSE t.nombre_apellido 
          END as nombre_completo
          FROM turnos t 
          LEFT JOIN clientes c ON t.cliente_id = c.id 
          LEFT JOIN usuarios u ON t.abogado_id = u.id 
          $whereClause 
          ORDER BY t.fecha_turno ASC 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas rápidas
$statsQuery = "SELECT 
               COUNT(*) as total,
               SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
               SUM(CASE WHEN estado = 'confirmado' THEN 1 ELSE 0 END) as confirmados,
               SUM(CASE WHEN DATE(fecha_turno) = CURDATE() THEN 1 ELSE 0 END) as hoy
               FROM turnos";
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
                    <i class="fas fa-calendar-day me-2"></i>
                    Gestión de Turnos
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="nuevo_turno.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-1"></i>
                        Nuevo Turno
                    </a>
                </div>
            </div>

            <!-- Estadísticas Rápidas -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Turnos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-4">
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
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Confirmados</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['confirmados']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-4">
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
                                   placeholder="Buscar por nombre, teléfono..." 
                                   value="<?php echo $search; ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="pendiente" <?php echo $estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="confirmado" <?php echo $estado == 'confirmado' ? 'selected' : ''; ?>>Confirmado</option>
                                <option value="realizado" <?php echo $estado == 'realizado' ? 'selected' : ''; ?>>Realizado</option>
                                <option value="cancelado" <?php echo $estado == 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                <option value="no_asistio" <?php echo $estado == 'no_asistio' ? 'selected' : ''; ?>>No Asistió</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="tipo_consulta">
                                <option value="">Todos los tipos</option>
                                <option value="nueva" <?php echo $tipo_consulta == 'nueva' ? 'selected' : ''; ?>>Nueva</option>
                                <option value="seguimiento" <?php echo $tipo_consulta == 'seguimiento' ? 'selected' : ''; ?>>Seguimiento</option>
                                <option value="administrativa" <?php echo $tipo_consulta == 'administrativa' ? 'selected' : ''; ?>>Administrativa</option>
                                <option value="otra" <?php echo $tipo_consulta == 'otra' ? 'selected' : ''; ?>>Otra</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="fecha" 
                                   value="<?php echo $fecha; ?>">
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-outline-primary w-100" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="turnos.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">
                                <?php echo $totalTurnos; ?> turno(s) encontrado(s)
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Lista de Turnos -->
            <div class="card">
                <div class="card-body">
                    <?php if (count($turnos) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha y Hora</th>
                                        <th>Persona</th>
                                        <th>Contacto</th>
                                        <th>Tipo</th>
                                        <th>Abogado</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($turnos as $turno): ?>
                                    <tr class="<?php echo strtotime($turno['fecha_turno']) < time() && $turno['estado'] == 'pendiente' ? 'table-warning' : ''; ?>">
                                        <td>
                                            <div class="fw-bold"><?php echo formatDateTime($turno['fecha_turno']); ?></div>
                                            <small class="text-muted">
                                                <?php echo $turno['duracion_minutos']; ?> min
                                            </small>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?php echo $turno['nombre_completo']; ?></div>
                                            <?php if ($turno['cliente_id']): ?>
                                            <small class="text-success">Cliente registrado</small>
                                            <?php else: ?>
                                            <small class="text-info">Nueva persona</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($turno['telefono'])): ?>
                                            <div><i class="fas fa-phone me-1 text-muted"></i> <?php echo $turno['telefono']; ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($turno['email'])): ?>
                                            <div><i class="fas fa-envelope me-1 text-muted"></i> <?php echo $turno['email']; ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo ucfirst($turno['tipo_consulta']); ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($turno['abogado_nombre'])): ?>
                                            <?php echo $turno['abogado_nombre']; ?>
                                            <?php else: ?>
                                            <span class="text-muted">Sin asignar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php $estadoInfo = getEstadoTurno($turno['estado']); ?>
                                            <span class="badge bg-<?php echo $estadoInfo['class']; ?>">
                                                <?php echo $estadoInfo['label']; ?>
                                            </span>
                                            <?php if (strtotime($turno['fecha_turno']) < time() && $turno['estado'] == 'pendiente'): ?>
                                            <br><small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Vencido</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="editar_turno.php?id=<?php echo $turno['id']; ?>" 
                                                   class="btn btn-outline-secondary" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="cambiar_estado_turno.php?id=<?php echo $turno['id']; ?>&estado=confirmado" 
                                                   class="btn btn-outline-success" 
                                                   title="Confirmar"
                                                   onclick="return confirm('¿Confirmar este turno?')">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <a href="cambiar_estado_turno.php?id=<?php echo $turno['id']; ?>&estado=cancelado" 
                                                   class="btn btn-outline-danger" 
                                                   title="Cancelar"
                                                   onclick="return confirm('¿Cancelar este turno?')">
                                                    <i class="fas fa-times"></i>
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&estado=<?php echo $estado; ?>&tipo_consulta=<?php echo $tipo_consulta; ?>&fecha=<?php echo $fecha; ?>">Anterior</a>
                                </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&estado=<?php echo $estado; ?>&tipo_consulta=<?php echo $tipo_consulta; ?>&fecha=<?php echo $fecha; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&estado=<?php echo $estado; ?>&tipo_consulta=<?php echo $tipo_consulta; ?>&fecha=<?php echo $fecha; ?>">Siguiente</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No se encontraron turnos</h4>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($estado) || !empty($tipo_consulta) || !empty($fecha)): ?>
                                Intenta con otros términos de búsqueda
                                <?php else: ?>
                                Comienza agregando tu primer turno
                                <?php endif; ?>
                            </p>
                            <a href="nuevo_turno.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-1"></i>
                                Agregar Turno
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>