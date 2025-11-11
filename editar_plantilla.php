<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

$errors = [];
$success = '';

// Obtener ID de la plantilla a editar
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header("Location: gestion_plantillas.php");
    exit();
}

// Obtener datos de la plantilla
$query = "SELECT * FROM plantillas_documentos WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$plantilla = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$plantilla) {
    $_SESSION['error'] = "Plantilla no encontrada";
    header("Location: gestion_plantillas.php");
    exit();
}

// Procesar formulario de edición
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_plantilla'])) {
    $nombre = sanitizeInput($_POST['nombre']);
    $contenido = $_POST['contenido_editor'];
    $activo = isset($_POST['activo']) ? 1 : 0;

    if (empty($nombre)) {
        $errors[] = "El nombre de la plantilla es obligatorio";
    }

    if (empty($contenido)) {
        $errors[] = "El contenido de la plantilla no puede estar vacío";
    }

    if (empty($errors)) {
        try {
            $query = "UPDATE plantillas_documentos 
                     SET nombre = :nombre, contenido = :contenido, activo = :activo, fecha_modificacion = NOW() 
                     WHERE id = :id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':contenido', $contenido);
            $stmt->bindParam(':activo', $activo);
            $stmt->bindParam(':id', $id);

            if ($stmt->execute()) {
                $success = "Plantilla actualizada exitosamente";
                // Actualizar datos locales
                $plantilla['nombre'] = $nombre;
                $plantilla['contenido'] = $contenido;
                $plantilla['activo'] = $activo;
            } else {
                $errors[] = "Error al actualizar la plantilla";
            }
        } catch (PDOException $e) {
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
    }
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
                    <i class="fas fa-edit me-2"></i>
                    Editar Plantilla
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="gestion_plantillas.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Gestión
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-edit me-2"></i>
                                Editar Plantilla: <?php echo $plantilla['nombre']; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" id="plantillaForm">
                                <input type="hidden" name="editar_plantilla" value="1">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="nombre" class="form-label">Nombre de la Plantilla *</label>
                                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                                   value="<?php echo htmlspecialchars($plantilla['nombre']); ?>" 
                                                   placeholder="Ej: Modelo de Demanda, Escrito de Apelación..." required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Estado</label>
                                            <div class="form-check form-switch mt-2">
                                                <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1" 
                                                       <?php echo $plantilla['activo'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="activo">
                                                    Plantilla activa
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Contenido de la Plantilla *</label>
                                    <input type="hidden" name="contenido_editor" id="contenido_editor" value="<?php echo htmlspecialchars($plantilla['contenido']); ?>">
                                    <div id="standalone-container">
                                        <div id="editor-container"><?php echo $plantilla['contenido']; ?></div>
                                    </div>
                                    <div class="form-text">
                                        Utilice el editor para modificar la plantilla con formato avanzado.
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="gestion_plantillas.php" class="btn btn-secondary me-md-2">Cancelar</a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>
                                        Actualizar Plantilla
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Información de la plantilla -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                Información de la Plantilla
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <strong>Fecha de creación:</strong><br>
                                    <?php echo date('d/m/Y H:i', strtotime($plantilla['fecha_creacion'])); ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Última actualización:</strong><br>
                                    <?php echo $plantilla['fecha_modificacion'] ? date('d/m/Y H:i', strtotime($plantilla['fecha_modificacion'])) : 'No actualizada'; ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Estado actual:</strong><br>
                                    <?php if ($plantilla['activo']): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactiva</span>
                                    <?php endif; ?>
                                </div>
                            </div>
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
// Configuración del editor Quill (igual que en gestion_plantillas.php)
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
  theme: 'snow'
});

// Manejar el envío del formulario
document.querySelector('#plantillaForm').onsubmit = function() {
  var contenidoEditor = document.querySelector('input[name=contenido_editor]');
  
  // Guardar contenido HTML en contenido_editor
  contenidoEditor.value = quill.root.innerHTML;
  
  // Validar que haya contenido
  if (!contenidoEditor.value.trim()) {
      alert('El contenido de la plantilla no puede estar vacío.');
      return false;
  }
  
  return true;
};
</script>

<?php include('includes/footer.php'); ?>