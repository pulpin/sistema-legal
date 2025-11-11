<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

$errors = [];

// Obtener lista de expedientes activos
$expedientesQuery = "SELECT e.id, e.numero_expediente, e.caratula, c.nombre as cliente_nombre 
                     FROM expedientes e 
                     LEFT JOIN clientes c ON e.cliente_id = c.id 
                     WHERE e.estado = 'activo' 
                     ORDER BY e.numero_expediente";
$expedientes = $db->query($expedientesQuery)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos
    $expediente_id = sanitizeInput($_POST['expediente_id']);
    $tipo_audiencia = sanitizeInput($_POST['tipo_audiencia']);
    $fecha_audiencia = sanitizeInput($_POST['fecha_audiencia']);
    $hora_audiencia = sanitizeInput($_POST['hora_audiencia']);
    $descripcion = sanitizeInput($_POST['descripcion']);
    $notificado = isset($_POST['notificado']) ? 1 : 0;
    $fecha_notificacion = $notificado ? sanitizeInput($_POST['fecha_notificacion']) : null;

    // Combinar fecha y hora
    $fecha_audiencia_completa = $fecha_audiencia . ' ' . $hora_audiencia;

    // Validaciones
    if (empty($expediente_id)) {
        $errors[] = "Debe seleccionar un expediente";
    }

    if (empty($tipo_audiencia)) {
        $errors[] = "El tipo de audiencia es obligatorio";
    }

    if (empty($fecha_audiencia)) {
        $errors[] = "La fecha de la audiencia es obligatoria";
    }

    if (empty($hora_audiencia)) {
        $errors[] = "La hora de la audiencia es obligatoria";
    }

    if (empty($descripcion)) {
        $errors[] = "La descripción es obligatoria";
    }

    if ($notificado && empty($fecha_notificacion)) {
        $errors[] = "Si marca como notificada, debe ingresar la fecha de notificación";
    }

    if (empty($errors)) {
        try {
            $query = "INSERT INTO audiencias 
                     (expediente_id, tipo_audiencia, fecha_audiencia, descripcion, notificado, fecha_notificacion) 
                     VALUES 
                     (:expediente_id, :tipo_audiencia, :fecha_audiencia, :descripcion, :notificado, :fecha_notificacion)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':expediente_id', $expediente_id);
            $stmt->bindParam(':tipo_audiencia', $tipo_audiencia);
            $stmt->bindParam(':fecha_audiencia', $fecha_audiencia_completa);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->bindParam(':notificado', $notificado);
            $stmt->bindParam(':fecha_notificacion', $fecha_notificacion);

            if ($stmt->execute()) {
                // Crear movimiento automático en el expediente
                $movimientoQuery = "INSERT INTO movimientos (expediente_id, tipo_movimiento, descripcion, fecha_movimiento) 
                                   VALUES (:expediente_id, 'Audiencia', :descripcion_mov, :fecha_mov)";
                $movimientoStmt = $db->prepare($movimientoQuery);
                $descripcion_mov = "Audiencia programada: " . $tipo_audiencia . " - " . $descripcion . " para el " . formatDateTime($fecha_audiencia_completa);
                $fecha_mov = date('Y-m-d');
                $movimientoStmt->bindParam(':expediente_id', $expediente_id);
                $movimientoStmt->bindParam(':descripcion_mov', $descripcion_mov);
                $movimientoStmt->bindParam(':fecha_mov', $fecha_mov);
                $movimientoStmt->execute();

                $_SESSION['success'] = "Audiencia creada exitosamente";
                header("Location: audiencias.php");
                exit();
            } else {
                $errors[] = "Error al crear la audiencia";
            }
        } catch (PDOException $e) {
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
    }
}

// Si viene con expediente_id por GET (desde detalle de expediente)
$expediente_pre_seleccionado = isset($_GET['expediente_id']) ? (int)$_GET['expediente_id'] : null;
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-gavel me-2"></i>
                    Nueva Audiencia
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="audiencias.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Audiencias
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
                                <!-- Selección de Expediente -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-folder me-2"></i>Expediente
                                    </h5>
                                    
                                    <div class="mb-3">
                                        <label for="expediente_id" class="form-label">Expediente *</label>
                                        <select class="form-select select2" id="expediente_id" name="expediente_id" required>
                                            <option value="">Seleccionar expediente...</option>
                                            <?php foreach ($expedientes as $expediente): ?>
                                            <option value="<?php echo $expediente['id']; ?>" 
                                                <?php echo ($expediente_pre_seleccionado == $expediente['id'] || (isset($_POST['expediente_id']) && $_POST['expediente_id'] == $expediente['id'])) ? 'selected' : ''; ?>>
                                                <?php echo $expediente['numero_expediente']; ?> - 
                                                <?php echo $expediente['cliente_nombre']; ?> -
                                                <?php echo substr($expediente['caratula'], 0, 50); ?>...
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Datos de la Audiencia -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-calendar me-2"></i>Datos de la Audiencia
                                    </h5>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="tipo_audiencia" class="form-label">Tipo de Audiencia *</label>
                                                <select class="form-select" id="tipo_audiencia" name="tipo_audiencia" required>
                                                    <option value="">Seleccionar tipo...</option>
                                                    <option value="Audiencia Preliminar" <?php echo (isset($_POST['tipo_audiencia']) && $_POST['tipo_audiencia'] == 'Audiencia Preliminar') ? 'selected' : ''; ?>>Audiencia Preliminar</option>
                                                    <option value="Audiencia de Mediación" <?php echo (isset($_POST['tipo_audiencia']) && $_POST['tipo_audiencia'] == 'Audiencia de Mediación') ? 'selected' : ''; ?>>Audiencia de Mediación</option>
                                                    <option value="Audiencia de Prueba" <?php echo (isset($_POST['tipo_audiencia']) && $_POST['tipo_audiencia'] == 'Audiencia de Prueba') ? 'selected' : ''; ?>>Audiencia de Prueba</option>
                                                    <option value="Audiencia de Vista" <?php echo (isset($_POST['tipo_audiencia']) && $_POST['tipo_audiencia'] == 'Audiencia de Vista') ? 'selected' : ''; ?>>Audiencia de Vista</option>
                                                    <option value="Audiencia de Sentencia" <?php echo (isset($_POST['tipo_audiencia']) && $_POST['tipo_audiencia'] == 'Audiencia de Sentencia') ? 'selected' : ''; ?>>Audiencia de Sentencia</option>
                                                    <option value="Audiencia de Apelación" <?php echo (isset($_POST['tipo_audiencia']) && $_POST['tipo_audiencia'] == 'Audiencia de Apelación') ? 'selected' : ''; ?>>Audiencia de Apelación</option>
                                                    <option value="Audiencia de Conciliación" <?php echo (isset($_POST['tipo_audiencia']) && $_POST['tipo_audiencia'] == 'Audiencia de Conciliación') ? 'selected' : ''; ?>>Audiencia de Conciliación</option>
                                                    <option value="Otra" <?php echo (isset($_POST['tipo_audiencia']) && $_POST['tipo_audiencia'] == 'Otra') ? 'selected' : ''; ?>>Otra</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="fecha_audiencia" class="form-label">Fecha *</label>
                                                <input type="date" class="form-control" id="fecha_audiencia" name="fecha_audiencia" 
                                                       value="<?php echo isset($_POST['fecha_audiencia']) ? $_POST['fecha_audiencia'] : date('Y-m-d'); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="hora_audiencia" class="form-label">Hora *</label>
                                                <input type="time" class="form-control" id="hora_audiencia" name="hora_audiencia" 
                                                       value="<?php echo isset($_POST['hora_audiencia']) ? $_POST['hora_audiencia'] : '09:00'; ?>" 
                                                       required>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Descripción -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-info-circle me-2"></i>Descripción
                                    </h5>
                                    
                                    <div class="mb-3">
                                        <label for="descripcion" class="form-label">Descripción *</label>
                                        <textarea class="form-control" id="descripcion" name="descripcion" rows="4" 
                                                  placeholder="Describa los detalles de la audiencia, lugar, observaciones importantes..." required><?php echo isset($_POST['descripcion']) ? $_POST['descripcion'] : ''; ?></textarea>
                                    </div>
                                </div>

                                <!-- Notificación -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-bell me-2"></i>Notificación al Cliente
                                    </h5>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="notificado" name="notificado" 
                                               <?php echo (isset($_POST['notificado']) && $_POST['notificado']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="notificado">
                                            Marcar como notificada al cliente
                                        </label>
                                    </div>

                                    <div id="fecha_notificacion_container" class="row" style="display: none;">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="fecha_notificacion" class="form-label">Fecha de Notificación</label>
                                                <input type="date" class="form-control" id="fecha_notificacion" name="fecha_notificacion" 
                                                       value="<?php echo isset($_POST['fecha_notificacion']) ? $_POST['fecha_notificacion'] : date('Y-m-d'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="audiencias.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Crear Audiencia</button>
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
                                    <li>Expediente</li>
                                    <li>Tipo de audiencia</li>
                                    <li>Fecha y hora</li>
                                    <li>Descripción</li>
                                </ul>
                                <p><strong>Tipos comunes de audiencias:</strong></p>
                                <ul class="ps-3">
                                    <li><strong>Preliminar:</strong> Primera audiencia del proceso</li>
                                    <li><strong>Mediación:</strong> Intentar acuerdo entre partes</li>
                                    <li><strong>Prueba:</strong> Presentación de evidencias</li>
                                    <li><strong>Vista:</strong> Análisis del caso</li>
                                    <li><strong>Sentencia:</strong> Fallo del juez</li>
                                </ul>
                            </small>
                        </div>
                    </div>

                    <!-- Recordatorios -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-clock me-2"></i>Recordatorios</h6>
                        </div>
                        <div class="card-body">
                            <small class="text-muted">
                                <p>Las audiencias pendientes de notificación aparecerán en:</p>
                                <ul class="ps-3 mb-0">
                                    <li>Dashboard principal</li>
                                    <li>Lista de audiencias con alertas</li>
                                    <li>Detalle del expediente</li>
                                </ul>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
$(document).ready(function() {
    // Mostrar/ocultar fecha de notificación
    $('#notificado').change(function() {
        if ($(this).is(':checked')) {
            $('#fecha_notificacion_container').show();
            $('#fecha_notificacion').prop('required', true);
        } else {
            $('#fecha_notificacion_container').hide();
            $('#fecha_notificacion').prop('required', false);
        }
    });

    // Trigger al cargar la página
    $('#notificado').trigger('change');

    // Validar que la fecha no sea en el pasado
    $('#fecha_audiencia').change(function() {
        var selectedDate = new Date($(this).val());
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate < today) {
            alert('No puede seleccionar una fecha pasada para una audiencia');
            $(this).val('<?php echo date("Y-m-d"); ?>');
        }
    });
});
</script>

<?php include('includes/footer.php'); ?>