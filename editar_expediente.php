<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: expedientes.php");
    exit();
}

$expediente_id = (int)$_GET['id'];
$database = new Database();
$db = $database->getConnection();

// Obtener información del expediente
$query = "SELECT * FROM expedientes WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $expediente_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Expediente no encontrado";
    header("Location: expedientes.php");
    exit();
}

$expediente = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener lista de clientes para el select
$clientesQuery = "SELECT id, nombre, dni FROM clientes ORDER BY nombre";
$clientes = $db->query($clientesQuery)->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de abogados
$abogadosQuery = "SELECT id, nombre FROM usuarios WHERE rol IN ('admin', 'abogado') AND activo = 1 ORDER BY nombre";
$abogados = $db->query($abogadosQuery)->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos
    $cliente_id = sanitizeInput($_POST['cliente_id']);
    $abogado_id = !empty($_POST['abogado_id']) ? sanitizeInput($_POST['abogado_id']) : null;
    $numero_expediente = sanitizeInput($_POST['numero_expediente']);
    $caratula = sanitizeInput($_POST['caratula']);
    $tipo = sanitizeInput($_POST['tipo']);
    $juzgado = sanitizeInput($_POST['juzgado']);
    $secretaria = sanitizeInput($_POST['secretaria']);
    $descripcion = sanitizeInput($_POST['descripcion']);
    $honorarios = !empty($_POST['honorarios']) ? sanitizeInput($_POST['honorarios']) : null;
    $fecha_inicio = !empty($_POST['fecha_inicio']) ? sanitizeInput($_POST['fecha_inicio']) : null;
    $fecha_limite = !empty($_POST['fecha_limite']) ? sanitizeInput($_POST['fecha_limite']) : null;
    $aviso_limite = isset($_POST['aviso_limite']) ? 1 : 0;
    $estado = sanitizeInput($_POST['estado']);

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

    // Verificar si el número de expediente ya existe (excluyendo el actual)
    $checkQuery = "SELECT id FROM expedientes WHERE numero_expediente = :numero_expediente AND id != :id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':numero_expediente', $numero_expediente);
    $checkStmt->bindParam(':id', $expediente_id);
    $checkStmt->execute();
    if ($checkStmt->rowCount() > 0) {
        $errors[] = "El número de expediente ya está registrado en otro expediente";
    }

    if (empty($errors)) {
        try {
            $query = "UPDATE expedientes SET 
                     cliente_id = :cliente_id,
                     abogado_id = :abogado_id,
                     numero_expediente = :numero_expediente,
                     caratula = :caratula,
                     tipo = :tipo,
                     juzgado = :juzgado,
                     secretaria = :secretaria,
                     descripcion = :descripcion,
                     honorarios = :honorarios,
                     fecha_inicio = :fecha_inicio,
                     fecha_limite = :fecha_limite,
                     aviso_limite = :aviso_limite,
                     estado = :estado
                     WHERE id = :id";
            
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
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':id', $expediente_id);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Expediente actualizado exitosamente";
                header("Location: expediente_detalle.php?id=" . $expediente_id);
                exit();
            } else {
                $errors[] = "Error al actualizar el expediente";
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
                    Editar Expediente
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="expediente_detalle.php?id=<?php echo $expediente['id']; ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver al Detalle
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
                                                    <?php echo (isset($_POST['cliente_id']) ? ($_POST['cliente_id'] == $cliente['id'] ? 'selected' : '') : ($expediente['cliente_id'] == $cliente['id'] ? 'selected' : '')); ?>>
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
                                                    <?php echo (isset($_POST['abogado_id']) ? ($_POST['abogado_id'] == $abogado['id'] ? 'selected' : '') : ($expediente['abogado_id'] == $abogado['id'] ? 'selected' : '')); ?>>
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
                                                   value="<?php echo isset($_POST['numero_expediente']) ? $_POST['numero_expediente'] : $expediente['numero_expediente']; ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="tipo" class="form-label">Tipo de Expediente *</label>
                                            <select class="form-select" id="tipo" name="tipo" required>
                                                <option value="">Seleccionar tipo...</option>
                                                <option value="civil" <?php echo (isset($_POST['tipo']) ? ($_POST['tipo'] == 'civil' ? 'selected' : '') : ($expediente['tipo'] == 'civil' ? 'selected' : '')); ?>>Civil</option>
                                                <option value="penal" <?php echo (isset($_POST['tipo']) ? ($_POST['tipo'] == 'penal' ? 'selected' : '') : ($expediente['tipo'] == 'penal' ? 'selected' : '')); ?>>Penal</option>
                                                <option value="familia" <?php echo (isset($_POST['tipo']) ? ($_POST['tipo'] == 'familia' ? 'selected' : '') : ($expediente['tipo'] == 'familia' ? 'selected' : '')); ?>>Familia</option>
                                                <option value="laboral" <?php echo (isset($_POST['tipo']) ? ($_POST['tipo'] == 'laboral' ? 'selected' : '') : ($expediente['tipo'] == 'laboral' ? 'selected' : '')); ?>>Laboral</option>
                                                <option value="comercial" <?php echo (isset($_POST['tipo']) ? ($_POST['tipo'] == 'comercial' ? 'selected' : '') : ($expediente['tipo'] == 'comercial' ? 'selected' : '')); ?>>Comercial</option>
                                                <option value="administrativo" <?php echo (isset($_POST['tipo']) ? ($_POST['tipo'] == 'administrativo' ? 'selected' : '') : ($expediente['tipo'] == 'administrativo' ? 'selected' : '')); ?>>Administrativo</option>
                                                <option value="otros" <?php echo (isset($_POST['tipo']) ? ($_POST['tipo'] == 'otros' ? 'selected' : '') : ($expediente['tipo'] == 'otros' ? 'selected' : '')); ?>>Otros</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="caratula" class="form-label">Carátula *</label>
                                    <textarea class="form-control" id="caratula" name="caratula" rows="3" required><?php echo isset($_POST['caratula']) ? $_POST['caratula'] : $expediente['caratula']; ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="juzgado" class="form-label">Juzgado</label>
                                            <input type="text" class="form-control" id="juzgado" name="juzgado" 
                                                   value="<?php echo isset($_POST['juzgado']) ? $_POST['juzgado'] : $expediente['juzgado']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="secretaria" class="form-label">Secretaría</label>
                                            <input type="text" class="form-control" id="secretaria" name="secretaria" 
                                                   value="<?php echo isset($_POST['secretaria']) ? $_POST['secretaria'] : $expediente['secretaria']; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="descripcion" class="form-label">Descripción del Caso</label>
                                    <textarea class="form-control" id="descripcion" name="descripcion" rows="4"><?php echo isset($_POST['descripcion']) ? $_POST['descripcion'] : $expediente['descripcion']; ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="honorarios" class="form-label">Honorarios ($)</label>
                                            <input type="number" class="form-control" id="honorarios" name="honorarios" 
                                                   value="<?php echo isset($_POST['honorarios']) ? $_POST['honorarios'] : $expediente['honorarios']; ?>" 
                                                   step="0.01" min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="fecha_inicio" class="form-label">Fecha de Inicio</label>
                                            <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" 
                                                   value="<?php echo isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : $expediente['fecha_inicio']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="fecha_limite" class="form-label">Fecha Límite</label>
                                            <input type="date" class="form-control" id="fecha_limite" name="fecha_limite" 
                                                   value="<?php echo isset($_POST['fecha_limite']) ? $_POST['fecha_limite'] : $expediente['fecha_limite']; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="estado" class="form-label">Estado</label>
                                            <select class="form-select" id="estado" name="estado">
                                                <option value="activo" <?php echo (isset($_POST['estado']) ? ($_POST['estado'] == 'activo' ? 'selected' : '') : ($expediente['estado'] == 'activo' ? 'selected' : '')); ?>>Activo</option>
                                                <option value="archivado" <?php echo (isset($_POST['estado']) ? ($_POST['estado'] == 'archivado' ? 'selected' : '') : ($expediente['estado'] == 'archivado' ? 'selected' : '')); ?>>Archivado</option>
                                                <option value="finalizado" <?php echo (isset($_POST['estado']) ? ($_POST['estado'] == 'finalizado' ? 'selected' : '') : ($expediente['estado'] == 'finalizado' ? 'selected' : '')); ?>>Finalizado</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3 form-check pt-4">
                                            <input type="checkbox" class="form-check-input" id="aviso_limite" name="aviso_limite" 
                                                   <?php echo (isset($_POST['aviso_limite']) ? ($_POST['aviso_limite'] ? 'checked' : '') : ($expediente['aviso_limite'] ? 'checked' : '')); ?>>
                                            <label class="form-check-label" for="aviso_limite">
                                                Activar aviso para fecha límite
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="expediente_detalle.php?id=<?php echo $expediente['id']; ?>" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Actualizar Expediente</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Información del expediente -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Información del Expediente</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <small class="text-muted">Fecha de creación:</small>
                                <div><?php echo formatDate($expediente['fecha_creacion']); ?></div>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted">Última modificación:</small>
                                <div><?php echo date('d/m/Y H:i', strtotime($expediente['fecha_creacion'])); ?></div>
                            </div>
                            <hr>
                            <small class="text-muted">
                                <p><strong>Nota:</strong> Los campos marcados con * son obligatorios.</p>
                                <p>Puede cambiar el estado del expediente según su situación actual.</p>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>