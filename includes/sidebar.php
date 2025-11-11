<?php
// includes/sidebar.php

// Obtener estadísticas para el sidebar
$stats_sidebar = [];
$queries_sidebar = [
    'expedientes_activos' => "SELECT COUNT(*) as total FROM expedientes WHERE estado = 'activo'",
    'clientes_activos' => "SELECT COUNT(DISTINCT cliente_id) as total FROM expedientes WHERE estado = 'activo'",
    'turnos_hoy' => "SELECT COUNT(*) as total FROM turnos WHERE DATE(fecha_turno) = CURDATE() AND estado IN ('pendiente', 'confirmado')",
    'audiencias_semana' => "SELECT COUNT(*) as total FROM audiencias WHERE fecha_audiencia BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)"
];

// Solo administradores ven información financiera en el sidebar
if (isAdmin()) {
    $queries_sidebar['pagos_mes'] = "SELECT COALESCE(SUM(monto),0) as total FROM pagos WHERE MONTH(fecha_pago) = MONTH(CURDATE()) AND YEAR(fecha_pago) = YEAR(CURDATE())";
}

foreach ($queries_sidebar as $key => $query) {
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats_sidebar[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}
?>

<nav class="col-md-3 col-lg-2 sidebar-oscuro d-md-block sidebar collapse">
    <div class="position-sticky pt-4">
        <div class="text-center mb-4">
            <h4 class="text-white mb-1">
                <i class="fas fa-balance-scale-right me-2"></i>
                Andrade & Asociados
            </h4>
            <small class="text-muted-oscuro">Estudio Jurídico</small>
            <div class="mt-2">
                <small class="text-muted-oscuro">Av. Jujuy 345, depto 6</small><br>
                <small class="text-muted-oscuro">Planta Alta - Río Gallegos</small>
            </div>
            <div class="mt-2">
                <span class="badge bg-<?php echo isAdmin() ? 'danger' : 'info'; ?> role-badge">
                    <?php echo isAdmin() ? 'Administrador' : 'Secretario'; ?>
                </span>
            </div>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-chart-line me-2"></i>
                    Panel
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'expedientes.php' ? 'active' : ''; ?>" href="expedientes.php">
                    <i class="fas fa-folder me-2"></i>
                    Expedientes
                    <span class="badge bg-primary float-end"><?php echo $stats_sidebar['expedientes_activos']; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'active' : ''; ?>" href="clientes.php">
                    <i class="fas fa-users me-2"></i>
                    Clientes
                    <span class="badge bg-success float-end"><?php echo $stats_sidebar['clientes_activos']; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'turnos.php' ? 'active' : ''; ?>" href="turnos.php">
                    <i class="fas fa-calendar-day me-2"></i>
                    Turnos
                    <span class="badge bg-warning float-end"><?php echo $stats_sidebar['turnos_hoy']; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'disponibilidad.php' ? 'active' : ''; ?>" href="disponibilidad.php">
                    <i class="fas fa-clock me-2"></i>
                    Disponibilidad
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'audiencias.php' ? 'active' : ''; ?>" href="audiencias.php">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Audiencias
                    <span class="badge bg-info float-end"><?php echo $stats_sidebar['audiencias_semana']; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'documentos.php' ? 'active' : ''; ?>" href="documentos.php">
                    <i class="fas fa-file-pdf me-2"></i>
                    Documentos
                </a>
            </li>
            <?php if (isAdmin()): ?>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'pagos.php' ? 'active' : ''; ?>" href="pagos.php">
                    <i class="fas fa-chart-bar me-2"></i>
                    Finanzas
                    <?php if (isset($stats_sidebar['pagos_mes'])): ?>
                    <span class="badge bg-success float-end">$<?php echo number_format($stats_sidebar['pagos_mes'], 0, ',', '.'); ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php if (isAdmin()): ?>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'active' : ''; ?>" href="usuarios.php">
                    <i class="fas fa-user-cog me-2"></i>
                    Usuarios
                </a>
            </li>
              <?php endif; ?>
                        <!-- En el sidebar, después del último elemento del menú, antes de la sección de cerrar sesión -->
          
            <?php endif; ?>
              <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'mi_perfil.php' ? 'active' : ''; ?>" href="mi_perfil.php">
                    <i class="fas fa-user-edit me-2"></i>
                    Mi Perfil
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'reportes.php' ? 'active' : ''; ?>" href="reportes.php">
                    <i class="fas fa-chart-pie me-2"></i>
                    Reportes
                </a>
            </li>
        </ul>

      

        <!-- Información del usuario y cerrar sesión -->
        <div class="mt-auto p-3 border-top border-secondary">
            <div class="d-flex align-items-center mb-3">
                <div class="flex-shrink-0">
                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="fas fa-user text-white"></i>
                    </div>
                </div>
                <div class="flex-grow-1 ms-3">
                    <div class="text-white small fw-bold"><?php echo $_SESSION['user_name']; ?></div>
                    <div class="text-muted-oscuro small"><?php echo $_SESSION['user_email']; ?></div>
                </div>
            </div>
            <a href="logout.php" class="btn btn-outline-danger btn-sm w-100">
                <i class="fas fa-sign-out-alt me-2"></i>
                Cerrar Sesión
            </a>
        </div>
    </div>
</nav>