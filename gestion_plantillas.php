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

// Obtener plantillas
$plantillasQuery = "SELECT * FROM plantillas_documentos ORDER BY nombre";
$plantillas = $db->query($plantillasQuery)->fetchAll(PDO::FETCH_ASSOC);

// Procesar formulario de nueva plantilla
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_plantilla'])) {
    $nombre = sanitizeInput($_POST['nombre']);
    $contenido = $_POST['contenido_editor']; // Cambiado para usar el editor
    $activo = isset($_POST['activo']) ? 1 : 0;

    if (empty($nombre)) {
        $errors[] = "El nombre de la plantilla es obligatorio";
    }

    if (empty($contenido)) {
        $errors[] = "El contenido de la plantilla no puede estar vacío";
    }

    if (empty($errors)) {
        try {
            $query = "INSERT INTO plantillas_documentos (nombre, contenido, activo) 
                     VALUES (:nombre, :contenido, :activo)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':contenido', $contenido);
            $stmt->bindParam(':activo', $activo);

            if ($stmt->execute()) {
                $success = "Plantilla creada exitosamente";
                header("Location: gestion_plantillas.php");
                exit();
            } else {
                $errors[] = "Error al crear la plantilla";
            }
        } catch (PDOException $e) {
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
    }
}

// Procesar eliminación de plantilla
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    
    try {
        $query = "DELETE FROM plantillas_documentos WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $success = "Plantilla eliminada exitosamente";
        } else {
            $errors[] = "Error al eliminar la plantilla";
        }
    } catch (PDOException $e) {
        $errors[] = "Error de base de datos: " . $e->getMessage();
    }
    
    header("Location: gestion_plantillas.php");
    exit();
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
            height: 400px;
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
                    <i class="fas fa-layer-group me-2"></i>
                    Gestión de Plantillas
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="nuevo_documento_texto.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Crear Documento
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
                <!-- Formulario para nueva plantilla -->
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-plus me-2"></i>
                                Crear Nueva Plantilla
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" id="plantillaForm">
                                <input type="hidden" name="crear_plantilla" value="1">
                                
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre de la Plantilla *</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" 
                                           value="<?php echo isset($_POST['nombre']) ? $_POST['nombre'] : ''; ?>" 
                                           placeholder="Ej: Modelo de Demanda, Escrito de Apelación..." required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Contenido de la Plantilla *</label>
                                    <input type="hidden" name="contenido_editor" id="contenido_editor">
                                    <div id="standalone-container">
                                        <div id="editor-container"></div>
                                    </div>
                                    <div class="form-text">
                                        Utilice el editor para crear plantillas con formato avanzado.
                                    </div>
                                </div>

                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="activo" name="activo" value="1" checked>
                                    <label class="form-check-label" for="activo">Plantilla activa</label>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>
                                        Guardar Plantilla
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Plantillas predefinidas -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-magic me-2"></i>
                                Plantillas Rápidas
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-outline-primary w-100 btn-plantilla-rapida" 
                                            data-nombre="Modelo Demanda"
                                            data-contenido='<h1 style="text-align: center;">DEMANDA JUDICIAL</h1><p style="text-align: right;"><strong>EXPEDIENTE:</strong> [Número]</p><p style="text-align: right;"><strong>MATERIA:</strong> [Materia]</p><p><br></p><p><strong>SEÑOR JUEZ DE [Tribunal]:</strong></p><p>[Nombre del demandante], identificado con [documento], actuando en nombre propio, respetuosamente me presento ante su despacho para interponer demanda en contra de [Nombre del demandado] por los siguientes:</p><p><br></p><p><strong>HECHOS:</strong></p><p>1. [Primer hecho]</p><p>2. [Segundo hecho]</p><p><br></p><p><strong>PETICIONES:</strong></p><p>1. [Primera petición]</p><p>2. [Segunda petición]</p><p><br></p><p style="text-align: center;"><strong>[Lugar y fecha]</strong></p>'>
                                        Modelo Demanda
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-outline-success w-100 btn-plantilla-rapida"
                                            data-nombre="Modelo Apelación"
                                            data-contenido='<h2 style="text-align: center;">ESCRITO DE APELACIÓN</h2><p style="text-align: right;"><strong>EXPEDIENTE:</strong> [Número]</p><p><br></p><p><strong>SEÑOR JUEZ DE [Tribunal]:</strong></p><p>Por medio del presente escrito, [Nombre del apelante] apela la sentencia proferida el [fecha] por los siguientes:</p><p><br></p><p><strong>MOTIVOS DE APELACIÓN:</strong></p><p>1. [Primer motivo]</p><p>2. [Segundo motivo]</p><p><br></p><p><strong>PETICIONES:</strong></p><p>Solicito a su señoría revocar la sentencia apelada y en su lugar [nueva decisión solicitada].</p><p><br></p><p style="text-align: center;"><strong>[Lugar y fecha]</strong></p>'>
                                        Modelo Apelación
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-outline-info w-100 btn-plantilla-rapida"
                                            data-nombre="Modelo Oficio"
                                            data-contenido='<h2 style="text-align: center;">OFICIO JUDICIAL</h2><p style="text-align: right;"><strong>NÚMERO:</strong> [Número oficio]</p><p style="text-align: right;"><strong>FECHA:</strong> [Fecha]</p><p><br></p><p><strong>DESTINATARIO:</strong> [Nombre y cargo]</p><p><strong>ASUNTO:</strong> [Asunto del oficio]</p><p><br></p><p>Por medio del presente oficio, me permito [objetivo del oficio].</p><p><br></p><p>Para tal efecto, solicito [petición específica].</p><p><br></p><p>Agradezco su atención y quedo atento a su respuesta.</p><p><br></p><p style="text-align: center;"><strong>Atentamente,</strong></p><p style="text-align: center;"><strong>[Nombre y cargo]</strong></p>'>
                                        Modelo Oficio
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-outline-warning w-100 btn-plantilla-rapida"
                                            data-nombre="Modelo Contrato"
                                            data-contenido='<h1 style="text-align: center;">CONTRATO DE [Tipo de contrato]</h1><p style="text-align: center;"><strong>NÚMERO:</strong> [Número contrato]</p><p><br></p><p><strong>ENTRE LAS PARTES:</strong></p><p><strong>PRIMERA PARTE:</strong> [Nombre primera parte], identificado con [documento], domiciliado en [dirección].</p><p><strong>SEGUNDA PARTE:</strong> [Nombre segunda parte], identificado con [documento], domiciliado en [dirección].</p><p><br></p><p><strong>CLÁUSULAS:</strong></p><p><strong>PRIMERA.</strong> [Objeto del contrato].</p><p><strong>SEGUNDA.</strong> [Derechos y obligaciones].</p><p><strong>TERCERA.</strong> [Plazo y vigencia].</p><p><strong>CUARTA.</strong> [Forma de pago].</p><p><br></p><p style="text-align: center;"><strong>FIRMADO EN [Lugar] A LOS [Día] DÍAS DEL MES DE [Mes] DEL AÑO [Año]</strong></p>'>
                                        Modelo Contrato
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de plantillas existentes -->
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list me-2"></i>
                                Plantillas Existentes
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($plantillas) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Nombre</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($plantillas as $plantilla): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo $plantilla['nombre']; ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        Creada: <?php echo date('d/m/Y', strtotime($plantilla['fecha_creacion'])); ?>
                                                        <?php if ($plantilla['fecha_actualizacion']): ?>
                                                            <br>Actualizada: <?php echo date('d/m/Y', strtotime($plantilla['fecha_actualizacion'])); ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <?php if ($plantilla['activo']): ?>
                                                        <span class="badge bg-success">Activa</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Inactiva</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="editar_plantilla.php?id=<?php echo $plantilla['id']; ?>" 
                                                           class="btn btn-outline-primary" title="Editar">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="gestion_plantillas.php?eliminar=<?php echo $plantilla['id']; ?>" 
                                                           class="btn btn-outline-danger" 
                                                           title="Eliminar"
                                                           onclick="return confirm('¿Está seguro de eliminar esta plantilla?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-layer-group fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No hay plantillas creadas</h5>
                                    <p class="text-muted">Comience creando su primera plantilla</p>
                                </div>
                            <?php endif; ?>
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
// Configuración del editor Quill (igual que en nuevo_documento_texto.php)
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
  placeholder: 'Escriba el contenido de la plantilla aquí...'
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

// Cargar plantillas rápidas
$('.btn-plantilla-rapida').click(function() {
    var contenido = $(this).data('contenido');
    var nombre = $(this).data('nombre');
    
    if (quill.getText().trim().length > 0 && !confirm('¿Está seguro de cargar esta plantilla rápida? Se perderá el contenido actual.')) {
        return;
    }
    
    $('#nombre').val(nombre);
    quill.root.innerHTML = contenido;
    
    // Scroll al formulario
    $('html, body').animate({
        scrollTop: $('#nombre').offset().top - 100
    }, 500);
    
    alert('Plantilla rápida cargada. Complete los campos entre corchetes [] y ajuste según sus necesidades.');
});
</script>

<?php include('includes/footer.php'); ?>