<?php
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['agregar_horario'])) {
        $dia_semana = $_POST['dia_semana'];
        $hora_inicio = $_POST['hora_inicio'];
        $hora_fin = $_POST['hora_fin'];
        $duracion_turno = $_POST['duracion_turno'];
        
        $query = "INSERT INTO disponibilidad_abogados (dia_semana, hora_inicio, hora_fin, duracion_turno) 
                  VALUES (:dia_semana, :hora_inicio, :hora_fin, :duracion_turno)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':dia_semana', $dia_semana);
        $stmt->bindParam(':hora_inicio', $hora_inicio);
        $stmt->bindParam(':hora_fin', $hora_fin);
        $stmt->bindParam(':duracion_turno', $duracion_turno);
        $stmt->execute();
        
        $_SESSION['success'] = 'Horario agregado correctamente';
    }
    
    if (isset($_POST['eliminar_horario'])) {
        $id = $_POST['id'];
        $query = "DELETE FROM disponibilidad_abogados WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $_SESSION['success'] = 'Horario eliminado correctamente';
    }
    
    if (isset($_POST['toggle_estado'])) {
        $id = $_POST['id'];
        $query = "UPDATE disponibilidad_abogados SET activo = NOT activo WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $_SESSION['success'] = 'Estado actualizado correctamente';
    }
    
    header('Location: disponibilidad.php');
    exit();
}

// Obtener horarios configurados
$query = "SELECT * FROM disponibilidad_abogados ORDER BY dia_semana, hora_inicio";
$horarios = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

$dias_semana = [
    1 => 'Lunes',
    2 => 'Martes', 
    3 => 'Miércoles',
    4 => 'Jueves',
    5 => 'Viernes',
    6 => 'Sábado',
    7 => 'Domingo'
];
?>

<div class="container-fluid">
    <div class="row">
        <?php include('includes/sidebar.php'); ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Gestión de Disponibilidad
                </h1>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Agregar Horario de Atención</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="dia_semana" class="form-label">Día de la Semana</label>
                                    <select class="form-select" id="dia_semana" name="dia_semana" required>
                                        <option value="">Seleccionar día</option>
                                        <?php foreach ($dias_semana as $key => $dia): ?>
                                            <option value="<?php echo $key; ?>"><?php echo $dia; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="hora_inicio" class="form-label">Hora Inicio</label>
                                        <input type="time" class="form-control" id="hora_inicio" name="hora_inicio" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="hora_fin" class="form-label">Hora Fin</label>
                                        <input type="time" class="form-control" id="hora_fin" name="hora_fin" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="duracion_turno" class="form-label">Duración de Turno (minutos)</label>
                                    <select class="form-select" id="duracion_turno" name="duracion_turno" required>
                                        <option value="30">30 minutos</option>
                                        <option value="45">45 minutos</option>
                                        <option value="60">60 minutos</option>
                                    </select>
                                </div>
                                
                                <button type="submit" name="agregar_horario" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i>Agregar Horario
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Horarios Configurados</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($horarios) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Día</th>
                                                <th>Horario</th>
                                                <th>Duración</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($horarios as $horario): ?>
                                            <tr>
                                                <td><?php echo $dias_semana[$horario['dia_semana']]; ?></td>
                                                <td><?php echo date('H:i', strtotime($horario['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($horario['hora_fin'])); ?></td>
                                                <td><?php echo $horario['duracion_turno']; ?> min</td>
                                                <td>
                                                    <span class="badge bg-<?php echo $horario['activo'] ? 'success' : 'secondary'; ?>">
                                                        <?php echo $horario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="id" value="<?php echo $horario['id']; ?>">
                                                        <button type="submit" name="toggle_estado" class="btn btn-sm btn-<?php echo $horario['activo'] ? 'warning' : 'success'; ?>">
                                                            <i class="fas fa-<?php echo $horario['activo'] ? 'pause' : 'play'; ?>"></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este horario?')">
                                                        <input type="hidden" name="id" value="<?php echo $horario['id']; ?>">
                                                        <button type="submit" name="eliminar_horario" class="btn btn-sm btn-danger">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No hay horarios configurados</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include('includes/footer.php'); ?>