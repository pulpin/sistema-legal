<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    header("Location: documentos.php");
    exit();
}

$id = (int)$_GET['id'];

$database = new Database();
$db = $database->getConnection();

$errors = [];

// Obtener documento actual
$query = "SELECT d.*, e.numero_expediente, e.caratula, c.nombre as cliente_nombre
          FROM documentos d 
          LEFT JOIN expedientes e ON d.expediente_id = e.id 
          LEFT JOIN clientes c ON e.cliente_id = c.id 
          WHERE d.id = :id AND d.tipo_contenido = 'texto'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

$documento = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$documento) {
    $_SESSION['error'] = "Documento no encontrado o no es editable";
    header("Location: documentos.php");
    exit();
}

// Obtener lista de expedientes activos
$expedientesQuery = "SELECT e.id, e.numero_expediente, e.caratula, c.nombre as cliente_nombre 
                     FROM expedientes e 
                     LEFT JOIN clientes c ON e.cliente_id = c.id 
                     WHERE e.estado = 'activo' 
                     ORDER BY e.numero_expediente";
$expedientes = $db->query($expedientesQuery)->fetchAll(PDO::FETCH_ASSOC);

// Obtener movimientos para el expediente actual
$movimientosQuery = "SELECT id, tipo_movimiento, fecha_movimiento, descripcion 
                    FROM movimientos 
                    WHERE expediente_id = :expediente_id 
                    ORDER BY fecha_movimiento DESC";
$movimientosStmt = $db->prepare($movimientosQuery);
$movimientosStmt->bindParam(':expediente_id', $documento['expediente_id']);
$movimientosStmt->execute();
$movimientos = $movimientosStmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener plantillas disponibles
$plantillasQuery = "SELECT id, nombre, contenido FROM plantillas_documentos WHERE activo = 1 ORDER BY nombre";
$plantillas = $db->query($plantillasQuery)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos (excepto contenido_editor que necesita HTML)
    $expediente_id = sanitizeInput($_POST['expediente_id']);
    $movimiento_id = !empty($_POST['movimiento_id']) ? sanitizeInput($_POST['movimiento_id']) : null;
    $nombre_documento = sanitizeInput($_POST['nombre_documento']);
    $descripcion = sanitizeInput($_POST['descripcion']);
    $contenido_editor = $_POST['contenido_editor']; // No sanitizar para mantener HTML

    // Validaciones
    if (empty($expediente_id)) {
        $errors[] = "Debe seleccionar un expediente";
    }

    if (empty($nombre_documento)) {
        $errors[] = "El nombre del documento es obligatorio";
    }

    if (empty($contenido_editor) || trim(strip_tags($contenido_editor)) === '') {
        $errors[] = "El contenido del documento no puede estar vacío";
    }

    if (empty($errors)) {
        try {
            // Actualizar contenido HTML en archivo
            if (file_exists($documento['ruta_archivo'])) {
                file_put_contents($documento['ruta_archivo'], $contenido_editor);
            }

            // Verificar si la columna descripcion existe
            $checkColumnQuery = "SHOW COLUMNS FROM documentos LIKE 'descripcion'";
            $columnExists = $db->query($checkColumnQuery)->rowCount() > 0;

            if ($columnExists) {
                $query = "UPDATE documentos 
                         SET expediente_id = :expediente_id, 
                             movimiento_id = :movimiento_id, 
                             nombre_archivo = :nombre_documento, 
                             descripcion = :descripcion,
                             contenido_editor = :contenido_editor
                         WHERE id = :id";
            } else {
                $query = "UPDATE documentos 
                         SET expediente_id = :expediente_id, 
                             movimiento_id = :movimiento_id, 
                             nombre_archivo = :nombre_documento, 
                             contenido_editor = :contenido_editor
                         WHERE id = :id";
            }
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':expediente_id', $expediente_id);
            $stmt->bindParam(':movimiento_id', $movimiento_id);
            $stmt->bindParam(':nombre_documento', $nombre_documento);
            $stmt->bindParam(':contenido_editor', $contenido_editor);
            if ($columnExists) {
                $stmt->bindParam(':descripcion', $descripcion);
            }
            $stmt->bindParam(':id', $id);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Documento actualizado exitosamente";
                header("Location: ver_documento_texto.php?id=" . $id);
                exit();
            } else {
                $errors[] = "Error al actualizar el documento en la base de datos";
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
                    Editar Documento de Texto
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="ver_documento_texto.php?id=<?php echo $documento['id']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-eye me-1"></i>
                            Ver Documento
                        </a>
                        <a href="documentos.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>
                            Volver a Documentos
                        </a>
                    </div>
                </div>
            </div>

            <!-- Formulario -->
            <div class="row">
                <div class="col-lg-12">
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

                            <form method="POST" action="" id="documentoForm">
                                <!-- Selección de Expediente -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-folder me-2"></i>Expediente
                                    </h5>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="expediente_id" class="form-label">Expediente *</label>
                                                <select class="form-select" id="expediente_id" name="expediente_id" required>
                                                    <option value="">Seleccionar expediente...</option>
                                                    <?php foreach ($expedientes as $expediente): ?>
                                                    <option value="<?php echo $expediente['id']; ?>" 
                                                        <?php echo ($documento['expediente_id'] == $expediente['id'] || (isset($_POST['expediente_id']) && $_POST['expediente_id'] == $expediente['id'])) ? 'selected' : ''; ?>>
                                                        <?php echo $expediente['numero_expediente']; ?> - 
                                                        <?php echo $expediente['cliente_nombre']; ?> -
                                                        <?php echo substr($expediente['caratula'], 0, 50); ?>...
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="movimiento_id" class="form-label">Vincular a Movimiento (opcional)</label>
                                                <select class="form-select" id="movimiento_id" name="movimiento_id">
                                                    <option value="">Sin vincular a movimiento</option>
                                                    <?php foreach ($movimientos as $movimiento): ?>
                                                    <option value="<?php echo $movimiento['id']; ?>" 
                                                        <?php echo ($documento['movimiento_id'] == $movimiento['id'] || (isset($_POST['movimiento_id']) && $_POST['movimiento_id'] == $movimiento['id'])) ? 'selected' : ''; ?>>
                                                        <?php echo $movimiento['tipo_movimiento']; ?> - 
                                                        <?php echo date('d/m/Y', strtotime($movimiento['fecha_movimiento'])); ?> -
                                                        <?php echo substr($movimiento['descripcion'], 0, 50); ?>...
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Información del Documento -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-file-alt me-2"></i>Documento
                                    </h5>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="nombre_documento" class="form-label">Nombre del Documento *</label>
                                                <input type="text" class="form-control" id="nombre_documento" name="nombre_documento" 
                                                       value="<?php echo isset($_POST['nombre_documento']) ? $_POST['nombre_documento'] : $documento['nombre_archivo']; ?>" 
                                                       placeholder="Ej: Escrito de demanda, Recurso de apelación..." required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="descripcion" class="form-label">Descripción (opcional)</label>
                                                <textarea class="form-control" id="descripcion" name="descripcion" rows="1" 
                                                          placeholder="Breve descripción del documento..."><?php echo isset($_POST['descripcion']) ? $_POST['descripcion'] : (isset($documento['descripcion']) ? $documento['descripcion'] : ''); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Plantillas -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-layer-group me-2"></i>Plantillas
                                    </h5>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="plantilla_id" class="form-label">Usar Plantilla (opcional)</label>
                                                <select class="form-select" id="plantilla_id" name="plantilla_id">
                                                    <option value="">Seleccionar plantilla...</option>
                                                    <?php foreach ($plantillas as $plantilla): ?>
                                                    <option value="<?php echo $plantilla['id']; ?>">
                                                        <?php echo $plantilla['nombre']; ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3 d-flex align-items-end">
                                                <button type="button" id="btnCargarPlantilla" class="btn btn-outline-primary">
                                                    <i class="fas fa-download me-1"></i>
                                                    Cargar Plantilla
                                                </button>
                                                <a href="gestion_plantillas.php" class="btn btn-outline-secondary ms-2">
                                                    <i class="fas fa-cog me-1"></i>
                                                    Gestionar Plantillas
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Editor de Texto Enriquecido -->
                                <div class="mb-4">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-edit me-2"></i>Contenido del Documento
                                    </h5>
                                    
                                    <div class="mb-3">
                                        <label for="contenido_editor" class="form-label">Contenido *</label>
                                        <!-- Textarea hidden que almacenará el contenido HTML -->
                                        <textarea class="form-control" id="contenido_editor" name="contenido_editor" style="display: none;" required><?php echo isset($_POST['contenido_editor']) ? htmlspecialchars($_POST['contenido_editor']) : (isset($documento['contenido_editor']) ? htmlspecialchars($documento['contenido_editor']) : ''); ?></textarea>
                                        
                                        <!-- Contenedor del editor Quill -->
                                        <div id="editor-container">
                                            <div id="editor-toolbar">
                                                <!-- La toolbar se generará automáticamente -->
                                            </div>
                                            <div id="editor" style="min-height: 400px;"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="card bg-light mt-3">
                                        <div class="card-body">
                                            <h6 class="card-title"><i class="fas fa-lightbulb me-2"></i>Información del Documento</h6>
                                            <ul class="small text-muted mb-0">
                                                <li><strong>Última modificación:</strong> <?php echo formatDate($documento['fecha_creacion']); ?></li>
                                                <li><strong>Archivo físico:</strong> <?php echo basename($documento['ruta_archivo']); ?></li>
                                                <li><strong>Tamaño del contenido:</strong> <?php echo number_format(strlen($documento['contenido_editor'] ?? '') / 1024, 2); ?> KB</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="ver_documento_texto.php?id=<?php echo $documento['id']; ?>" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Actualizar Documento</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Incluir Quill JS desde CDN -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>

<style>
/* Estilos personalizados para el editor */
#editor-container {
    border: 1px solid #ccc;
    border-radius: 4px;
}

#editor {
    font-family: 'Arial', sans-serif;
    font-size: 14px;
    line-height: 1.6;
}

.ql-editor {
    min-height: 400px;
}

.ql-toolbar {
    border-bottom: 1px solid #ccc;
    background: #f8f9fa;
}

.ql-container {
    border: none !important;
}

.ql-editor.ql-blank::before {
    color: #6c757d;
    font-style: italic;
    content: 'Escriba el contenido del documento aquí...';
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Configuración del editor Quill
    var toolbarOptions = [
        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
        [{ 'font': [] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ 'color': [] }, { 'background': [] }],
        [{ 'script': 'sub'}, { 'script': 'super' }],
        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
        [{ 'indent': '-1'}, { 'indent': '+1' }],
        [{ 'align': [] }],
        ['blockquote', 'code-block'],
        ['link', 'image', 'video'],
        ['clean']
    ];

    // Inicializar editor Quill
    var quill = new Quill('#editor', {
        modules: {
            toolbar: toolbarOptions
        },
        theme: 'snow',
        placeholder: 'Escriba el contenido del documento aquí...'
    });

    // Cargar contenido existente en el editor
    var initialContent = document.getElementById('contenido_editor').value;
    if (initialContent) {
        quill.root.innerHTML = initialContent;
    }

    // Sincronizar contenido con textarea hidden antes del submit
    document.getElementById('documentoForm').addEventListener('submit', function(e) {
        var editorContent = quill.root.innerHTML;
        document.getElementById('contenido_editor').value = editorContent;
        
        // Validar que el contenido no esté vacío
        if (quill.getText().trim().length === 0) {
            alert('El contenido del documento no puede estar vacío');
            e.preventDefault();
            return false;
        }
    });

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
                    
                    // Restaurar selección actual si existe
                    var currentMovimientoId = '<?php echo $documento['movimiento_id']; ?>';
                    if (currentMovimientoId) {
                        movimientoSelect.val(currentMovimientoId);
                    }
                },
                error: function() {
                    movimientoSelect.empty().append('<option value="">Error al cargar movimientos</option>');
                }
            });
        } else {
            movimientoSelect.empty().append('<option value="">Sin vincular a movimiento</option>');
        }
    });

    // Cargar plantilla
    $('#btnCargarPlantilla').click(function() {
        var plantillaId = $('#plantilla_id').val();
        if (!plantillaId) {
            alert('Por favor seleccione una plantilla');
            return;
        }

        if (quill.getText().trim().length > 0 && !confirm('¿Está seguro de cargar la plantilla? Se perderá el contenido actual.')) {
            return;
        }

        $.ajax({
            url: 'ajax_cargar_plantilla.php',
            type: 'GET',
            data: { id: plantillaId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    quill.root.innerHTML = response.contenido;
                    $('#nombre_documento').val(response.nombre);
                    alert('Plantilla cargada correctamente');
                } else {
                    alert('Error al cargar la plantilla: ' + response.error);
                }
            },
            error: function(xhr, status, error) {
                alert('Error al cargar la plantilla: ' + error);
            }
        });
    });

    // Cargar movimientos automáticamente al cargar la página
    $('#expediente_id').trigger('change');
});
</script>

<?php include('includes/footer.php'); ?>