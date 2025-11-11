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
$clientesQuery = "SELECT id, nombre, dni, telefono FROM clientes ORDER BY nombre";
$clientes = $db->query($clientesQuery)->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de abogados
$abogadosQuery = "SELECT id, nombre FROM usuarios WHERE rol IN ('admin', 'abogado') AND activo = 1 ORDER BY nombre";
$abogados = $db->query($abogadosQuery)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos
    $cliente_id = !empty($_POST['cliente_id']) ? sanitizeInput($_POST['cliente_id']) : null;
    $nombre_apellido = sanitizeInput($_POST['nombre_apellido']);
    $telefono = sanitizeInput($_POST['telefono']);
    $email = sanitizeInput($_POST['email']);
    $tipo_consulta = sanitizeInput($_POST['tipo_consulta']);
    $fecha_turno = sanitizeInput($_POST['fecha_turno']);
    $hora_turno = sanitizeInput($_POST['hora_turno']);
    $duracion_minutos = !empty($_POST['duracion_minutos']) ? sanitizeInput($_POST['duracion_minutos']) : 30;
    $abogado_id = !empty($_POST['abogado_id']) ? sanitizeInput($_POST['abogado_id']) : null;
    $observaciones = sanitizeInput($_POST['observaciones']);
    $motivo_consulta = sanitizeInput($_POST['motivo_consulta']);

    // Combinar fecha y hora
    $fecha_turno_completa = $fecha_turno . ' ' . $hora_turno;

    // Validaciones
    if (empty($nombre_apellido) && empty($cliente_id)) {
        $errors[] = "Debe ingresar un nombre o seleccionar un cliente";
    }

    if (empty($fecha_turno)) {
        $errors[] = "La fecha del turno es obligatoria";
    }

    if (empty($hora_turno)) {
        $errors[] = "La hora del turno es obligatoria";
    }

    if (empty($tipo_consulta)) {
        $errors[] = "El tipo de consulta es obligatorio";
    }

    // Verificar disponibilidad del horario
    if (empty($errors)) {
        $fin_turno = date('Y-m-d H:i:s', strtotime("+$duracion_minutos minutes", strtotime($fecha_turno_completa)));
        
        $disponibilidadQuery = "SELECT id FROM turnos 
                               WHERE abogado_id = :abogado_id 
                               AND estado IN ('pendiente', 'confirmado')
                               AND (
                                   (fecha_turno BETWEEN :inicio AND :fin)
                                   OR (DATE_ADD(fecha_turno, INTERVAL duracion_minutos MINUTE) BETWEEN :inicio AND :fin)
                               )";
        $dispStmt = $db->prepare($disponibilidadQuery);
        $dispStmt->bindParam(':abogado_id', $abogado_id);
        $dispStmt->bindParam(':inicio', $fecha_turno_completa);
        $dispStmt->bindParam(':fin', $fin_turno);
        $dispStmt->execute();
        
        if ($dispStmt->rowCount() > 0) {
            $errors[] = "El abogado seleccionado ya tiene un turno en ese horario";
        }
    }

    if (empty($errors)) {
        try {
            $query = "INSERT INTO turnos 
                     (cliente_id, nombre_apellido, telefono, email, tipo_consulta, fecha_turno, 
                      duracion_minutos, abogado_id, observaciones, motivo_consulta) 
                     VALUES 
                     (:cliente_id, :nombre_apellido, :telefono, :email, :tipo_consulta, :fecha_turno, 
                      :duracion_minutos, :abogado_id, :observaciones, :motivo_consulta)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':cliente_id', $cliente_id);
            $stmt->bindParam(':nombre_apellido', $nombre_apellido);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':tipo_consulta', $tipo_consulta);
            $stmt->bindParam(':fecha_turno', $fecha_turno_completa);
            $stmt->bindParam(':duracion_minutos', $duracion_minutos);
            $stmt->bindParam(':abogado_id', $abogado_id);
            $stmt->bindParam(':observaciones', $observaciones);
            $stmt->bindParam(':motivo_consulta', $motivo_consulta);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Turno creado exitosamente";
                header("Location: turnos.php");
                exit();
            } else {
                $errors[] = "Error al crear el turno";
            }
        } catch (PDOException $e) {
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
    }
}

// Si viene con cliente_id por GET (desde detalle de cliente)
$cliente_pre_seleccionado = isset($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : null;
$cliente_info = null;
if ($cliente_pre_seleccionado) {
    $clienteQuery = "SELECT nombre, telefono, email FROM clientes WHERE id = :id";
    $clienteStmt = $db->prepare($clienteQuery);
    $clienteStmt->bindParam(':id', $cliente_pre_seleccionado);
    $clienteStmt->execute();
    $cliente_info = $clienteStmt->fetch(PDO::FETCH_ASSOC);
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
                    <i class="fas fa-calendar-plus me-2"></i>
                    Nuevo Turno
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="turnos.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Turnos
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
                                <!-- Selección de Cliente -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-user me-2"></i>Datos de la Persona
                                    </h5>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Seleccionar cliente existente o ingresar nueva persona:</label>
                                        <select class="form-select select2" id="cliente_id" name="cliente_id">
                                            <option value="">Ingresar nueva persona...</option>
                                            <?php foreach ($clientes as $cliente): ?>
                                            <option value="<?php echo $cliente['id']; ?>" 
                                                <?php echo ($cliente_pre_seleccionado == $cliente['id'] || (isset($_POST['cliente_id']) && $_POST['cliente_id'] == $cliente['id'])) ? 'selected' : ''; ?>
                                                data-telefono="<?php echo $cliente['telefono']; ?>">
                                                <?php echo $cliente['nombre']; ?> 
                                                <?php if (!empty($cliente['dni'])): ?>
                                                (DNI: <?php echo $cliente['dni']; ?>)
                                                <?php endif; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div id="nueva_persona" class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="nombre_apellido" class="form-label">Nombre y Apellido *</label>
                                                <input type="text" class="form-control" id="nombre_apellido" name="nombre_apellido" 
                                                       value="<?php echo isset($_POST['nombre_apellido']) ? $_POST['nombre_apellido'] : ($cliente_info ? $cliente_info['nombre'] : ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="telefono" class="form-label">Teléfono</label>
                                                <input type="text" class="form-control" id="telefono" name="telefono" 
                                                       value="<?php echo isset($_POST['telefono']) ? $_POST['telefono'] : ($cliente_info ? $cliente_info['telefono'] : ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo isset($_POST['email']) ? $_POST['email'] : ($cliente_info ? $cliente_info['email'] : ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Datos del Turno -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-calendar me-2"></i>Datos del Turno
                                    </h5>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="tipo_consulta" class="form-label">Tipo de Consulta *</label>
                                                <select class="form-select" id="tipo_consulta" name="tipo_consulta" required>
                                                    <option value="">Seleccionar tipo...</option>
                                                    <option value="nueva" <?php echo (isset($_POST['tipo_consulta']) && $_POST['tipo_consulta'] == 'nueva') ? 'selected' : ''; ?>>Nueva Consulta</option>
                                                    <option value="seguimiento" <?php echo (isset($_POST['tipo_consulta']) && $_POST['tipo_consulta'] == 'seguimiento') ? 'selected' : ''; ?>>Seguimiento</option>
                                                    <option value="administrativa" <?php echo (isset($_POST['tipo_consulta']) && $_POST['tipo_consulta'] == 'administrativa') ? 'selected' : ''; ?>>Trámite Administrativo</option>
                                                    <option value="otra" <?php echo (isset($_POST['tipo_consulta']) && $_POST['tipo_consulta'] == 'otra') ? 'selected' : ''; ?>>Otra</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="fecha_turno" class="form-label">Fecha *</label>
                                                <input type="date" class="form-control" id="fecha_turno" name="fecha_turno" 
                                                       value="<?php echo isset($_POST['fecha_turno']) ? $_POST['fecha_turno'] : date('Y-m-d'); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hora_turno" class="form-label">Hora *</label>
                                                <input type="time" class="form-control" id="hora_turno" name="hora_turno" 
                                                       value="<?php echo isset($_POST['hora_turno']) ? $_POST['hora_turno'] : '09:00'; ?>" 
                                                       required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="duracion_minutos" class="form-label">Duración (minutos)</label>
                                                <select class="form-select" id="duracion_minutos" name="duracion_minutos">
                                                    <option value="30" <?php echo (isset($_POST['duracion_minutos']) && $_POST['duracion_minutos'] == '30') ? 'selected' : 'selected'; ?>>30 minutos</option>
                                                    <option value="45" <?php echo (isset($_POST['duracion_minutos']) && $_POST['duracion_minutos'] == '45') ? 'selected' : ''; ?>>45 minutos</option>
                                                    <option value="60" <?php echo (isset($_POST['duracion_minutos']) && $_POST['duracion_minutos'] == '60') ? 'selected' : ''; ?>>60 minutos</option>
                                                    <option value="90" <?php echo (isset($_POST['duracion_minutos']) && $_POST['duracion_minutos'] == '90') ? 'selected' : ''; ?>>90 minutos</option>
                                                    <option value="120" <?php echo (isset($_POST['duracion_minutos']) && $_POST['duracion_minutos'] == '120') ? 'selected' : ''; ?>>120 minutos</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="abogado_id" class="form-label">Abogado</label>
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
                                </div>

                                <!-- Información Adicional -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-info-circle me-2"></i>Información Adicional
                                    </h5>
                                    
                                    <div class="mb-3">
                                        <label for="motivo_consulta" class="form-label">Motivo de la Consulta</label>
                                        <textarea class="form-control" id="motivo_consulta" name="motivo_consulta" rows="3" 
                                                  placeholder="Describa brevemente el motivo de la consulta..."><?php echo isset($_POST['motivo_consulta']) ? $_POST['motivo_consulta'] : ''; ?></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label for="observaciones" class="form-label">Observaciones</label>
                                        <textarea class="form-control" id="observaciones" name="observaciones" rows="2" 
                                                  placeholder="Observaciones adicionales..."><?php echo isset($_POST['observaciones']) ? $_POST['observaciones'] : ''; ?></textarea>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="turnos.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Crear Turno</button>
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
                                    <li>Nombre y apellido (si no selecciona cliente)</li>
                                    <li>Fecha del turno</li>
                                    <li>Hora del turno</li>
                                    <li>Tipo de consulta</li>
                                </ul>
                                <p><strong>Recomendaciones:</strong></p>
                                <ul class="ps-3">
                                    <li>Seleccione un cliente existente si es posible</li>
                                    <li>Verifique la disponibilidad del abogado</li>
                                    <li>Establezca una duración adecuada</li>
                                    <li>Complete el motivo para mejor organización</li>
                                </ul>
                            </small>
                        </div>
                    </div>

                    <!-- Horarios de atención -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-clock me-2"></i>Horarios de Atención</h6>
                        </div>
                        <div class="card-body">
                            <small class="text-muted">
                                <p><strong>Lunes a Viernes:</strong></p>
                                <ul class="ps-3 mb-2">
                                    <li>Mañana: 08:00 - 12:00</li>
                                    <li>Tarde: 16:00 - 20:00</li>
                                </ul>
                                <p><strong>Sábados:</strong></p>
                                <ul class="ps-3 mb-0">
                                    <li>Mañana: 09:00 - 13:00</li>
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
    // Manejar cambio en selección de cliente
    $('#cliente_id').change(function() {
        if ($(this).val()) {
            // Cliente seleccionado - llenar datos automáticamente
            var selectedOption = $(this).find('option:selected');
            var telefono = selectedOption.data('telefono');
            
            $('#nombre_apellido').val(selectedOption.text().split(' (')[0]);
            $('#telefono').val(telefono || '');
            $('#email').val('');
            
            // Deshabilitar campos de nueva persona
            $('#nueva_persona input').prop('readonly', true).addClass('bg-light');
        } else {
            // Nueva persona - habilitar campos
            $('#nueva_persona input').prop('readonly', false).removeClass('bg-light');
            $('#nombre_apellido').val('');
            $('#telefono').val('');
            $('#email').val('');
        }
    });

    // Trigger change al cargar la página si hay cliente seleccionado
    $('#cliente_id').trigger('change');

    // Validar que la fecha no sea en el pasado
    $('#fecha_turno').change(function() {
        var selectedDate = new Date($(this).val());
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate < today) {
            alert('No puede seleccionar una fecha pasada');
            $(this).val('<?php echo date("Y-m-d"); ?>');
        }
    });
});
</script>

<?php include('includes/footer.php'); ?>