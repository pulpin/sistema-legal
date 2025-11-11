<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['expediente_id']) || empty($_GET['expediente_id'])) {
    header("Location: expedientes.php");
    exit();
}

$expediente_id = (int)$_GET['expediente_id'];
$database = new Database();
$db = $database->getConnection();

// Verificar que el expediente existe
$expedienteQuery = "SELECT e.*, c.nombre as cliente_nombre 
                    FROM expedientes e 
                    LEFT JOIN clientes c ON e.cliente_id = c.id 
                    WHERE e.id = :id";
$expedienteStmt = $db->prepare($expedienteQuery);
$expedienteStmt->bindParam(':id', $expediente_id);
$expedienteStmt->execute();

if ($expedienteStmt->rowCount() == 0) {
    $_SESSION['error'] = "Expediente no encontrado";
    header("Location: expedientes.php");
    exit();
}

$expediente = $expedienteStmt->fetch(PDO::FETCH_ASSOC);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos
    $tipo_movimiento = sanitizeInput($_POST['tipo_movimiento']);
    $descripcion = sanitizeInput($_POST['descripcion']);
    $fecha_movimiento = sanitizeInput($_POST['fecha_movimiento']);
    $registrar_en_calendario = isset($_POST['registrar_en_calendario']) ? 1 : 0;
    $fecha_recordatorio = $registrar_en_calendario && !empty($_POST['fecha_recordatorio']) ? $_POST['fecha_recordatorio'] : null;

    // Validaciones
    if (empty($tipo_movimiento)) {
        $errors[] = "El tipo de movimiento es obligatorio";
    }

    if (empty($descripcion)) {
        $errors[] = "La descripción es obligatoria";
    }

    if (empty($fecha_movimiento)) {
        $errors[] = "La fecha del movimiento es obligatoria";
    }

    if ($registrar_en_calendario && empty($fecha_recordatorio)) {
        $errors[] = "Si marca registrar en calendario, debe seleccionar una fecha de recordatorio";
    }

    if (empty($errors)) {
        try {
            $query = "INSERT INTO movimientos (expediente_id, tipo_movimiento, descripcion, fecha_movimiento, registrar_en_calendario, fecha_recordatorio) 
                     VALUES (:expediente_id, :tipo_movimiento, :descripcion, :fecha_movimiento, :registrar_en_calendario, :fecha_recordatorio)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':expediente_id', $expediente_id);
            $stmt->bindParam(':tipo_movimiento', $tipo_movimiento);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->bindParam(':fecha_movimiento', $fecha_movimiento);
            $stmt->bindParam(':registrar_en_calendario', $registrar_en_calendario, PDO::PARAM_BOOL);
            $stmt->bindParam(':fecha_recordatorio', $fecha_recordatorio);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Movimiento agregado exitosamente";
                header("Location: expediente_detalle.php?id=" . $expediente_id);
                exit();
            } else {
                $errors[] = "Error al agregar el movimiento";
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
                    <i class="fas fa-plus me-2"></i>
                    Nuevo Movimiento
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="expediente_detalle.php?id=<?php echo $expediente_id; ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver al Expediente
                    </a>
                </div>
            </div>

            <!-- Información del Expediente -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Expediente:</strong> <?php echo $expediente['numero_expediente']; ?><br>
                            <strong>Cliente:</strong> <?php echo $expediente['cliente_nombre']; ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Carátula:</strong><br>
                            <small><?php echo $expediente['caratula']; ?></small>
                        </div>
                    </div>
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
                                            <label for="tipo_movimiento" class="form-label">Tipo de Movimiento *</label>
                                            <select class="form-select" id="tipo_movimiento" name="tipo_movimiento" required>
                                                <option value="">Seleccionar tipo...</option>
                                                <option value="Presentación">Presentación</option>
                                                <option value="Notificación">Notificación</option>
                                                <option value="Audiencia">Audiencia</option>
                                                <option value="Resolución">Resolución</option>
                                                <option value="Apelación">Apelación</option>
                                                <option value="Mediación">Mediación</option>
                                                <option value="Prueba">Prueba</option>
                                                <option value="Citación">Citación</option>
                                                <option value="Embargo">Embargo</option>
                                                <option value="Sentencia">Sentencia</option>
                                                <option value="Recurso">Recurso</option>
                                                <option value="Otro">Otro</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="fecha_movimiento" class="form-label">Fecha del Movimiento *</label>
                                            <input type="date" class="form-control" id="fecha_movimiento" name="fecha_movimiento" 
                                                   value="<?php echo isset($_POST['fecha_movimiento']) ? $_POST['fecha_movimiento'] : date('Y-m-d'); ?>" 
                                                   required>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="descripcion" class="form-label">Descripción *</label>
                                    <textarea class="form-control" id="descripcion" name="descripcion" rows="6" 
                                              placeholder="Describa detalladamente el movimiento, actuación o evento..." required><?php echo isset($_POST['descripcion']) ? $_POST['descripcion'] : ''; ?></textarea>
                                </div>

                                <!-- Nuevo campo para registro en calendario -->
                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-calendar-alt me-2"></i>
                                            Configuración de Recordatorio
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="registrar_en_calendario" name="registrar_en_calendario" 
                                                       value="1" <?php echo isset($_POST['registrar_en_calendario']) ? 'checked' : ''; ?> onchange="toggleFechaRecordatorio()">
                                                <label class="form-check-label" for="registrar_en_calendario">
                                                    <strong>Registrar en calendario para aviso</strong>
                                                </label>
                                            </div>
                                            <small class="text-muted">
                                                Si activa esta opción, el movimiento aparecerá en el dashboard como recordatorio.
                                            </small>
                                        </div>

                                        <div class="mb-3" id="campo_fecha_recordatorio" style="display: none;">
                                            <label for="fecha_recordatorio" class="form-label">Fecha de Recordatorio *</label>
                                            <input type="date" class="form-control" id="fecha_recordatorio" name="fecha_recordatorio" 
                                                   value="<?php echo isset($_POST['fecha_recordatorio']) ? $_POST['fecha_recordatorio'] : date('Y-m-d', strtotime('+1 day')); ?>">
                                            <small class="text-muted">
                                                Seleccione la fecha en la que desea recibir el recordatorio.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="expediente_detalle.php?id=<?php echo $expediente_id; ?>" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Agregar Movimiento</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Panel de ayuda -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Tipos de Movimientos</h6>
                        </div>
                        <div class="card-body">
                            <small class="text-muted">
                                <p><strong>Tipos comunes:</strong></p>
                                <ul class="ps-3">
                                    <li><strong>Presentación:</strong> Inicio de escritos o demandas</li>
                                    <li><strong>Notificación:</strong> Comunicaciones recibidas</li>
                                    <li><strong>Audiencia:</strong> Actuaciones en juzgado</li>
                                    <li><strong>Resolución:</strong> Decisions del juez</li>
                                    <li><strong>Prueba:</strong> Presentación de evidencias</li>
                                    <li><strong>Sentencia:</strong> Fallo definitivo</li>
                                </ul>
                                <p><strong>Recordatorios:</strong></p>
                                <ul class="ps-3">
                                    <li>Active el recordatorio para movimientos importantes</li>
                                    <li>Seleccione una fecha futura para el aviso</li>
                                    <li>Aparecerá en el dashboard hasta que se complete</li>
                                </ul>
                                <p class="mb-0"><strong>Recomendación:</strong> Sea detallado en la descripción para mantener un historial completo.</p>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function toggleFechaRecordatorio() {
    const checkbox = document.getElementById('registrar_en_calendario');
    const campoFecha = document.getElementById('campo_fecha_recordatorio');
    
    if (checkbox.checked) {
        campoFecha.style.display = 'block';
        // Si no hay fecha seleccionada, establecer una por defecto (mañana)
        if (!document.getElementById('fecha_recordatorio').value) {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.getElementById('fecha_recordatorio').value = tomorrow.toISOString().split('T')[0];
        }
    } else {
        campoFecha.style.display = 'none';
    }
}

// Inicializar al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    toggleFechaRecordatorio();
});
</script>

<?php include('includes/footer.php'); ?>