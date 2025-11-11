<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();
checkAdminAccess(); // Solo administradores

$database = new Database();
$db = $database->getConnection();

// Búsqueda y filtros
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$rol = isset($_GET['rol']) ? sanitizeInput($_GET['rol']) : '';
$estado = isset($_GET['estado']) ? sanitizeInput($_GET['estado']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construir consulta con filtros
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(u.nombre LIKE :search OR u.email LIKE :search OR u.especialidad LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($rol)) {
    $whereConditions[] = "u.rol = :rol";
    $params[':rol'] = $rol;
}

if (!empty($estado)) {
    if ($estado == 'activo') {
        $whereConditions[] = "u.activo = 1";
    } elseif ($estado == 'inactivo') {
        $whereConditions[] = "u.activo = 0";
    }
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Obtener total de usuarios para paginación
$countQuery = "SELECT COUNT(*) as total FROM usuarios u $whereClause";
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalUsuarios = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalUsuarios / $limit);

// Obtener usuarios
$query = "SELECT u.*, 
          (SELECT COUNT(*) FROM expedientes e WHERE e.abogado_id = u.id AND e.estado = 'activo') as expedientes_activos
          FROM usuarios u 
          $whereClause 
          ORDER BY u.nombre 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$statsQuery = "SELECT 
               COUNT(*) as total_usuarios,
               COUNT(CASE WHEN rol = 'admin' THEN 1 END) as total_admins,
               COUNT(CASE WHEN rol = 'secretario' THEN 1 END) as total_secretarios,
               COUNT(CASE WHEN activo = 1 THEN 1 END) as total_activos
               FROM usuarios";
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
                    <i class="fas fa-user-cog me-2"></i>
                    Administración de Usuarios
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="nuevo_usuario.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-1"></i>
                        Nuevo Usuario
                    </a>
                </div>
            </div>

            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Usuarios</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_usuarios']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-users fa-2x text-gray-300"></i>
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
                                        Administradores</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_admins']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-user-shield fa-2x text-gray-300"></i>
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
                                        Secretarios</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_secretarios']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-user-tie fa-2x text-gray-300"></i>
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
                                        Activos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_activos']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-user-check fa-2x text-gray-300"></i>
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
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Buscar por nombre, email o especialidad..." 
                                   value="<?php echo $search; ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="rol">
                                <option value="">Todos los roles</option>
                                <option value="admin" <?php echo $rol == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                <option value="secretario" <?php echo $rol == 'secretario' ? 'selected' : ''; ?>>Secretario</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="activo" <?php echo $estado == 'activo' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactivo" <?php echo $estado == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-primary w-100" type="submit">
                                <i class="fas fa-search"></i> Buscar
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="usuarios.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">
                                <?php echo $totalUsuarios; ?> usuario(s) encontrado(s)
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Lista de Usuarios -->
            <div class="card">
                <div class="card-body">
                    <?php if (count($usuarios) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Contacto</th>
                                        <th>Especialidad</th>
                                        <th>Rol</th>
                                        <th>Estado</th>
                                        <th>Expedientes</th>
                                        <th>Fecha Registro</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($usuarios as $usuario): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo $usuario['nombre']; ?></div>
                                            <small class="text-muted"><?php echo $usuario['email']; ?></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($usuario['telefono'])): ?>
                                            <div><i class="fas fa-phone me-1 text-muted"></i> <?php echo $usuario['telefono']; ?></div>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($usuario['especialidad'])): ?>
                                            <span class="badge bg-info"><?php echo $usuario['especialidad']; ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $usuario['rol'] == 'admin' ? 'danger' : 'secondary'; ?>">
                                                <?php echo ucfirst($usuario['rol']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $usuario['activo'] ? 'success' : 'danger'; ?>">
                                                <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo $usuario['expedientes_activos']; ?> activo(s)
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($usuario['fecha_creacion']); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="editar_usuario.php?id=<?php echo $usuario['id']; ?>" 
                                                   class="btn btn-outline-secondary" 
                                                   title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                                <a href="cambiar_estado_usuario.php?id=<?php echo $usuario['id']; ?>&accion=<?php echo $usuario['activo'] ? 'desactivar' : 'activar'; ?>" 
                                                   class="btn btn-outline-<?php echo $usuario['activo'] ? 'warning' : 'success'; ?>" 
                                                   title="<?php echo $usuario['activo'] ? 'Desactivar' : 'Activar'; ?>"
                                                   onclick="return confirm('¿Está seguro de <?php echo $usuario['activo'] ? 'desactivar' : 'activar'; ?> este usuario?')">
                                                    <i class="fas fa-<?php echo $usuario['activo'] ? 'ban' : 'check'; ?>"></i>
                                                </a>
                                                <a href="eliminar_usuario.php?id=<?php echo $usuario['id']; ?>" 
                                                   class="btn btn-outline-danger btn-delete" 
                                                   title="Eliminar"
                                                   onclick="return confirm('¿Está seguro de eliminar este usuario? Esta acción no se puede deshacer.')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php else: ?>
                                                <span class="btn btn-outline-secondary disabled" title="No puedes modificar tu propio usuario">
                                                    <i class="fas fa-user"></i>
                                                </span>
                                                <?php endif; ?>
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&rol=<?php echo $rol; ?>&estado=<?php echo $estado; ?>">Anterior</a>
                                </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&rol=<?php echo $rol; ?>&estado=<?php echo $estado; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&rol=<?php echo $rol; ?>&estado=<?php echo $estado; ?>">Siguiente</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No se encontraron usuarios</h4>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($rol) || !empty($estado)): ?>
                                Intenta con otros términos de búsqueda
                                <?php else: ?>
                                Comienza agregando el primer usuario
                                <?php endif; ?>
                            </p>
                            <a href="nuevo_usuario.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-1"></i>
                                Agregar Usuario
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>