<?php
// includes/layout.php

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

<div class="dashboard-oscuro">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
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
                                Dashboard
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
                        <li class="nav-item">
                            <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'active' : ''; ?>" href="usuarios.php">
                                <i class="fas fa-user-cog me-2"></i>
                                Usuarios
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link nav-link-oscuro <?php echo basename($_SERVER['PHP_SELF']) == 'reportes.php' ? 'active' : ''; ?>" href="reportes.php">
                                <i class="fas fa-chart-pie me-2"></i>
                                Reportes
                            </a>
                        </li>
                    </ul>

                    <!-- Progreso del Mes -->
                    <div class="mt-5 p-3">
                        <h6 class="text-white mb-3">Progreso del Mes</h6>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small class="text-muted-oscuro">Expedientes</small>
                                <small class="text-muted-oscuro">75%</small>
                            </div>
                            <div class="progress progress-oscuro">
                                <div class="progress-bar progress-bar-oscuro" style="width: 75%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small class="text-muted-oscuro">Turnos</small>
                                <small class="text-muted-oscuro"><?php echo $stats_sidebar['turnos_hoy']; ?> hoy</small>
                            </div>
                            <div class="progress progress-oscuro">
                                <div class="progress-bar progress-bar-oscuro" style="width: <?php echo min($stats_sidebar['turnos_hoy'] * 10, 100); ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-4 py-4">
                <!-- Header común para todas las páginas -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="text-white-oscuro mb-1"><?php echo $page_title ?? 'Panel de Control'; ?></h2>
                        <p class="text-muted-oscuro mb-0">
                            Estudio Jurídico Andrade & Asociados
                            <span class="badge bg-<?php echo isAdmin() ? 'danger' : 'info'; ?> ms-2">
                                <?php echo isAdmin() ? 'Administrador' : 'Secretario'; ?>
                            </span>
                        </p>
                    </div>
                    <div class="text-muted-oscuro">
                        <i class="fas fa-calendar me-2"></i>
                        <?php echo date('d F Y'); ?>
                    </div>
                </div>

                <!-- Aquí va el contenido específico de cada página -->
                <?php echo $page_content; ?>
            </main>
        </div>
    </div>
</div>