<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

$errors = [];

// Obtener lista de clientes para el select
$clientesQuery = "SELECT id, nombre, dni FROM clientes ORDER BY nombre";
$clientes = $db->query($clientesQuery)->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de abogados
$abogadosQuery = "SELECT id, nombre FROM usuarios WHERE rol IN ('admin', 'abogado') AND activo = 1 ORDER BY nombre";
$abogados = $db->query($abogadosQuery)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos
    $cliente_id = sanitizeInput($_POST['cliente_id']);
    $abogado_id = !empty($_POST['abogado_id']) ? sanitizeInput($_POST['abogado_id']) : null; // Hacer opcional
    $numero_expediente = sanitizeInput($_POST['numero_expediente']);
    $caratula = sanitizeInput($_POST['caratula']);
    $tipo = sanitizeInput($_POST['tipo']);
    $juzgado = sanitizeInput($_POST['juzgado']);
    $secretaria = sanitizeInput($_POST['secretaria']);
    $descripcion = sanitizeInput($_POST['descripcion']);
    $honorarios = !empty($_POST['honorarios']) ? sanitizeInput($_POST['honorarios']) : null;
    $fecha_inicio = !empty($_POST['fecha_inicio']) ? sanitizeInput($_POST['fecha_inicio']) : null;
    $fecha_limite = !empty($_POST['fecha_limite']) ? sanitizeInput($_POST['fecha_limite']) : null; // Hacer opcional
    $aviso_limite = isset($_POST['aviso_limite']) ? 1 : 0;

    // Validaciones
    if (empty($cliente_id)) {
        $errors[] = "Debe seleccionar un cliente";
    }

    if (empty($numero_expediente)) {
        $errors[] = "El número de expediente es obligatorio";
    }

    if (empty($caratula)) {
        $errors[] = "La carátula es obligatoria";
    }

    if (empty($tipo)) {
        $errors[] = "El tipo de expediente es obligatorio";
    }

    // Verificar si el número de expediente ya existe
    $checkQuery = "SELECT id FROM expedientes WHERE numero_expediente = :numero_expediente";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':numero_expediente', $numero_expediente);
    $checkStmt->execute();
    if ($checkStmt->rowCount() > 0) {
        $errors[] = "El número de expediente ya está registrado";
    }

    if (empty($errors)) {
        try {
            $query = "INSERT INTO expedientes 
                     (cliente_id, abogado_id, numero_expediente, caratula, tipo, juzgado, secretaria, 
                      descripcion, honorarios, fecha_inicio, fecha_limite, aviso_limite) 
                     VALUES 
                     (:cliente_id, :abogado_id, :numero_expediente, :caratula, :tipo, :juzgado, :secretaria, 
                      :descripcion, :honorarios, :fecha_inicio, :fecha_limite, :aviso_limite)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':cliente_id', $cliente_id);
            $stmt->bindParam(':abogado_id', $abogado_id);
            $stmt->bindParam(':numero_expediente', $numero_expediente);
            $stmt->bindParam(':caratula', $caratula);
            $stmt->bindParam(':tipo', $tipo);
            $stmt->bindParam(':juzgado', $juzgado);
            $stmt->bindParam(':secretaria', $secretaria);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->bindParam(':honorarios', $honorarios);
            $stmt->bindParam(':fecha_inicio', $fecha_inicio);
            $stmt->bindParam(':fecha_limite', $fecha_limite);
            $stmt->bindParam(':aviso_limite', $aviso_limite);

            if ($stmt->execute()) {
                $expediente_id = $db->lastInsertId();
                
                // Crear movimiento inicial automáticamente
                $movimientoQuery = "INSERT INTO movimientos (expediente_id, tipo_movimiento, descripcion, fecha_movimiento) 
                                   VALUES (:expediente_id, 'Apertura', 'Expediente creado en el sistema', CURDATE())";
                $movimientoStmt = $db->prepare($movimientoQuery);
                $movimientoStmt->bindParam(':expediente_id', $expediente_id);
                $movimientoStmt->execute();

                $_SESSION['success'] = "Expediente creado exitosamente";
                header("Location: expediente_detalle.php?id=" . $expediente_id);
                exit();
            } else {
                $errors[] = "Error al crear el expediente";
            }
        } catch (PDOException $e) {
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
    }
}

// Si viene con cliente_id por GET (desde detalle de cliente)
$cliente_pre_seleccionado = isset($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : null;
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-folder-plus me-2"></i>
                    Nuevo Expediente
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="expedientes.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Expedientes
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
                                            <label for="cliente_id" class="form-label">Cliente *</label>
                                            <select class="form-select select2" id="cliente_id" name="cliente_id" required>
                                                <option value="">Seleccionar cliente...</option>
                                                <?php foreach ($clientes as $cliente): ?>
                                                <option value="<?php echo $cliente['id']; ?>" 
                                                    <?php echo ($cliente_pre_seleccionado == $cliente['id'] || (isset($_POST['cliente_id']) && $_POST['cliente_id'] == $cliente['id'])) ? 'selected' : ''; ?>>
                                                    <?php echo $cliente['nombre']; ?> 
                                                    <?php if (!empty($cliente['dni'])): ?>
                                                    (DNI: <?php echo $cliente['dni']; ?>)
                                                    <?php endif; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="abogado_id" class="form-label">Abogado Responsable</label>
                                            <select class="form-select" id="abogado_id" name="abogado_id">
                                                <option value="">Sin asignar</option>
                                                <?php foreach ($abogados as $abogado): ?>
                                                <option value="<?php echo $abogado['id']; ?>" 
                                                    <?php echo (isset($_POST['abogado_id']) && $_POST['abogado_id'] == $abogado['id']) ? 'selected' : ''; ?>>
                                                    <?php echo $abogado['nombre']; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="numero_expediente" class="form-label">N° de Expediente *</label>
                                            <input type="text" class="form-control" id="numero_expediente" name="numero_expediente" 
                                                   value="<?php echo isset($_POST['numero_expediente']) ? $_POST['numero_expediente'] : ''; ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="tipo" class="form-label">Tipo de Expediente *</label>
                                            <select class="form-select" id="tipo" name="tipo" required>
                                                <option value="">Seleccionar tipo...</option>
                                                <option value="civil" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'civil') ? 'selected' : ''; ?>>Civil</option>
                                                <option value="penal" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'penal') ? 'selected' : ''; ?>>Penal</option>
                                                <option value="familia" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'familia') ? 'selected' : ''; ?>>Familia</option>
                                                <option value="laboral" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'laboral') ? 'selected' : ''; ?>>Laboral</option>
                                                <option value="comercial" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'comercial') ? 'selected' : ''; ?>>Comercial</option>
                                                <option value="administrativo" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'administrativo') ? 'selected' : ''; ?>>Administrativo</option>
                                                <option value="otros" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'otros') ? 'selected' : ''; ?>>Otros</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="caratula" class="form-label">Carátula *</label>
                                    <textarea class="form-control" id="caratula" name="caratula" rows="3" required><?php echo isset($_POST['caratula']) ? $_POST['caratula'] : ''; ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="juzgado" class="form-label">Juzgado</label>
                                            <input type="text" class="form-control" id="juzgado" name="juzgado" 
                                                   value="<?php echo isset($_POST['juzgado']) ? $_POST['juzgado'] : ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="secretaria" class="form-label">Secretaría</label>
                                            <input type="text" class="form-control" id="secretaria" name="secretaria" 
                                                   value="<?php echo isset($_POST['secretaria']) ? $_POST['secretaria'] : ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="descripcion" class="form-label">Descripción del Caso</label>
                                    <textarea class="form-control" id="descripcion" name="descripcion" rows="4"><?php echo isset($_POST['descripcion']) ? $_POST['descripcion'] : ''; ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="honorarios" class="form-label">Honorarios ($)</label>
                                            <input type="number" class="form-control" id="honorarios" name="honorarios" 
                                                   value="<?php echo isset($_POST['honorarios']) ? $_POST['honorarios'] : ''; ?>" 
                                                   step="0.01" min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="fecha_inicio" class="form-label">Fecha de Inicio</label>
                                            <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" 
                                                   value="<?php echo isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : date('Y-m-d'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="fecha_limite" class="form-label">Fecha Límite</label>
                                            <input type="date" class="form-control" id="fecha_limite" name="fecha_limite" 
                                                   value="<?php echo isset($_POST['fecha_limite']) ? $_POST['fecha_limite'] : ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="aviso_limite" name="aviso_limite" 
                                           <?php echo (isset($_POST['aviso_limite']) && $_POST['aviso_limite']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="aviso_limite">
                                        Activar aviso para fecha límite
                                    </label>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="expedientes.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Crear Expediente</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Panel de ayuda -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Información</h6>
                        </div>
                        <div class="card-body">
                            <small class="text-muted">
                                <p><strong>Campos obligatorios:</strong></p>
                                <ul class="ps-3">
                                    <li>Cliente</li>
                                    <li>Número de expediente</li>
                                    <li>Carátula</li>
                                    <li>Tipo de expediente</li>
                                </ul>
                                <p><strong>Campos opcionales:</strong></p>
                                <ul class="ps-3">
                                    <li>Abogado responsable</li>
                                    <li>Fecha límite</li>
                                    <li>Honorarios</li>
                                    <li>Juzgado y secretaría</li>
                                </ul>
                                <p><strong>Recomendaciones:</strong></p>
                                <ul class="ps-3">
                                    <li>El número de expediente debe ser único</li>
                                    <li>Complete la carátula de forma clara y completa</li>
                                    <li>Puede asignar un abogado más tarde si es necesario</li>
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