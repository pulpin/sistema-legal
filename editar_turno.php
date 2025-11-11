<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: turnos.php");
    exit();
}

$turno_id = (int)$_GET['id'];
$database = new Database();
$db = $database->getConnection();

// Obtener información del turno
$query = "SELECT * FROM turnos WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $turno_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Turno no encontrado";
    header("Location: turnos.php");
    exit();
}

$turno = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener lista de clientes para el select
$clientesQuery = "SELECT id, nombre, dni, telefono FROM clientes ORDER BY nombre";
$clientes = $db->query($clientesQuery)->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de abogados
$abogadosQuery = "SELECT id, nombre FROM usuarios WHERE rol IN ('admin', 'abogado') AND activo = 1 ORDER BY nombre";
$abogados = $db->query($abogadosQuery)->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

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
    $estado = sanitizeInput($_POST['estado']);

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

    // Verificar disponibilidad del horario (excluyendo el turno actual)
    if (empty($errors)) {
        $fin_turno = date('Y-m-d H:i:s', strtotime("+$duracion_minutos minutes", strtotime($fecha_turno_completa)));
        
        $disponibilidadQuery = "SELECT id FROM turnos 
                               WHERE abogado_id = :abogado_id 
                               AND id != :turno_id
                               AND estado IN ('pendiente', 'confirmado')
                               AND (
                                   (fecha_turno BETWEEN :inicio AND :fin)
                                   OR (DATE_ADD(fecha_turno, INTERVAL duracion_minutos MINUTE) BETWEEN :inicio AND :fin)
                               )";
        $dispStmt = $db->prepare($disponibilidadQuery);
        $dispStmt->bindParam(':abogado_id', $abogado_id);
        $dispStmt->bindParam(':turno_id', $turno_id);
        $dispStmt->bindParam(':inicio', $fecha_turno_completa);
        $dispStmt->bindParam(':fin', $fin_turno);
        $dispStmt->execute();
        
        if ($dispStmt->rowCount() > 0) {
            $errors[] = "El abogado seleccionado ya tiene un turno en ese horario";
        }
    }

    if (empty($errors)) {
        try {
            $query = "UPDATE turnos SET 
                     cliente_id = :cliente_id,
                     nombre_apellido = :nombre_apellido,
                     telefono = :telefono,
                     email = :email,
                     tipo_consulta = :tipo_consulta,
                     fecha_turno = :fecha_turno,
                     duracion_minutos = :duracion_minutos,
                     abogado_id = :abogado_id,
                     observaciones = :observaciones,
                     motivo_consulta = :motivo_consulta,
                     estado = :estado
                     WHERE id = :id";
            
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
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':id', $turno_id);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Turno actualizado exitosamente";
                header("Location: turnos.php");
                exit();
            } else {
                $errors[] = "Error al actualizar el turno";
            }
        } catch (PDOException $e) {
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
    }
}

// Separar fecha y hora para el formulario
$fecha = date('Y-m-d', strtotime($turno['fecha_turno']));
$hora = date('H:i', strtotime($turno['fecha_turno']));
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
                    Editar Turno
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
                                                <?php echo (isset($_POST['cliente_id']) ? ($_POST['cliente_id'] == $cliente['id'] ? 'selected' : '') : ($turno['cliente_id'] == $cliente['id'] ? 'selected' : '')); ?>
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
                                                       value="<?php echo isset($_POST['nombre_apellido']) ? $_POST['nombre_apellido'] : $turno['nombre_apellido']; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="telefono" class="form-label">Teléfono</label>
                                                <input type="text" class="form-control" id="telefono" name="telefono" 
                                                       value="<?php echo isset($_POST['telefono']) ? $_POST['telefono'] : $turno['telefono']; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo isset($_POST['email']) ? $_POST['email'] : $turno['email']; ?>">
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
                                                    <option value="nueva" <?php echo (isset($_POST['tipo_consulta']) ? ($_POST['tipo_consulta'] == 'nueva' ? 'selected' : '') : ($turno['tipo_consulta'] == 'nueva' ? 'selected' : '')); ?>>Nueva Consulta</option>
                                                    <option value="seguimiento" <?php echo (isset($_POST['tipo_consulta']) ? ($_POST['tipo_consulta'] == 'seguimiento' ? 'selected' : '') : ($turno['tipo_consulta'] == 'seguimiento' ? 'selected' : '')); ?>>Seguimiento</option>
                                                    <option value="administrativa" <?php echo (isset($_POST['tipo_consulta']) ? ($_POST['tipo_consulta'] == 'administrativa' ? 'selected' : '') : ($turno['tipo_consulta'] == 'administrativa' ? 'selected' : '')); ?>>Trámite Administrativo</option>
                                                    <option value="otra" <?php echo (isset($_POST['tipo_consulta']) ? ($_POST['tipo_consulta'] == 'otra' ? 'selected' : '') : ($turno['tipo_consulta'] == 'otra' ? 'selected' : '')); ?>>Otra</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="fecha_turno" class="form-label">Fecha *</label>
                                                <input type="date" class="form-control" id="fecha_turno" name="fecha_turno" 
                                                       value="<?php echo isset($_POST['fecha_turno']) ? $_POST['fecha_turno'] : $fecha; ?>" 
                                                       required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hora_turno" class="form-label">Hora *</label>
                                                <input type="time" class="form-control" id="hora_turno" name="hora_turno" 
                                                       value="<?php echo isset($_POST['hora_turno']) ? $_POST['hora_turno'] : $hora; ?>" 
                                                       required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="duracion_minutos" class="form-label">Duración (minutos)</label>
                                                <select class="form-select" id="duracion_minutos" name="duracion_minutos">
                                                    <option value="30" <?php echo (isset($_POST['duracion_minutos']) ? ($_POST['duracion_minutos'] == '30' ? 'selected' : '') : ($turno['duracion_minutos'] == 30 ? 'selected' : '')); ?>>30 minutos</option>
                                                    <option value="45" <?php echo (isset($_POST['duracion_minutos']) ? ($_POST['duracion_minutos'] == '45' ? 'selected' : '') : ($turno['duracion_minutos'] == 45 ? 'selected' : '')); ?>>45 minutos</option>
                                                    <option value="60" <?php echo (isset($_POST['duracion_minutos']) ? ($_POST['duracion_minutos'] == '60' ? 'selected' : '') : ($turno['duracion_minutos'] == 60 ? 'selected' : '')); ?>>60 minutos</option>
                                                    <option value="90" <?php echo (isset($_POST['duracion_minutos']) ? ($_POST['duracion_minutos'] == '90' ? 'selected' : '') : ($turno['duracion_minutos'] == 90 ? 'selected' : '')); ?>>90 minutos</option>
                                                    <option value="120" <?php echo (isset($_POST['duracion_minutos']) ? ($_POST['duracion_minutos'] == '120' ? 'selected' : '') : ($turno['duracion_minutos'] == 120 ? 'selected' : '')); ?>>120 minutos</option>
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
                                                        <?php echo (isset($_POST['abogado_id']) ? ($_POST['abogado_id'] == $abogado['id'] ? 'selected' : '') : ($turno['abogado_id'] == $abogado['id'] ? 'selected' : '')); ?>>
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
                                                <label for="estado" class="form-label">Estado</label>
                                                <select class="form-select" id="estado" name="estado">
                                                    <option value="pendiente" <?php echo (isset($_POST['estado']) ? ($_POST['estado'] == 'pendiente' ? 'selected' : '') : ($turno['estado'] == 'pendiente' ? 'selected' : '')); ?>>Pendiente</option>
                                                    <option value="confirmado" <?php echo (isset($_POST['estado']) ? ($_POST['estado'] == 'confirmado' ? 'selected' : '') : ($turno['estado'] == 'confirmado' ? 'selected' : '')); ?>>Confirmado</option>
                                                    <option value="realizado" <?php echo (isset($_POST['estado']) ? ($_POST['estado'] == 'realizado' ? 'selected' : '') : ($turno['estado'] == 'realizado' ? 'selected' : '')); ?>>Realizado</option>
                                                    <option value="cancelado" <?php echo (isset($_POST['estado']) ? ($_POST['estado'] == 'cancelado' ? 'selected' : '') : ($turno['estado'] == 'cancelado' ? 'selected' : '')); ?>>Cancelado</option>
                                                    <option value="no_asistio" <?php echo (isset($_POST['estado']) ? ($_POST['estado'] == 'no_asistio' ? 'selected' : '') : ($turno['estado'] == 'no_asistio' ? 'selected' : '')); ?>>No Asistió</option>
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
                                        <textarea class="form-control" id="motivo_consulta" name="motivo_consulta" rows="3"><?php echo isset($_POST['motivo_consulta']) ? $_POST['motivo_consulta'] : $turno['motivo_consulta']; ?></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label for="observaciones" class="form-label">Observaciones</label>
                                        <textarea class="form-control" id="observaciones" name="observaciones" rows="2"><?php echo isset($_POST['observaciones']) ? $_POST['observaciones'] : $turno['observaciones']; ?></textarea>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="turnos.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Actualizar Turno</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Información del turno -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Información del Turno</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <small class="text-muted">Fecha de creación:</small>
                                <div><?php echo formatDate($turno['fecha_creacion']); ?></div>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted">Última modificación:</small>
                                <div><?php echo date('d/m/Y H:i', strtotime($turno['fecha_creacion'])); ?></div>
                            </div>
                            <hr>
                            <small class="text-muted">
                                <p><strong>Nota:</strong> Los campos marcados con * son obligatorios.</p>
                                <p>Puede cambiar el estado del turno según su situación actual.</p>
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
        }
    });

    // Trigger change al cargar la página
    $('#cliente_id').trigger('change');
});
</script>

<?php include('includes/footer.php'); ?>