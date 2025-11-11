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

// Obtener datos del usuario
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id == 0) {
    header("Location: usuarios.php");
    exit();
}

// Verificar que no sea el usuario actual
if ($id == $_SESSION['user_id']) {
    $_SESSION['error'] = "No puedes editar tu propio usuario desde aquí. Usa la opción 'Mi Perfil' para modificar tus datos.";
    header("Location: usuarios.php");
    exit();
}

$query = "SELECT * FROM usuarios WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    $_SESSION['error'] = "Usuario no encontrado";
    header("Location: usuarios.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizeInput($_POST['nombre']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $telefono = sanitizeInput($_POST['telefono']);
    $especialidad = sanitizeInput($_POST['especialidad']);
    $rol = sanitizeInput($_POST['rol']);
    $activo = isset($_POST['activo']) ? 1 : 0;
    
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
    
    if (empty($errors)) {
        try {
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "UPDATE usuarios SET nombre = :nombre, email = :email, password = :password, 
                         telefono = :telefono, especialidad = :especialidad, rol = :rol, activo = :activo 
                         WHERE id = :id";
            } else {
                $query = "UPDATE usuarios SET nombre = :nombre, email = :email, 
                         telefono = :telefono, especialidad = :especialidad, rol = :rol, activo = :activo 
                         WHERE id = :id";
            }
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':especialidad', $especialidad);
            $stmt->bindParam(':rol', $rol);
            $stmt->bindParam(':activo', $activo, PDO::PARAM_INT);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            if (!empty($password)) {
                $stmt->bindParam(':password', $hashed_password);
            }
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Usuario actualizado exitosamente";
                header("Location: usuarios.php");
                exit();
            } else {
                $errors[] = "Error al actualizar el usuario";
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
                    <i class="fas fa-edit me-2"></i>
                    Editar Usuario
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="usuarios.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Usuarios
                    </a>
                </div>
            </div>

            <!-- Formulario -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?php echo $error; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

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
                                            <label for="password" class="form-label">Nueva Contraseña</label>
                                            <input type="password" class="form-control" id="password" name="password" 
                                                   minlength="6">
                                            <div class="form-text">Dejar en blanco para mantener la contraseña actual</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="telefono" class="form-label">Teléfono</label>
                                            <input type="text" class="form-control" id="telefono" name="telefono" 
                                                   value="<?php echo isset($_POST['telefono']) ? $_POST['telefono'] : $usuario['telefono']; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="especialidad" class="form-label">Especialidad</label>
                                            <input type="text" class="form-control" id="especialidad" name="especialidad" 
                                                   value="<?php echo isset($_POST['especialidad']) ? $_POST['especialidad'] : $usuario['especialidad']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="rol" class="form-label">Rol *</label>
                                            <select class="form-select" id="rol" name="rol" required>
                                                <option value="secretario" <?php echo ((isset($_POST['rol']) && $_POST['rol'] == 'secretario') || $usuario['rol'] == 'secretario') ? 'selected' : ''; ?>>Secretario</option>
                                                <option value="admin" <?php echo ((isset($_POST['rol']) && $_POST['rol'] == 'admin') || $usuario['rol'] == 'admin') ? 'selected' : ''; ?>>Administrador</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="activo" name="activo" 
                                               <?php echo ((isset($_POST['activo']) && $_POST['activo']) || $usuario['activo']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="activo">Usuario activo</label>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="usuarios.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Información del usuario -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Información del Usuario</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <strong>Fecha de registro:</strong><br>
                                <?php echo formatDate($usuario['fecha_creacion']); ?>
                            </div>
                            <div class="mb-3">
                                <strong>Estado actual:</strong><br>
                                <span class="badge bg-<?php echo $usuario['activo'] ? 'success' : 'danger'; ?>">
                                    <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </div>
                            <div class="mb-3">
                                <strong>Rol actual:</strong><br>
                                <span class="badge bg-<?php echo $usuario['rol'] == 'admin' ? 'danger' : 'secondary'; ?>">
                                    <?php echo ucfirst($usuario['rol']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>