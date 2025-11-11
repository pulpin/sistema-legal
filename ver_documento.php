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
          WHERE d.id = :id";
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
                    Ver Documento
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="editar_documento_texto.php?id=<?php echo $documento['id']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-edit me-1"></i>
                            Editar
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
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0"><?php echo $documento['nombre_archivo']; ?></h5>
                        </div>
                        <div class="card-body">
                            <!-- Contenido del documento -->
                            <div class="document-content border rounded p-4 bg-light">
                                <?php 
                                if ($documento['tipo_contenido'] == 'texto' && !empty($documento['contenido_texto'])) {
                                    echo $documento['contenido_texto'];
                                } else {
                                    echo "<p class='text-muted'>No hay contenido disponible para mostrar.</p>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <!-- Metadatos del documento -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Información</h6>
                        </div>
                        <div class="card-body">
                            <dl class="row">
                                <dt class="col-sm-4">Expediente:</dt>
                                <dd class="col-sm-8">
                                    <a href="expediente_detalle.php?id=<?php echo $documento['expediente_id']; ?>">
                                        <?php echo $documento['numero_expediente']; ?>
                                    </a>
                                </dd>
                                
                                <dt class="col-sm-4">Cliente:</dt>
                                <dd class="col-sm-8"><?php echo $documento['cliente_nombre']; ?></dd>
                                
                                <dt class="col-sm-4">Carátula:</dt>
                                <dd class="col-sm-8"><?php echo $documento['caratula']; ?></dd>
                                
                                <?php if ($documento['movimiento_id']): ?>
                                <dt class="col-sm-4">Movimiento:</dt>
                                <dd class="col-sm-8">
                                    <strong><?php echo $documento['tipo_movimiento']; ?></strong><br>
                                    <small class="text-muted"><?php echo $documento['movimiento_descripcion']; ?></small>
                                </dd>
                                <?php endif; ?>
                                
                                <dt class="col-sm-4">Tipo:</dt>
                                <dd class="col-sm-8">
                                    <span class="badge bg-success">Documento de Texto</span>
                                </dd>
                                
                                <dt class="col-sm-4">Creado:</dt>
                                <dd class="col-sm-8"><?php echo formatDate($documento['fecha_creacion']); ?></dd>
                                
                                <?php if (!empty($documento['descripcion'])): ?>
                                <dt class="col-sm-4">Descripción:</dt>
                                <dd class="col-sm-8"><?php echo $documento['descripcion']; ?></dd>
                                <?php endif; ?>
                            </dl>
                        </div>
                    </div>
                    
                    <!-- Acciones -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-cog me-2"></i>Acciones</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="editar_documento_texto.php?id=<?php echo $documento['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-edit me-1"></i> Editar Documento
                                </a>
                                <a href="documentos.php" class="btn btn-outline-secondary">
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
    min-height: 400px;
    font-family: Arial, sans-serif;
    line-height: 1.6;
}
</style>

<?php include('includes/footer.php'); ?>