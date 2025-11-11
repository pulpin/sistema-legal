<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php'); // AÑADIR ESTA LÍNEA
include('config/database.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: clientes.php");
    exit();
}

$cliente_id = (int)$_GET['id'];
$database = new Database();
$db = $database->getConnection();

// Obtener información del cliente
$query = "SELECT * FROM clientes WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $cliente_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Cliente no encontrado";
    header("Location: clientes.php");
    exit();
}

$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener expedientes del cliente
$expedientesQuery = "SELECT * FROM expedientes WHERE cliente_id = :cliente_id ORDER BY fecha_creacion DESC";
$expedientesStmt = $db->prepare($expedientesQuery);
$expedientesStmt->bindParam(':cliente_id', $cliente_id);
$expedientesStmt->execute();
$expedientes = $expedientesStmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener turnos del cliente
$turnosQuery = "SELECT t.*, u.nombre as abogado_nombre 
                FROM turnos t 
                LEFT JOIN usuarios u ON t.abogado_id = u.id 
                WHERE t.cliente_id = :cliente_id 
                ORDER BY t.fecha_turno DESC 
                LIMIT 10";
$turnosStmt = $db->prepare($turnosQuery);
$turnosStmt->bindParam(':cliente_id', $cliente_id);
$turnosStmt->execute();
$turnos = $turnosStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include('includes/sidebar.php'); ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-user me-2"></i>
                    Detalle del Cliente
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="editar_cliente.php?id=<?php echo $cliente['id']; ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-edit me-1"></i>
                            Editar
                        </a>
                        <a href="nuevo_expediente.php?cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-folder-plus me-1"></i>
                            Nuevo Expediente
                        </a>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Información del Cliente -->
                <div class="col-md-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Información Personal</h5>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center" 
                                     style="width: 80px; height: 80px;">
                                    <i class="fas fa-user fa-2x text-white"></i>
                                </div>
                                <h4 class="mt-3"><?php echo $cliente['nombre']; ?></h4>
                            </div>

                            <div class="mb-3">
                                <strong><i class="fas fa-id-card me-2 text-muted"></i>DNI:</strong>
                                <span class="float-end"><?php echo $cliente['dni'] ?: 'No especificado'; ?></span>
                            </div>

                            <?php if (!empty($cliente['email'])): ?>
                            <div class="mb-3">
                                <strong><i class="fas fa-envelope me-2 text-muted"></i>Email:</strong>
                                <span class="float-end">
                                    <a href="mailto:<?php echo $cliente['email']; ?>"><?php echo $cliente['email']; ?></a>
                                </span>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($cliente['telefono'])): ?>
                            <div class="mb-3">
                                <strong><i class="fas fa-phone me-2 text-muted"></i>Teléfono:</strong>
                                <span class="float-end">
                                    <a href="tel:<?php echo $cliente['telefono']; ?>"><?php echo $cliente['telefono']; ?></a>
                                </span>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($cliente['fecha_nacimiento'])): ?>
                            <div class="mb-3">
                                <strong><i class="fas fa-birthday-cake me-2 text-muted"></i>Fecha Nacimiento:</strong>
                                <span class="float-end"><?php echo formatDate($cliente['fecha_nacimiento']); ?></span>
                            </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <strong><i class="fas fa-calendar me-2 text-muted"></i>Fecha Registro:</strong>
                                <span class="float-end"><?php echo formatDate($cliente['fecha_creacion']); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Dirección -->
                    <?php if (!empty($cliente['direccion'])): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Dirección</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-0"><?php echo nl2br($cliente['direccion']); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Contenido Principal -->
                <div class="col-md-8">
                    <!-- Observaciones -->
                    <?php if (!empty($cliente['observaciones'])): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Observaciones</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-0"><?php echo nl2br($cliente['observaciones']); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Expedientes del Cliente -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Expedientes</h5>
                            <span class="badge bg-primary"><?php echo count($expedientes); ?></span>
                        </div>
                        <div class="card-body">
                            <?php if (count($expedientes) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>N° Expediente</th>
                                                <th>Carátula</th>
                                                <th>Tipo</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($expedientes as $expediente): ?>
                                            <tr>
                                                <td><?php echo $expediente['numero_expediente']; ?></td>
                                                <td>
                                                    <small><?php echo substr($expediente['caratula'], 0, 50); ?>...</small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo getTipoExpediente($expediente['tipo']); ?></span>
                                                </td>
                                                <td>
                                                    <?php $estado = getEstadoExpediente($expediente['estado']); ?>
                                                    <span class="badge bg-<?php echo $estado['class']; ?>">
                                                        <?php echo $estado['label']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="expediente_detalle.php?id=<?php echo $expediente['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-folder-open fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">No hay expedientes registrados</p>
                                    <a href="nuevo_expediente.php?cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-primary btn-sm mt-2">
                                        Crear Primer Expediente
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Turnos Recientes -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Turnos Recientes</h5>
                            <a href="nuevo_turno.php?cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i> Nuevo Turno
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (count($turnos) > 0): ?>
                                <?php foreach ($turnos as $turno): ?>
                                <div class="border-start border-4 border-<?php 
                                    switch($turno['estado']) {
                                        case 'confirmado': echo 'success'; break;
                                        case 'pendiente': echo 'warning'; break;
                                        case 'realizado': echo 'info'; break;
                                        case 'cancelado': echo 'danger'; break;
                                        default: echo 'secondary';
                                    }
                                ?> ps-3 mb-3">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="mb-1"><?php echo $turno['tipo_consulta']; ?></h6>
                                            <small class="text-muted">
                                                <?php echo formatDateTime($turno['fecha_turno']); ?>
                                                <?php if ($turno['abogado_nombre']): ?>
                                                 - <?php echo $turno['abogado_nombre']; ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                        <div>
                                            <?php $estadoTurno = getEstadoTurno($turno['estado']); ?>
                                            <span class="badge bg-<?php echo $estadoTurno['class']; ?>">
                                                <?php echo $estadoTurno['label']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php if (!empty($turno['motivo_consulta'])): ?>
                                    <p class="mb-0 mt-1 small"><?php echo substr($turno['motivo_consulta'], 0, 100); ?>...</p>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">No hay turnos registrados</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>