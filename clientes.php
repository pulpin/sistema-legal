<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php'); // AÑADIR ESTA LÍNEA
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

// Búsqueda y filtros
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construir consulta con filtros
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(c.nombre LIKE :search OR c.email LIKE :search OR c.dni LIKE :search OR c.telefono LIKE :search)";
    $params[':search'] = "%$search%";
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Obtener total de clientes para paginación
$countQuery = "SELECT COUNT(*) as total FROM clientes c $whereClause";
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalClientes = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalClientes / $limit);

// Obtener clientes
$query = "SELECT c.*, 
          (SELECT COUNT(*) FROM expedientes e WHERE e.cliente_id = c.id AND e.estado = 'activo') as expedientes_activos,
          (SELECT COUNT(*) FROM expedientes e WHERE e.cliente_id = c.id) as total_expedientes
          FROM clientes c 
          $whereClause 
          ORDER BY c.nombre 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-users me-2"></i>
                    Gestión de Clientes
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="nuevo_cliente.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-1"></i>
                        Nuevo Cliente
                    </a>
                </div>
            </div>

            <!-- Filtros y Búsqueda -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-8">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Buscar por nombre, email, DNI o teléfono..." value="<?php echo $search; ?>">
                                <button class="btn btn-outline-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if (!empty($search)): ?>
                                <a href="clientes.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <span class="text-muted">
                                <?php echo $totalClientes; ?> cliente(s) encontrado(s)
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Lista de Clientes -->
            <div class="card">
                <div class="card-body">
                    <?php if (count($clientes) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nombre</th>
                                        <th>Contacto</th>
                                        <th>DNI</th>
                                        <th>Expedientes</th>
                                        <th>Fecha Registro</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($clientes as $cliente): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo $cliente['nombre']; ?></div>
                                            <?php if (!empty($cliente['observaciones'])): ?>
                                            <small class="text-muted"><?php echo substr($cliente['observaciones'], 0, 50); ?>...</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($cliente['email'])): ?>
                                            <div><i class="fas fa-envelope me-1 text-muted"></i> <?php echo $cliente['email']; ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($cliente['telefono'])): ?>
                                            <div><i class="fas fa-phone me-1 text-muted"></i> <?php echo $cliente['telefono']; ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $cliente['dni'] ?: '-'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $cliente['expedientes_activos'] > 0 ? 'success' : 'secondary'; ?>">
                                                <?php echo $cliente['expedientes_activos']; ?> activo(s)
                                            </span>
                                            <small class="text-muted d-block">Total: <?php echo $cliente['total_expedientes']; ?></small>
                                        </td>
                                        <td><?php echo formatDate($cliente['fecha_creacion']); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="cliente_detalle.php?id=<?php echo $cliente['id']; ?>" 
                                                   class="btn btn-outline-primary" 
                                                   title="Ver detalle">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="editar_cliente.php?id=<?php echo $cliente['id']; ?>" 
                                                   class="btn btn-outline-secondary" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="eliminar_cliente.php?id=<?php echo $cliente['id']; ?>" 
                                                   class="btn btn-outline-danger btn-delete" 
                                                   title="Eliminar"
                                                   onclick="return confirm('¿Está seguro de eliminar este cliente?')">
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Anterior</a>
                                </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Siguiente</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No se encontraron clientes</h4>
                            <p class="text-muted">
                                <?php if (!empty($search)): ?>
                                Intenta con otros términos de búsqueda
                                <?php else: ?>
                                Comienza agregando tu primer cliente
                                <?php endif; ?>
                            </p>
                            <a href="nuevo_cliente.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-1"></i>
                                Agregar Cliente
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>