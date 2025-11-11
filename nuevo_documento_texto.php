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

// Obtener plantillas disponibles desde plantillas_documentos
$plantillasQuery = "SELECT id, nombre, contenido 
                    FROM plantillas_documentos 
                    WHERE activo = 1 
                    ORDER BY nombre";
$plantillas = $db->query($plantillasQuery)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitizar datos (excepto contenido_editor que necesita HTML)
    $expediente_id = sanitizeInput($_POST['expediente_id']);
    $movimiento_id = !empty($_POST['movimiento_id']) ? sanitizeInput($_POST['movimiento_id']) : null;
    $nombre_documento = sanitizeInput($_POST['nombre_documento']);
    $descripcion = sanitizeInput($_POST['descripcion']);
    $contenido_editor = $_POST['contenido_editor']; // No sanitizar para mantener HTML
    $plantilla_id = !empty($_POST['plantilla_id']) ? sanitizeInput($_POST['plantilla_id']) : null;

    // Validaciones
    if (empty($expediente_id)) {
        $errors[] = "Debe seleccionar un expediente";
    }

    if (empty($nombre_documento)) {
        $errors[] = "El nombre del documento es obligatorio";
    }

    // Validar que haya contenido o archivo
    if (empty($contenido_editor) && (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK)) {
        $errors[] = "Debe ingresar contenido en el editor o seleccionar un archivo";
    }

    if (empty($errors)) {
        try {
            $tipo_contenido = 'archivo';
            $nombre_archivo = '';
            $tipo_archivo = '';
            $ruta_archivo = '';
            $contenido_texto = '';

            // Si hay contenido en el editor, es tipo texto
            if (!empty($contenido_editor)) {
                $tipo_contenido = 'texto';
                $contenido_texto = strip_tags($contenido_editor); // Versión sin HTML para búsquedas
                
                // Crear nombre de archivo único para el documento HTML
                $nombre_archivo = uniqid() . '_documento.html';
                $ruta_archivo = 'uploads/documentos/' . $nombre_archivo;
                $tipo_archivo = 'html';
                
                // Guardar contenido HTML en archivo
                if (!is_dir('uploads/documentos/')) {
                    mkdir('uploads/documentos/', 0777, true);
                }
                file_put_contents($ruta_archivo, $contenido_editor);
            }

            // Validar archivo si se subió
            if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
                $archivo = $_FILES['archivo'];
                $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
                $file_extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
                
                if (!in_array($file_extension, $allowed_types)) {
                    throw new Exception("Tipo de archivo no permitido. Formatos aceptados: " . implode(', ', $allowed_types));
                }

                if ($archivo['size'] > 10 * 1024 * 1024) {
                    throw new Exception("El archivo no puede ser mayor a 10MB");
                }

                $upload_result = uploadFile($archivo, 'uploads/documentos/');
                
                if ($upload_result['success']) {
                    $nombre_archivo = $upload_result['original_name'];
                    $tipo_archivo = $file_extension;
                    $ruta_archivo = $upload_result['file_path'];
                    
                    // Si también hay contenido en editor, mantener tipo como texto
                    if (!empty($contenido_editor)) {
                        $tipo_contenido = 'texto';
                    } else {
                        $tipo_contenido = 'archivo';
                        $contenido_editor = null;
                    }
                } else {
                    throw new Exception($upload_result['error']);
                }
            }

            // Preparar la consulta
            $query = "INSERT INTO documentos 
                     (expediente_id, movimiento_id, nombre_archivo, descripcion, tipo_archivo, 
                     tipo_contenido, ruta_archivo, contenido_editor, contenido_texto) 
                     VALUES 
                     (:expediente_id, :movimiento_id, :nombre_archivo, :descripcion, :tipo_archivo, 
                     :tipo_contenido, :ruta_archivo, :contenido_editor, :contenido_texto)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':expediente_id', $expediente_id);
            $stmt->bindParam(':movimiento_id', $movimiento_id);
            $stmt->bindParam(':nombre_archivo', $nombre_archivo);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->bindParam(':tipo_archivo', $tipo_archivo);
            $stmt->bindParam(':tipo_contenido', $tipo_contenido);
            $stmt->bindParam(':ruta_archivo', $ruta_archivo);
            $stmt->bindParam(':contenido_editor', $contenido_editor);
            $stmt->bindParam(':contenido_texto', $contenido_texto);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Documento guardado exitosamente";
                header("Location: documentos.php");
                exit();
            } else {
                $errors[] = "Error al guardar el documento en la base de datos";
                // Eliminar archivos creados
                if ($ruta_archivo && file_exists($ruta_archivo)) {
                    unlink($ruta_archivo);
                }
            }
        } catch (Exception $e) {
            $errors[] = "Error: " . $e->getMessage();
            // Eliminar archivos creados en caso de error
            if (isset($ruta_archivo) && $ruta_archivo && file_exists($ruta_archivo)) {
                unlink($ruta_archivo);
            }
        }
    }
}

// Si viene con expediente_id por GET
$expediente_pre_seleccionado = isset($_GET['expediente_id']) ? (int)$_GET['expediente_id'] : null;
$movimientos = [];

if ($expediente_pre_seleccionado) {
    // Cargar movimientos del expediente
    $movimientosQuery = "SELECT id, tipo_movimiento, fecha_movimiento, descripcion 
                        FROM movimientos 
                        WHERE expediente_id = :expediente_id 
                        ORDER BY fecha_movimiento DESC";
    $movimientosStmt = $db->prepare($movimientosQuery);
    $movimientosStmt->bindParam(':expediente_id', $expediente_pre_seleccionado);
    $movimientosStmt->execute();
    $movimientos = $movimientosStmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.0/font/bootstrap-icons.css">
    
    <!-- Quill Editor -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/KaTeX/0.7.1/katex.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/9.12.0/styles/monokai-sublime.min.css" />
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    
    <style>
        body > #standalone-container {
            margin: 20px auto;
            max-width: 100%;
        }
        
        #editor-container {
            height: 500px;
        }

        .ql-picker.ql-size .ql-picker-label::before,
        .ql-picker.ql-size .ql-picker-item::before {
            content: attr(data-value) !important;
        }

        /*for font-family*/
        .ql-snow .ql-picker.ql-font .ql-picker-label[data-value]::before,
        .ql-snow .ql-picker.ql-font .ql-picker-item[data-value]::before {
            content: attr(data-value) !important;
        }

        .ql-snow .ql-picker.ql-font {
            width: 150px !important;
            white-space: nowrap;
        }

        .ql-container .ql-editor {
            font-size: 16px !important;
        }

        .ql-container .ql-editor p {
            font-size: 16px !important;
        }

        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
    </style>
</head>
<body class="min-vh-100">
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-file-alt me-2"></i>
                    Nuevo Documento con Editor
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

                            <form method="POST" action="" id="documentoForm" enctype="multipart/form-data">
                                <!-- Selección de Expediente -->
                                <div class="mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-folder me-2"></i>Expediente
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="expediente_id" class="form-label">Expediente *</label>
                                                    <select class="form-select" id="expediente_id" name="expediente_id" required>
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
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="movimiento_id" class="form-label">Vincular a Movimiento (opcional)</label>
                                                    <select class="form-select" id="movimiento_id" name="movimiento_id">
                                                        <option value="">Sin vincular a movimiento</option>
                                                        <?php foreach ($movimientos as $movimiento): ?>
                                                        <option value="<?php echo $movimiento['id']; ?>" 
                                                            <?php echo (isset($_POST['movimiento_id']) && $_POST['movimiento_id'] == $movimiento['id']) ? 'selected' : ''; ?>>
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
                                </div>

                                <!-- Información del Documento -->
                                <div class="mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-file-alt me-2"></i>Información del Documento
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="nombre_documento" class="form-label">Nombre del Documento *</label>
                                                    <input type="text" class="form-control" id="nombre_documento" name="nombre_documento" 
                                                           value="<?php echo isset($_POST['nombre_documento']) ? $_POST['nombre_documento'] : ''; ?>" 
                                                           placeholder="Ej: Escrito de demanda, Recurso de apelación..." required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="descripcion" class="form-label">Descripción (opcional)</label>
                                                    <textarea class="form-control" id="descripcion" name="descripcion" rows="1" 
                                                              placeholder="Breve descripción del documento..."><?php echo isset($_POST['descripcion']) ? $_POST['descripcion'] : ''; ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Plantillas -->
                                <div class="mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-layer-group me-2"></i>Plantillas
                                        </h5>
                                    </div>
                                    <div class="card-body">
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
                                </div>

                                <!-- Editor de Texto -->
                                <div class="mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-edit me-2"></i>Editor de Texto
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Contenido del Documento *</label>
                                            <div id="standalone-container">
                                                <input type="hidden" name="contenido_editor" id="contenido_editor">
                                                <input type="hidden" name="contenido_texto" id="contenido_texto">
                                                <div id="editor-container"></div>
                                            </div>
                                            <div class="form-text">
                                                Utilice el editor para crear documentos con formato avanzado. Puede cambiar fuentes, tamaños, colores y más.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Subida de Archivo (alternativa) -->
                                <div class="mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-file-upload me-2"></i>O Subir Archivo (alternativa)
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="archivo" class="form-label">Seleccionar Archivo</label>
                                            <input type="file" class="form-control" id="archivo" name="archivo" 
                                                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif">
                                            <div class="form-text">
                                                Formatos aceptados: PDF, Word (doc, docx), JPG, PNG, GIF. Tamaño máximo: 10MB
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="documentos.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">Guardar Documento</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/KaTeX/0.7.1/katex.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/9.12.0/highlight.min.js"></script>
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>

<script>
// Configuración del editor Quill (igual que en editorplantilla.php)
const fontSizeArr = ['14px','16px','20px','24px','32px','42px','54px','68px','84px','98px'];
const fontFamilyArr = ["Times New Roman", "Arial"];
const LHArr = ['1', '1.5', '2', '2.5', '3'];

// Registrar componentes personalizados
var Size = Quill.import('attributors/style/size');
Size.whitelist = fontSizeArr;
Quill.register(Size, true);

let fonts = Quill.import("attributors/style/font");
fonts.whitelist = fontFamilyArr;
Quill.register(fonts, true);

// Registrar lineHeight personalizado
const Parchment = Quill.import('parchment');
const LineHeightStyle = new Parchment.Attributor.Style('lineHeight', 'line-height', {
    scope: Parchment.Scope.BLOCK,
    whitelist: LHArr,
});
Quill.register(LineHeightStyle, true);

// Configuración de toolbar completa
var toolbarOptions = [
  ['undo', 'redo'],
  [{ 'font': fontFamilyArr }],
  [{ 'size': fontSizeArr }],
  ['bold', 'italic', 'underline', 'strike'],
  [{ 'color': [] }, { 'background': [] }],
  [{ 'align': [] }],
  [{ 'list': 'ordered'}, { 'list': 'bullet' }],
  [{ 'indent': '-1'}, { 'indent': '+1' }],
  [{ 'direction': 'rtl' }],
  [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
  [{ 'script': 'sub'}, { 'script': 'super' }],
  [{ 'lineHeight': LHArr }],
  ['clean']
];

var quill = new Quill('#editor-container', {
  modules: {
    toolbar: toolbarOptions,
    history: {
      delay: 1000,
      maxStack: 100,
      userOnly: true
    }
  },
  theme: 'snow',
  placeholder: 'Escriba el contenido del documento aquí...'
});

// Manejar el envío del formulario
document.querySelector('form').onsubmit = function() {
  var contenidoEditor = document.querySelector('input[name=contenido_editor]');
  var contenidoTexto = document.querySelector('input[name=contenido_texto]');
  
  // Guardar contenido HTML en contenido_editor
  contenidoEditor.value = quill.root.innerHTML;
  
  // Guardar contenido de texto plano (sin HTML) en contenido_texto para búsquedas
  contenidoTexto.value = quill.getText();
  
  // Validar que haya contenido o archivo
  var archivo = document.querySelector('input[name=archivo]').files[0];
  if (!contenidoEditor.value && !archivo) {
      alert('Debe ingresar contenido en el editor o seleccionar un archivo.');
      return false;
  }
  
  return true;
};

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
                // Opcional: llenar automáticamente el nombre del documento
                if (response.nombre && !$('#nombre_documento').val()) {
                    $('#nombre_documento').val(response.nombre);
                }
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

// Trigger change si hay expediente pre-seleccionado
<?php if ($expediente_pre_seleccionado): ?>
$('#expediente_id').trigger('change');
<?php endif; ?>
</script>

<?php include('includes/footer.php'); ?>