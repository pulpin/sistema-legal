<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php'); // AÑADIR ESTA LÍNEA
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos
    $nombre = sanitizeInput($_POST['nombre']);
    $email = sanitizeInput($_POST['email']);
    $telefono = sanitizeInput($_POST['telefono']);
    $dni = sanitizeInput($_POST['dni']);
    $direccion = sanitizeInput($_POST['direccion']);
    $fecha_nacimiento = sanitizeInput($_POST['fecha_nacimiento']);
    $observaciones = sanitizeInput($_POST['observaciones']);

    // Validaciones
    if (empty($nombre)) {
        $errors[] = "El nombre es obligatorio";
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "El email no es válido";
    }

    // Verificar si el DNI ya existe
    if (!empty($dni)) {
        $checkDniQuery = "SELECT id FROM clientes WHERE dni = :dni";
        $checkStmt = $db->prepare($checkDniQuery);
        $checkStmt->bindParam(':dni', $dni);
        $checkStmt->execute();
        if ($checkStmt->rowCount() > 0) {
            $errors[] = "El DNI ya está registrado";
        }
    }

    // Verificar si el email ya existe
    if (!empty($email)) {
        $checkEmailQuery = "SELECT id FROM clientes WHERE email = :email";
        $checkStmt = $db->prepare($checkEmailQuery);
        $checkStmt->bindParam(':email', $email);
        $checkStmt->execute();
        if ($checkStmt->rowCount() > 0) {
            $errors[] = "El email ya está registrado";
        }
    }

    if (empty($errors)) {
        try {
            $query = "INSERT INTO clientes (nombre, email, telefono, dni, direccion, fecha_nacimiento, observaciones) 
                     VALUES (:nombre, :email, :telefono, :dni, :direccion, :fecha_nacimiento, :observaciones)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':dni', $dni);
            $stmt->bindParam(':direccion', $direccion);
            $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
            $stmt->bindParam(':observaciones', $observaciones);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Cliente creado exitosamente";
                header("Location: clientes.php");
                exit();
            } else {
                $errors[] = "Error al crear el cliente";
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
                    <i class="fas fa-user-plus me-2"></i>
                    Nuevo Cliente
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="clientes.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Clientes
                    </a>
                </div>
            </div>

            <!-- Formulario -->
            <div class="row">
                <div class="col-md-8">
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
                                                   value="<?php echo isset($_POST['nombre']) ? $_POST['nombre'] : ''; ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="dni" class="form-label">DNI</label>
                                            <input type="text" class="form-control" id="dni" name="dni" 
                                                   value="<?php echo isset($_POST['dni']) ? $_POST['dni'] : ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="telefono" class="form-label">Teléfono</label>
                                            <input type="text" class="form-control" id="telefono" name="telefono" 
                                                   value="<?php echo isset($_POST['telefono']) ? $_POST['telefono'] : ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="direccion" class="form-label">Dirección</label>
                                    <textarea class="form-control" id="direccion" name="direccion" rows="3"><?php echo isset($_POST['direccion']) ? $_POST['direccion'] : ''; ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento</label>
                                            <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" 
                                                   value="<?php echo isset($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="observaciones" class="form-label">Observaciones</label>
                                    <textarea class="form-control" id="observaciones" name="observaciones" rows="4"><?php echo isset($_POST['observaciones']) ? $_POST['observaciones'] : ''; ?></textarea>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="clientes.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Guardar Cliente</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Panel de ayuda -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Información</h6>
                        </div>
                        <div class="card-body">
                            <small class="text-muted">
                                <p><strong>Campos obligatorios:</strong></p>
                                <ul class="ps-3">
                                    <li>Nombre completo</li>
                                </ul>
                                <p><strong>Recomendaciones:</strong></p>
                                <ul class="ps-3">
                                    <li>Complete el DNI para evitar duplicados</li>
                                    <li>Ingrese un email válido para notificaciones</li>
                                    <li>Agregue observaciones relevantes del cliente</li>
                                </ul>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>