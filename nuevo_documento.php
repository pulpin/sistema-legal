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

// Obtener movimientos para el expediente seleccionado
$movimientos = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos
    $expediente_id = sanitizeInput($_POST['expediente_id']);
    $movimiento_id = !empty($_POST['movimiento_id']) ? sanitizeInput($_POST['movimiento_id']) : null;
    $descripcion = sanitizeInput($_POST['descripcion']);

    // Validaciones
    if (empty($expediente_id)) {
        $errors[] = "Debe seleccionar un expediente";
    }

    // Validar archivo
    if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Debe seleccionar un archivo válido";
    } else {
        $archivo = $_FILES['archivo'];
        $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
        $file_extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_types)) {
            $errors[] = "Tipo de archivo no permitido. Formatos aceptados: " . implode(', ', $allowed_types);
        }

        if ($archivo['size'] > 10 * 1024 * 1024) { // 10MB
            $errors[] = "El archivo no puede ser mayor a 10MB";
        }
    }

    if (empty($errors)) {
        // Subir archivo
        $upload_result = uploadFile($archivo, 'uploads/documentos/');
        
        if ($upload_result['success']) {
            try {
                $query = "INSERT INTO documentos 
                         (expediente_id, movimiento_id, nombre_archivo, tipo_archivo, ruta_archivo, tipo_contenido, descripcion) 
                         VALUES 
                         (:expediente_id, :movimiento_id, :nombre_archivo, :tipo_archivo, :ruta_archivo, 'archivo', :descripcion)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':expediente_id', $expediente_id);
                $stmt->bindParam(':movimiento_id', $movimiento_id);
                $stmt->bindParam(':nombre_archivo', $upload_result['original_name']);
                $stmt->bindParam(':tipo_archivo', $file_extension);
                $stmt->bindParam(':ruta_archivo', $upload_result['file_path']);
                $stmt->bindParam(':descripcion', $descripcion);

                if ($stmt->execute()) {
                    $_SESSION['success'] = "Archivo subido exitosamente";
                    header("Location: documentos.php");
                    exit();
                } else {
                    $errors[] = "Error al guardar el documento en la base de datos";
                    // Eliminar archivo subido
                    unlink($upload_result['file_path']);
                }
            } catch (PDOException $e) {
                $errors[] = "Error de base de datos: " . $e->getMessage();
                // Eliminar archivo subido
                unlink($upload_result['file_path']);
            }
        } else {
            $errors[] = $upload_result['error'];
        }
    }
}

// Si viene con expediente_id por GET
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
                    <i class="fas fa-upload me-2"></i>
                    Subir Archivo
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="documentos.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Documentos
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

                            <form method="POST" action="" enctype="multipart/form-data">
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

                                    <div class="mb-3">
                                        <label for="movimiento_id" class="form-label">Vincular a Movimiento (opcional)</label>
                                        <select class="form-select" id="movimiento_id" name="movimiento_id">
                                            <option value="">Sin vincular a movimiento</option>
                                            <!-- Se llenará dinámicamente con JavaScript -->
                                        </select>
                                    </div>
                                </div>

                                <!-- Archivo -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-file me-2"></i>Archivo
                                    </h5>
                                    
                                    <div class="mb-3">
                                        <label for="archivo" class="form-label">Seleccionar Archivo *</label>
                                        <input type="file" class="form-control" id="archivo" name="archivo" 
                                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif" required>
                                        <div class="form-text">
                                            Formatos aceptados: PDF, Word (doc, docx), JPG, PNG, GIF. Tamaño máximo: 10MB
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="descripcion" class="form-label">Descripción del Documento</label>
                                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3" 
                                                  placeholder="Describa el contenido o propósito de este documento..."><?php echo isset($_POST['descripcion']) ? $_POST['descripcion'] : ''; ?></textarea>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="documentos.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Subir Archivo</button>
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
                                <p><strong>Formatos aceptados:</strong></p>
                                <ul class="ps-3">
                                    <li><strong>PDF</strong> - Documentos</li>
                                    <li><strong>DOC/DOCX</strong> - Word</li>
                                    <li><strong>JPG/PNG/GIF</strong> - Imágenes</li>
                                </ul>
                                <p><strong>Límites:</strong></p>
                                <ul class="ps-3">
                                    <li>Tamaño máximo: 10MB por archivo</li>
                                    <li>Formatos seguros solamente</li>
                                </ul>
                                <p><strong>Organización:</strong></p>
                                <ul class="ps-3 mb-0">
                                    <li>Vincule a expedientes específicos</li>
                                    <li>Asocie con movimientos si es relevante</li>
                                    <li>Agregue descripciones claras</li>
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
    // Cargar movimientos cuando se selecciona un expediente
    $('#expediente_id').change(function() {
        var expedienteId = $(this).val();
        var movimientoSelect = $('#movimiento_id');
        
        movimientoSelect.empty().append('<option value="">Cargando movimientos...</option>');
        
        if (expedienteId) {
            $.ajax({
                url: 'ajax_cargar_movimientos.php',
                type: 'GET',
                data: { expediente_id: expedienteId },
                success: function(data) {
                    movimientoSelect.empty().append('<option value="">Sin vincular a movimiento</option>');
                    $.each(data, function(index, movimiento) {
                        movimientoSelect.append(
                            $('<option>', {
                                value: movimiento.id,
                                text: movimiento.tipo_movimiento + ' - ' + movimiento.descripcion.substring(0, 50) + '...'
                            })
                        );
                    });
                },
                error: function() {
                    movimientoSelect.empty().append('<option value="">Error al cargar movimientos</option>');
                }
            });
        } else {
            movimientoSelect.empty().append('<option value="">Sin vincular a movimiento</option>');
        }
    });

    // Trigger change si hay expediente pre-seleccionado
    <?php if ($expediente_pre_seleccionado): ?>
    $('#expediente_id').trigger('change');
    <?php endif; ?>
});
</script>

<?php include('includes/footer.php'); ?>