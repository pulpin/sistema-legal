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

$query = "SELECT d.*, e.numero_expediente, e.caratula, c.nombre as cliente_nombre,
          m.tipo_movimiento, m.descripcion as movimiento_descripcion
          FROM documentos d 
          LEFT JOIN expedientes e ON d.expediente_id = e.id 
          LEFT JOIN clientes c ON e.cliente_id = c.id 
          LEFT JOIN movimientos m ON d.movimiento_id = m.id 
          WHERE d.id = :id AND d.tipo_contenido = 'texto'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

$documento = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$documento) {
    $_SESSION['error'] = "Documento no encontrado";
    header("Location: documentos.php");
    exit();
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
                    <i class="fas fa-file-alt me-2"></i>
                    Ver Documento de Texto
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="editar_documento_texto.php?id=<?php echo $documento['id']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-edit me-1"></i>
                            Editar
                        </a>
                        <a href="descargar_documento_texto.php?id=<?php echo $documento['id']; ?>" class="btn btn-outline-success">
                            <i class="fas fa-download me-1"></i>
                            Descargar
                        </a>
                        <a href="documentos.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>
                            Volver
                        </a>
                    </div>
                </div>
            </div>

            <!-- Información del Documento -->
            <div class="row mb-4">
                <div class="col-lg-9">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="card-title mb-0"><?php echo $documento['nombre_archivo']; ?></h5>
                        </div>
                        <div class="card-body">
                            <!-- Contenido del documento -->
                            <div class="document-content p-4 border rounded bg-white">
                                <?php 
                                if (!empty($documento['contenido_editor'])) {
                                    echo $documento['contenido_editor'];
                                } else {
                                    echo "<p class='text-muted text-center py-5'>No hay contenido disponible para mostrar.</p>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3">
                    <!-- Metadatos del documento -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Información</h6>
                        </div>
                        <div class="card-body">
                            <dl class="row small">
                                <dt class="col-sm-5">Expediente:</dt>
                                <dd class="col-sm-7">
                                    <a href="expediente_detalle.php?id=<?php echo $documento['expediente_id']; ?>" class="text-decoration-none">
                                        <?php echo $documento['numero_expediente']; ?>
                                    </a>
                                </dd>
                                
                                <dt class="col-sm-5">Cliente:</dt>
                                <dd class="col-sm-7"><?php echo $documento['cliente_nombre']; ?></dd>
                                
                                <dt class="col-sm-5">Carátula:</dt>
                                <dd class="col-sm-7"><?php echo $documento['caratula']; ?></dd>
                                
                                <?php if ($documento['movimiento_id']): ?>
                                <dt class="col-sm-5">Movimiento:</dt>
                                <dd class="col-sm-7">
                                    <strong><?php echo $documento['tipo_movimiento']; ?></strong><br>
                                    <small class="text-muted"><?php echo $documento['movimiento_descripcion']; ?></small>
                                </dd>
                                <?php endif; ?>
                                
                                <dt class="col-sm-5">Tipo:</dt>
                                <dd class="col-sm-7">
                                    <span class="badge bg-success">Documento de Texto</span>
                                </dd>
                                
                                <dt class="col-sm-5">Creado:</dt>
                                <dd class="col-sm-7"><?php echo formatDate($documento['fecha_creacion']); ?></dd>
                                
                                <?php if (!empty($documento['descripcion'])): ?>
                                <dt class="col-sm-5">Descripción:</dt>
                                <dd class="col-sm-7"><?php echo $documento['descripcion']; ?></dd>
                                <?php endif; ?>
                            </dl>
                        </div>
                    </div>
                    
                    <!-- Acciones rápidas -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-cog me-2"></i>Acciones</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="editar_documento_texto.php?id=<?php echo $documento['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit me-1"></i> Editar Documento
                                </a>
                                <a href="descargar_documento_texto.php?id=<?php echo $documento['id']; ?>" class="btn btn-success btn-sm">
                                    <i class="fas fa-download me-1"></i> Descargar HTML
                                </a>
                                <a href="documentos.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-arrow-left me-1"></i> Volver a Lista
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
.document-content {
    min-height: 600px;
    font-family: Arial, sans-serif;
    line-height: 1.6;
}

.document-content h1, 
.document-content h2, 
.document-content h3, 
.document-content h4, 
.document-content h5, 
.document-content h6 {
    margin-top: 1.5em;
    margin-bottom: 0.5em;
}

.document-content p {
    margin-bottom: 1em;
}

.document-content ul, 
.document-content ol {
    margin-bottom: 1em;
    padding-left: 2em;
}

.document-content table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 1em;
}

.document-content table, 
.document-content th, 
.document-content td {
    border: 1px solid #ddd;
    padding: 8px;
}

.document-content th {
    background-color: #f8f9fa;
}
</style>

<?php include('includes/footer.php'); ?>