<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

$errors = [];
$success = false;

// Obtener datos del usuario actual
$id = $_SESSION['user_id'];
$query = "SELECT * FROM usuarios WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    $_SESSION['error'] = "Usuario no encontrado";
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizeInput($_POST['nombre']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $telefono = sanitizeInput($_POST['telefono']);
    $especialidad = sanitizeInput($_POST['especialidad']);
    
    // Validaciones
    if (empty($nombre)) {
        $errors[] = "El nombre es obligatorio";
    }
    
    if (empty($email)) {
        $errors[] = "El email es obligatorio";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "El email no es válido";
    }
    
    // Verificar si el email ya existe (excluyendo el usuario actual)
    $checkEmailQuery = "SELECT id FROM usuarios WHERE email = :email AND id != :id";
    $checkStmt = $db->prepare($checkEmailQuery);
    $checkStmt->bindParam(':email', $email);
    $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $checkStmt->execute();
    if ($checkStmt->rowCount() > 0) {
        $errors[] = "El email ya está registrado por otro usuario";
    }
    
    if (!empty($password) && strlen($password) < 6) {
        $errors[] = "La contraseña debe tener al menos 6 caracteres";
    }
    
    if (!empty($password) && $password !== $password_confirm) {
        $errors[] = "Las contraseñas no coinciden";
    }
    
    if (empty($errors)) {
        try {
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "UPDATE usuarios SET nombre = :nombre, email = :email, password = :password, 
                         telefono = :telefono, especialidad = :especialidad 
                         WHERE id = :id";
            } else {
                $query = "UPDATE usuarios SET nombre = :nombre, email = :email, 
                         telefono = :telefono, especialidad = :especialidad 
                         WHERE id = :id";
            }
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':especialidad', $especialidad);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            if (!empty($password)) {
                $stmt->bindParam(':password', $hashed_password);
            }
            
            if ($stmt->execute()) {
                // Actualizar datos en la sesión
                $_SESSION['user_name'] = $nombre;
                $_SESSION['user_email'] = $email;
                
                $_SESSION['success'] = "Perfil actualizado exitosamente";
                header("Location: mi_perfil.php");
                exit();
            } else {
                $errors[] = "Error al actualizar el perfil";
            }
        } catch (PDOException $e) {
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-user-edit me-2"></i>
                    Mi Perfil
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver al Dashboard
                    </a>
                </div>
            </div>

            <!-- Alertas -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Error:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Formulario -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="nombre" class="form-label">Nombre Completo *</label>
                                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                                   value="<?php echo isset($_POST['nombre']) ? $_POST['nombre'] : $usuario['nombre']; ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email *</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo isset($_POST['email']) ? $_POST['email'] : $usuario['email']; ?>" 
                                                   required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="telefono" class="form-label">Teléfono</label>
                                            <input type="text" class="form-control" id="telefono" name="telefono" 
                                                   value="<?php echo isset($_POST['telefono']) ? $_POST['telefono'] : $usuario['telefono']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="especialidad" class="form-label">Especialidad</label>
                                            <input type="text" class="form-control" id="especialidad" name="especialidad" 
                                                   value="<?php echo isset($_POST['especialidad']) ? $_POST['especialidad'] : $usuario['especialidad']; ?>">
                                        </div>
                                    </div>
                                </div>

                                <!-- Campo de Rol (solo lectura) -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Rol en el Sistema</label>
                                            <div class="form-control bg-light">
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-<?php echo $usuario['rol'] == 'admin' ? 'danger' : 'info'; ?> me-2">
                                                        <?php echo ucfirst($usuario['rol']); ?>
                                                    </span>
                                                    <span class="text-muted">
                                                        <?php echo $usuario['rol'] == 'admin' ? 'Acceso completo al sistema' : 'Acceso limitado a funciones básicas'; ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="form-text">
                                                <i class="fas fa-info-circle me-1"></i>
                                                El rol solo puede ser modificado por un administrador
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="password" class="form-label">Nueva Contraseña</label>
                                            <input type="password" class="form-control" id="password" name="password" 
                                                   minlength="6">
                                            <div class="form-text">Dejar en blanco para mantener la contraseña actual</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="password_confirm" class="form-label">Confirmar Nueva Contraseña</label>
                                            <input type="password" class="form-control" id="password_confirm" name="password_confirm" 
                                                   minlength="6">
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="dashboard.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Actualizar Perfil</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Información del usuario -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Información de la Cuenta</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <strong>Rol:</strong><br>
                                <span class="badge bg-<?php echo $usuario['rol'] == 'admin' ? 'danger' : 'info'; ?>">
                                    <i class="fas fa-<?php echo $usuario['rol'] == 'admin' ? 'user-shield' : 'user-tie'; ?> me-1"></i>
                                    <?php echo ucfirst($usuario['rol']); ?>
                                </span>
                                <small class="d-block text-muted mt-1">
                                    <?php if ($usuario['rol'] == 'admin'): ?>
                                        <i class="fas fa-star me-1"></i>Acceso completo al sistema
                                    <?php else: ?>
                                        <i class="fas fa-user me-1"></i>Acceso limitado
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div class="mb-3">
                                <strong>Estado:</strong><br>
                                <span class="badge bg-<?php echo $usuario['activo'] ? 'success' : 'danger'; ?>">
                                    <i class="fas fa-<?php echo $usuario['activo'] ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                    <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </div>
                            <div class="mb-3">
                                <strong>Fecha de registro:</strong><br>
                                <i class="fas fa-calendar-plus me-1 text-muted"></i>
                                <?php echo formatDate($usuario['fecha_creacion']); ?>
                            </div>
                            <div class="mb-3">
                                <strong>ID de usuario:</strong><br>
                                <code class="text-muted">#<?php echo $usuario['id']; ?></code>
                            </div>
                        </div>
                    </div>

                    <!-- Permisos según el rol -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-key me-2"></i>Mis Permisos</h6>
                        </div>
                        <div class="card-body">
                            <?php if ($usuario['rol'] == 'admin'): ?>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <small>Gestión completa de usuarios</small>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <small>Acceso a finanzas y pagos</small>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <small>Configuración del sistema</small>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <small>Reportes completos</small>
                                </div>
                            <?php else: ?>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <small>Gestión de expedientes</small>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <small>Gestión de clientes</small>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <small>Gestión de turnos</small>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-times text-muted me-2"></i>
                                    <small class="text-muted">Acceso a finanzas</small>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-times text-muted me-2"></i>
                                    <small class="text-muted">Gestión de usuarios</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Estadísticas personales -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i>Mis Estadísticas</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            // Expedientes asignados
                            $expedientesQuery = "SELECT COUNT(*) as total FROM expedientes WHERE abogado_id = :id AND estado = 'activo'";
                            $expStmt = $db->prepare($expedientesQuery);
                            $expStmt->bindParam(':id', $id, PDO::PARAM_INT);
                            $expStmt->execute();
                            $expedientes = $expStmt->fetch(PDO::FETCH_ASSOC);
                            
                            // Turnos asignados para hoy
                            $turnosQuery = "SELECT COUNT(*) as total FROM turnos WHERE abogado_id = :id AND DATE(fecha_turno) = CURDATE() AND estado IN ('pendiente', 'confirmado')";
                            $turnStmt = $db->prepare($turnosQuery);
                            $turnStmt->bindParam(':id', $id, PDO::PARAM_INT);
                            $turnStmt->execute();
                            $turnos = $turnStmt->fetch(PDO::FETCH_ASSOC);

                            // Audiencias de la semana
                            $audienciasQuery = "SELECT COUNT(*) as total FROM audiencias WHERE abogado_id = :id AND fecha_audiencia BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
                            $audStmt = $db->prepare($audienciasQuery);
                            $audStmt->bindParam(':id', $id, PDO::PARAM_INT);
                            $audStmt->execute();
                            $audiencias = $audStmt->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <div class="text-center">
                                <div class="row">
                                    <div class="col-4">
                                        <h5 class="text-primary mb-1"><?php echo $expedientes['total']; ?></h5>
                                        <small class="text-muted">Expedientes</small>
                                    </div>
                                    <div class="col-4">
                                        <h5 class="text-warning mb-1"><?php echo $turnos['total']; ?></h5>
                                        <small class="text-muted">Turnos Hoy</small>
                                    </div>
                                    <div class="col-4">
                                        <h5 class="text-info mb-1"><?php echo $audiencias['total']; ?></h5>
                                        <small class="text-muted">Aud. Semana</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>