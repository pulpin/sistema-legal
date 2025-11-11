<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: expedientes.php");
    exit();
}

$expediente_id = (int)$_GET['id'];
$database = new Database();
$db = $database->getConnection();

// Obtener información del expediente
$query = "SELECT e.*, c.nombre as cliente_nombre, c.email as cliente_email, c.telefono as cliente_telefono,
          c.dni as cliente_dni, u.nombre as abogado_nombre
          FROM expedientes e 
          LEFT JOIN clientes c ON e.cliente_id = c.id 
          LEFT JOIN usuarios u ON e.abogado_id = u.id 
          WHERE e.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $expediente_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Expediente no encontrado";
    header("Location: expedientes.php");
    exit();
}

$expediente = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener movimientos del expediente
$movimientosQuery = "SELECT * FROM movimientos 
                     WHERE expediente_id = :expediente_id 
                     ORDER BY fecha_movimiento DESC, fecha_creacion DESC";
$movimientosStmt = $db->prepare($movimientosQuery);
$movimientosStmt->bindParam(':expediente_id', $expediente_id);
$movimientosStmt->execute();
$movimientos = $movimientosStmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener audiencias del expediente
$audienciasQuery = "SELECT * FROM audiencias 
                    WHERE expediente_id = :expediente_id 
                    ORDER BY fecha_audiencia DESC 
                    LIMIT 5";
$audienciasStmt = $db->prepare($audienciasQuery);
$audienciasStmt->bindParam(':expediente_id', $expediente_id);
$audienciasStmt->execute();
$audiencias = $audienciasStmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener documentos del expediente
$documentosQuery = "SELECT * FROM documentos 
                    WHERE expediente_id = :expediente_id 
                    ORDER BY fecha_creacion DESC 
                    LIMIT 5";
$documentosStmt = $db->prepare($documentosQuery);
$documentosStmt->bindParam(':expediente_id', $expediente_id);
$documentosStmt->execute();
$documentos = $documentosStmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener pagos del expediente (solo para administradores)
$pagos = [];
if (isAdmin()) {
    $pagosQuery = "SELECT * FROM pagos 
                   WHERE expediente_id = :expediente_id 
                   ORDER BY fecha_pago DESC 
                   LIMIT 5";
    $pagosStmt = $db->prepare($pagosQuery);
    $pagosStmt->bindParam(':expediente_id', $expediente_id);
    $pagosStmt->execute();
    $pagos = $pagosStmt->fetchAll(PDO::FETCH_ASSOC);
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
                    <i class="fas fa-folder me-2"></i>
                    Detalle del Expediente
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="editar_expediente.php?id=<?php echo $expediente['id']; ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-edit me-1"></i>
                            Editar
                        </a>
                        <a href="nuevo_movimiento.php?expediente_id=<?php echo $expediente['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>
                            Nuevo Movimiento
                        </a>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Información Principal -->
                <div class="col-md-4">
                    <!-- Información del Expediente -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Información del Expediente</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <strong>N° Expediente:</strong>
                                <div class="fw-bold text-primary"><?php echo $expediente['numero_expediente']; ?></div>
                            </div>

                            <div class="mb-3">
                                <strong>Tipo:</strong>
                                <?php $color = getColorByTipo($expediente['tipo']); ?>
                                <span class="badge" style="background-color: <?php echo $color; ?>">
                                    <?php echo getTipoExpediente($expediente['tipo']); ?>
                                </span>
                            </div>

                            <div class="mb-3">
                                <strong>Estado:</strong>
                                <?php $estadoInfo = getEstadoExpediente($expediente['estado']); ?>
                                <span class="badge bg-<?php echo $estadoInfo['class']; ?>">
                                    <?php echo $estadoInfo['label']; ?>
                                </span>
                            </div>

                            <?php if (!empty($expediente['juzgado'])): ?>
                            <div class="mb-3">
                                <strong>Juzgado:</strong>
                                <div><?php echo $expediente['juzgado']; ?></div>
                                <?php if (!empty($expediente['secretaria'])): ?>
                                <small class="text-muted">Secretaría: <?php echo $expediente['secretaria']; ?></small>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($expediente['fecha_inicio'])): ?>
                            <div class="mb-3">
                                <strong>Fecha Inicio:</strong>
                                <div><?php echo formatDate($expediente['fecha_inicio']); ?></div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($expediente['fecha_limite'])): ?>
                            <div class="mb-3">
                                <strong>Fecha Límite:</strong>
                                <div class="<?php echo (strtotime($expediente['fecha_limite']) < time()) ? 'text-danger' : ''; ?>">
                                    <?php echo formatDate($expediente['fecha_limite']); ?>
                                    <?php if (strtotime($expediente['fecha_limite']) < time()): ?>
                                    <i class="fas fa-exclamation-triangle text-warning ms-1" title="Vencido"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($expediente['abogado_nombre'])): ?>
                            <div class="mb-3">
                                <strong>Abogado:</strong>
                                <div><?php echo $expediente['abogado_nombre']; ?></div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($expediente['honorarios'])): ?>
                            <div class="mb-3">
                                <strong>Honorarios:</strong>
                                <div class="fw-bold text-success">$<?php echo number_format($expediente['honorarios'], 2, ',', '.'); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Información del Cliente -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Información del Cliente</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <strong>Cliente:</strong>
                                <div class="fw-bold">
                                    <a href="cliente_detalle.php?id=<?php echo $expediente['cliente_id']; ?>">
                                        <?php echo $expediente['cliente_nombre']; ?>
                                    </a>
                                </div>
                            </div>

                            <?php if (!empty($expediente['cliente_dni'])): ?>
                            <div class="mb-3">
                                <strong>DNI:</strong>
                                <div><?php echo $expediente['cliente_dni']; ?></div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($expediente['cliente_telefono'])): ?>
                            <div class="mb-3">
                                <strong>Teléfono:</strong>
                                <div>
                                    <a href="tel:<?php echo $expediente['cliente_telefono']; ?>">
                                        <?php echo $expediente['cliente_telefono']; ?>
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($expediente['cliente_email'])): ?>
                            <div class="mb-3">
                                <strong>Email:</strong>
                                <div>
                                    <a href="mailto:<?php echo $expediente['cliente_email']; ?>">
                                        <?php echo $expediente['cliente_email']; ?>
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Contenido Principal -->
                <div class="col-md-8">
                    <!-- Carátula y Descripción -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Carátula y Descripción</h5>
                        </div>
                        <div class="card-body">
                            <h6 class="text-primary">Carátula:</h6>
                            <p class="mb-4"><?php echo nl2br($expediente['caratula']); ?></p>

                            <?php if (!empty($expediente['descripcion'])): ?>
                            <h6 class="text-primary">Descripción del Caso:</h6>
                            <p class="mb-0"><?php echo nl2br($expediente['descripcion']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Movimientos -->
                   <!-- Movimientos -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Movimientos</h5>
        <a href="nuevo_movimiento.php?expediente_id=<?php echo $expediente['id']; ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus"></i> Nuevo
        </a>
    </div>
    <div class="card-body">
        <?php if (count($movimientos) > 0): ?>
            <?php foreach ($movimientos as $movimiento): ?>
            <div class="border-start border-3 border-primary ps-3 mb-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center mb-1">
                            <h6 class="mb-0 me-2"><?php echo $movimiento['tipo_movimiento']; ?></h6>
                            <?php if ($movimiento['registrar_en_calendario']): ?>
                            <span class="badge bg-warning" title="Registrado en calendario para recordatorio">
                                <i class="fas fa-calendar-check me-1"></i>
                                Recordatorio: <?php echo formatDate($movimiento['fecha_recordatorio']); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <p class="mb-1"><?php echo nl2br($movimiento['descripcion']); ?></p>
                        <small class="text-muted">
                            <?php echo formatDate($movimiento['fecha_movimiento']); ?>
                        </small>
                    </div>
                    <div class="flex-shrink-0 ms-3">
                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                data-bs-toggle="modal" data-bs-target="#deleteModal" 
                                data-movimiento-id="<?php echo $movimiento['id']; ?>"
                                data-movimiento-tipo="<?php echo htmlspecialchars($movimiento['tipo_movimiento']); ?>">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-3">
                <i class="fas fa-history fa-2x text-muted mb-2"></i>
                <p class="text-muted mb-0">No hay movimientos registrados</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<!-- Modal de Confirmación para Eliminar -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirmar Eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro de que desea eliminar el movimiento: <strong id="movimientoTipo"></strong>?</p>
                <p class="text-danger"><small>Esta acción no se puede deshacer.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <form id="deleteForm" method="POST" action="eliminar_movimiento.php">
                    <input type="hidden" name="movimiento_id" id="movimientoId">
                    <input type="hidden" name="expediente_id" value="<?php echo $expediente['id']; ?>">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-1"></i> Eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
                    <!-- Audiencias Recientes -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Audiencias Recientes</h5>
                            <a href="nueva_audiencia.php?expediente_id=<?php echo $expediente['id']; ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i> Nueva
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (count($audiencias) > 0): ?>
                                <?php foreach ($audiencias as $audiencia): ?>
                                <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                    <div class="flex-shrink-0">
                                        <div class="bg-<?php echo strtotime($audiencia['fecha_audiencia']) < time() ? 'secondary' : 'warning'; ?> rounded p-2 text-center text-white">
                                            <div class="fw-bold"><?php echo date('d', strtotime($audiencia['fecha_audiencia'])); ?></div>
                                            <small><?php echo date('M', strtotime($audiencia['fecha_audiencia'])); ?></small>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1"><?php echo $audiencia['tipo_audiencia']; ?></h6>
                                        <small class="text-muted">
                                            <?php echo formatDateTime($audiencia['fecha_audiencia']); ?>
                                        </small>
                                        <?php if (!empty($audiencia['descripcion'])): ?>
                                        <p class="mb-0 mt-1 small"><?php echo substr($audiencia['descripcion'], 0, 100); ?>...</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <span class="badge bg-<?php echo $audiencia['notificado'] ? 'success' : 'warning'; ?>">
                                            <?php echo $audiencia['notificado'] ? 'Notificado' : 'Pendiente'; ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">No hay audiencias registradas</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Documentos Recientes -->
                    <?php if (count($documentos) > 0): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Documentos Recientes</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($documentos as $documento): ?>
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-file-pdf text-danger me-2"></i>
                                <div class="flex-grow-1">
                                    <div class="fw-bold"><?php echo $documento['nombre_archivo']; ?></div>
                                    <small class="text-muted">
                                        <?php echo formatDate($documento['fecha_creacion']); ?>
                                    </small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Pagos Recientes (Solo Admin) -->
                    <?php if (isAdmin() && count($pagos) > 0): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Pagos Recientes</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($pagos as $pago): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <div class="fw-bold text-success">$<?php echo number_format($pago['monto'], 2, ',', '.'); ?></div>
                                    <small class="text-muted">
                                        <?php echo ucfirst($pago['tipo_pago']); ?> - 
                                        <?php echo formatDate($pago['fecha_pago']); ?>
                                    </small>
                                </div>
                                <span class="badge bg-info"><?php echo ucfirst($pago['metodo_pago']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const deleteModal = document.getElementById('deleteModal');
    
    deleteModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const movimientoId = button.getAttribute('data-movimiento-id');
        const movimientoTipo = button.getAttribute('data-movimiento-tipo');
        
        document.getElementById('movimientoId').value = movimientoId;
        document.getElementById('movimientoTipo').textContent = movimientoTipo;
    });

    // Eliminamos la confirmación adicional en el submit
    // Solo queda la confirmación del modal
});
</script>
<?php include('includes/footer.php'); ?>