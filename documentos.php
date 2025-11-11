<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

// Búsqueda y filtros
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$tipo = isset($_GET['tipo']) ? sanitizeInput($_GET['tipo']) : '';
$tipo_contenido = isset($_GET['tipo_contenido']) ? sanitizeInput($_GET['tipo_contenido']) : '';
$expediente_id = isset($_GET['expediente_id']) ? (int)$_GET['expediente_id'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construir consulta con filtros
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(d.nombre_archivo LIKE :search OR e.numero_expediente LIKE :search OR e.caratula LIKE :search OR c.nombre LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($tipo)) {
    $whereConditions[] = "d.tipo_archivo = :tipo";
    $params[':tipo'] = $tipo;
}

if (!empty($tipo_contenido)) {
    $whereConditions[] = "d.tipo_contenido = :tipo_contenido";
    $params[':tipo_contenido'] = $tipo_contenido;
}

if (!empty($expediente_id)) {
    $whereConditions[] = "d.expediente_id = :expediente_id";
    $params[':expediente_id'] = $expediente_id;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Obtener total de documentos para paginación
$countQuery = "SELECT COUNT(*) as total 
               FROM documentos d 
               LEFT JOIN expedientes e ON d.expediente_id = e.id 
               LEFT JOIN clientes c ON e.cliente_id = c.id 
               $whereClause";
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalDocumentos = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalDocumentos / $limit);

// Obtener documentos
$query = "SELECT d.*, e.numero_expediente, e.caratula, c.nombre as cliente_nombre,
          m.tipo_movimiento, m.descripcion as movimiento_descripcion
          FROM documentos d 
          LEFT JOIN expedientes e ON d.expediente_id = e.id 
          LEFT JOIN clientes c ON e.cliente_id = c.id 
          LEFT JOIN movimientos m ON d.movimiento_id = m.id 
          $whereClause 
          ORDER BY d.fecha_creacion DESC 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener expedientes para filtro
$expedientesQuery = "SELECT id, numero_expediente, caratula FROM expedientes WHERE estado = 'activo' ORDER BY numero_expediente";
$expedientes = $db->query($expedientesQuery)->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$statsQuery = "SELECT 
               COUNT(*) as total,
               SUM(CASE WHEN tipo_contenido = 'archivo' THEN 1 ELSE 0 END) as archivos,
               SUM(CASE WHEN tipo_contenido = 'texto' THEN 1 ELSE 0 END) as textos,
               SUM(CASE WHEN tipo_archivo = 'pdf' THEN 1 ELSE 0 END) as pdfs,
               SUM(CASE WHEN tipo_archivo IN ('doc', 'docx') THEN 1 ELSE 0 END) as words,
               SUM(CASE WHEN tipo_archivo IN ('jpg', 'jpeg', 'png', 'gif') THEN 1 ELSE 0 END) as imagenes
               FROM documentos";
$stats = $db->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-file-alt me-2"></i>
                    Gestión Documental
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="nuevo_documento.php" class="btn btn-primary">
                            <i class="fas fa-upload me-1"></i>
                            Subir Archivo
                        </a>
                        <a href="nuevo_documento_texto.php" class="btn btn-success">
                            <i class="fas fa-edit me-1"></i>
                            Crear Documento
                        </a>
                        <a href="gestion_plantillas.php" class="btn btn-info">
                            <i class="fas fa-layer-group me-1"></i>
                            Plantillas
                        </a>
                    </div>
                </div>
            </div>

            <!-- Estadísticas Rápidas -->
            <div class="row mb-4">
                <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Documentos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-file-alt fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Archivos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['archivos']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-file-upload fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Textos</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['textos']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-edit fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
                    <div class="card border-left-danger shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                        PDFs</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pdfs']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-file-pdf fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Word</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['words']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-file-word fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
                    <div class="card border-left-secondary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                        Imágenes</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['imagenes']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-file-image fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtros y Búsqueda -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Buscar por nombre, expediente, cliente..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="tipo">
                                <option value="">Todos los formatos</option>
                                <option value="pdf" <?php echo $tipo == 'pdf' ? 'selected' : ''; ?>>PDF</option>
                                <option value="doc" <?php echo $tipo == 'doc' ? 'selected' : ''; ?>>Word (.doc)</option>
                                <option value="docx" <?php echo $tipo == 'docx' ? 'selected' : ''; ?>>Word (.docx)</option>
                                <option value="jpg" <?php echo $tipo == 'jpg' ? 'selected' : ''; ?>>JPG</option>
                                <option value="png" <?php echo $tipo == 'png' ? 'selected' : ''; ?>>PNG</option>
                                <option value="html" <?php echo $tipo == 'html' ? 'selected' : ''; ?>>HTML</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="tipo_contenido">
                                <option value="">Todos los tipos</option>
                                <option value="archivo" <?php echo $tipo_contenido == 'archivo' ? 'selected' : ''; ?>>Archivos</option>
                                <option value="texto" <?php echo $tipo_contenido == 'texto' ? 'selected' : ''; ?>>Documentos de texto</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="expediente_id">
                                <option value="">Todos los expedientes</option>
                                <?php foreach ($expedientes as $exp): ?>
                                <option value="<?php echo $exp['id']; ?>" <?php echo $expediente_id == $exp['id'] ? 'selected' : ''; ?>>
                                    <?php echo $exp['numero_expediente']; ?> - <?php echo substr($exp['caratula'], 0, 50); ?>...
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-outline-primary w-100" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <div class="col-md-1">
                            <a href="documentos.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">
                                <?php echo $totalDocumentos; ?> documento(s) encontrado(s)
                                <?php if (!empty($search) || !empty($tipo) || !empty($tipo_contenido) || !empty($expediente_id)): ?>
                                    <a href="documentos.php" class="ms-2 small">[Limpiar filtros]</a>
                                <?php endif; ?>
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Lista de Documentos -->
            <div class="card">
                <div class="card-body">
                    <?php if (count($documentos) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Documento</th>
                                        <th>Expediente</th>
                                        <th>Cliente</th>
                                        <th>Tipo</th>
                                        <th>Movimiento</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($documentos as $doc): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if ($doc['tipo_contenido'] == 'texto'): ?>
                                                    <i class="fas fa-file-alt text-primary fa-lg me-3"></i>
                                                    <div>
                                                        <div class="fw-bold"><?php echo $doc['nombre_archivo']; ?></div>
                                                        <small class="text-muted">
                                                            Documento de texto • 
                                                            <?php 
                                                            if (!empty($doc['contenido_editor'])) {
                                                                echo number_format(strlen($doc['contenido_editor']) / 1024, 2) . ' KB';
                                                            } else {
                                                                echo '0.00 KB';
                                                            }
                                                            ?>
                                                        </small>
                                                        <?php if (!empty($doc['descripcion'])): ?>
                                                            <br>
                                                            <small class="text-muted"><?php echo substr($doc['descripcion'], 0, 50); ?>...</small>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <?php
                                                    $icono = 'fa-file';
                                                    $color = 'secondary';
                                                    switch($doc['tipo_archivo']) {
                                                        case 'pdf': $icono = 'fa-file-pdf'; $color = 'danger'; break;
                                                        case 'doc': case 'docx': $icono = 'fa-file-word'; $color = 'primary'; break;
                                                        case 'jpg': case 'jpeg': case 'png': case 'gif': $icono = 'fa-file-image'; $color = 'success'; break;
                                                        case 'html': $icono = 'fa-file-code'; $color = 'warning'; break;
                                                    }
                                                    ?>
                                                    <i class="fas <?php echo $icono; ?> text-<?php echo $color; ?> fa-lg me-3"></i>
                                                    <div>
                                                        <div class="fw-bold"><?php echo $doc['nombre_archivo']; ?></div>
                                                        <small class="text-muted">
                                                            <?php echo strtoupper($doc['tipo_archivo']); ?>
                                                            <?php if (file_exists($doc['ruta_archivo'])): ?>
                                                                • <?php echo number_format(filesize($doc['ruta_archivo']) / 1024, 0) . ' KB'; ?>
                                                            <?php else: ?>
                                                                • <span class="text-danger">Archivo no encontrado</span>
                                                            <?php endif; ?>
                                                        </small>
                                                        <?php if (!empty($doc['descripcion'])): ?>
                                                            <br>
                                                            <small class="text-muted"><?php echo substr($doc['descripcion'], 0, 50); ?>...</small>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bold">
                                                <a href="expediente_detalle.php?id=<?php echo $doc['expediente_id']; ?>" class="text-decoration-none">
                                                    <?php echo $doc['numero_expediente']; ?>
                                                </a>
                                            </div>
                                            <small class="text-muted"><?php echo substr($doc['caratula'], 0, 50); ?>...</small>
                                        </td>
                                        <td><?php echo $doc['cliente_nombre']; ?></td>
                                        <td>
                                            <?php if ($doc['tipo_contenido'] == 'texto'): ?>
                                                <span class="badge bg-success">Texto</span>
                                                <br>
                                                <small class="text-muted">Editor</small>
                                            <?php else: ?>
                                                <span class="badge bg-info"><?php echo strtoupper($doc['tipo_archivo']); ?></span>
                                                <br>
                                                <small class="text-muted">Archivo</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($doc['movimiento_id']): ?>
                                                <small class="fw-bold"><?php echo $doc['tipo_movimiento']; ?></small>
                                                <br>
                                                <small class="text-muted"><?php echo substr($doc['movimiento_descripcion'], 0, 30); ?>...</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo formatDate($doc['fecha_creacion']); ?></small>
                                            <br>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($doc['fecha_creacion'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($doc['tipo_contenido'] == 'texto'): ?>
                                                    <!-- Acciones para documentos de texto -->
                                                    <a href="ver_documento_texto.php?id=<?php echo $doc['id']; ?>" 
                                                       class="btn btn-outline-primary" 
                                                       title="Ver documento">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="editar_documento_texto.php?id=<?php echo $doc['id']; ?>" 
                                                       class="btn btn-outline-secondary" 
                                                       title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="descargar_documento_texto.php?id=<?php echo $doc['id']; ?>" 
                                                       class="btn btn-outline-success" 
                                                       title="Descargar como HTML">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <!-- Acciones para archivos -->
                                                    <?php if (file_exists($doc['ruta_archivo'])): ?>
                                                        <a href="<?php echo $doc['ruta_archivo']; ?>" 
                                                           target="_blank" 
                                                           class="btn btn-outline-primary" 
                                                           title="Ver archivo">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="<?php echo $doc['ruta_archivo']; ?>" 
                                                           download="<?php echo $doc['nombre_archivo']; ?>" 
                                                           class="btn btn-outline-success" 
                                                           title="Descargar">
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-outline-secondary" disabled title="Archivo no disponible">
                                                            <i class="fas fa-eye-slash"></i>
                                                        </button>
                                                        <button class="btn btn-outline-secondary" disabled title="Archivo no disponible">
                                                            <i class="fas fa-download"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                
                                                <a href="eliminar_documento.php?id=<?php echo $doc['id']; ?>" 
                                                   class="btn btn-outline-danger btn-delete" 
                                                   title="Eliminar"
                                                   onclick="return confirm('¿Está seguro de eliminar este documento?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginación -->
                        <?php if ($totalPages > 1): ?>
                        <nav aria-label="Paginación">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&tipo=<?php echo $tipo; ?>&tipo_contenido=<?php echo $tipo_contenido; ?>&expediente_id=<?php echo $expediente_id; ?>">
                                        <i class="fas fa-chevron-left"></i> Anterior
                                    </a>
                                </li>
                                <?php endif; ?>

                                <?php 
                                // Mostrar páginas
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                                
                                for ($i = $startPage; $i <= $endPage; $i++): 
                                ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&tipo=<?php echo $tipo; ?>&tipo_contenido=<?php echo $tipo_contenido; ?>&expediente_id=<?php echo $expediente_id; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&tipo=<?php echo $tipo; ?>&tipo_contenido=<?php echo $tipo_contenido; ?>&expediente_id=<?php echo $expediente_id; ?>">
                                        Siguiente <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No se encontraron documentos</h4>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($tipo) || !empty($tipo_contenido) || !empty($expediente_id)): ?>
                                Intenta con otros términos de búsqueda o <a href="documentos.php">limpiar los filtros</a>
                                <?php else: ?>
                                Comienza subiendo tu primer documento o creando un documento de texto
                                <?php endif; ?>
                            </p>
                            <div class="btn-group">
                                <a href="nuevo_documento.php" class="btn btn-primary">
                                    <i class="fas fa-upload me-1"></i>
                                    Subir Archivo
                                </a>
                                <a href="nuevo_documento_texto.php" class="btn btn-success">
                                    <i class="fas fa-edit me-1"></i>
                                    Crear Documento
                                </a>
                                <a href="gestion_plantillas.php" class="btn btn-info">
                                    <i class="fas fa-layer-group me-1"></i>
                                    Ver Plantillas
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
$(document).ready(function() {
    // Confirmación para eliminar documentos
    $('.btn-delete').on('click', function(e) {
        if (!confirm('¿Está seguro de eliminar este documento? Esta acción no se puede deshacer.')) {
            e.preventDefault();
        }
    });

    // Tooltips para botones
    $('[title]').tooltip({
        trigger: 'hover',
        placement: 'top'
    });
});
</script>

<?php include('includes/footer.php'); ?>