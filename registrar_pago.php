<?php
// registrar_pago.php (Versión corregida)
include('includes/auth.php');
include('includes/header.php');
include('includes/functions.php');
include('config/database.php');

redirectIfNotLoggedIn();
checkFinancialAccess();

$database = new Database();
$db = $database->getConnection();

$errors = [];
$success = false;

// Obtener expedientes activos con información de clientes
$expedientesQuery = "
    SELECT e.id, e.numero_expediente, e.caratula, e.honorarios, e.tipo,
           c.id as cliente_id, c.nombre, c.dni,
           u.nombre as abogado_nombre
    FROM expedientes e 
    LEFT JOIN clientes c ON e.cliente_id = c.id 
    LEFT JOIN usuarios u ON e.abogado_id = u.id 
    WHERE e.estado = 'activo' 
    ORDER BY e.numero_expediente
";
$expedientes = $db->query($expedientesQuery)->fetchAll(PDO::FETCH_ASSOC);

// Obtener clientes para pagos sin expediente (consultas)
$clientesQuery = "SELECT id, nombre, dni, telefono FROM clientes ORDER BY nombre";
$clientes = $db->query($clientesQuery)->fetchAll(PDO::FETCH_ASSOC);

// Obtener total pagado por expediente
$pagosPorExpediente = [];
if (!empty($expedientes)) {
    $expedienteIds = array_column($expedientes, 'id');
    if (!empty($expedienteIds)) {
        $placeholders = str_repeat('?,', count($expedienteIds) - 1) . '?';
        $pagosQuery = "
            SELECT expediente_id, COALESCE(SUM(monto), 0) as total_pagado 
            FROM pagos 
            WHERE expediente_id IN ($placeholders) 
            AND tipo_pago = 'honorario'
            GROUP BY expediente_id
        ";
        $stmt = $db->prepare($pagosQuery);
        $stmt->execute($expedienteIds);
        $pagosResult = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($pagosResult as $pago) {
            $pagosPorExpediente[$pago['expediente_id']] = $pago['total_pagado'];
        }
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expediente_id = isset($_POST['expediente_id']) ? ($_POST['expediente_id'] === '' ? null : (int)$_POST['expediente_id']) : null;
    $cliente_id = isset($_POST['cliente_id']) ? ($_POST['cliente_id'] === '' ? null : (int)$_POST['cliente_id']) : null;
    $monto = isset($_POST['monto']) ? (float)$_POST['monto'] : 0;
    $tipo_pago = isset($_POST['tipo_pago']) ? sanitizeInput($_POST['tipo_pago']) : 'honorario';
    $fecha_pago = isset($_POST['fecha_pago']) ? sanitizeInput($_POST['fecha_pago']) : '';
    $metodo_pago = isset($_POST['metodo_pago']) ? sanitizeInput($_POST['metodo_pago']) : 'efectivo';
    $descripcion = isset($_POST['descripcion']) ? sanitizeInput($_POST['descripcion']) : '';
    $es_consulta = isset($_POST['es_consulta']) ? (bool)$_POST['es_consulta'] : false;
    $generar_movimiento = isset($_POST['generar_movimiento']) ? true : false;
    
    // Validaciones CORREGIDAS
    if ($monto <= 0) {
        $errors[] = "El monto debe ser mayor a 0";
    }
    
    if (empty($fecha_pago)) {
        $errors[] = "La fecha de pago es obligatoria";
    }
    
    // LÓGICA CORREGIDA: Validaciones separadas para expedientes vs consultas
    if ($es_consulta) {
        // Para consultas: requiere cliente pero NO expediente
        if (empty($cliente_id)) {
            $errors[] = "Para registrar una consulta debe seleccionar un cliente";
        }
        if (!empty($expediente_id)) {
            $errors[] = "Las consultas no deben tener expediente asociado";
        }
        // Forzar tipo de pago a honorario para consultas
        $tipo_pago = 'honorario';
    } else {
        // Para pagos de expediente: requiere expediente pero NO cliente
        if (empty($expediente_id)) {
            $errors[] = "Para pagos de expediente debe seleccionar un expediente";
        }
        if (!empty($cliente_id)) {
            $errors[] = "El cliente se toma automáticamente del expediente seleccionado";
        }
    }
    
    // Validar honorarios solo si tiene expediente (no para consultas)
    if (!$es_consulta && $tipo_pago === 'honorario' && $expediente_id) {
        $expedienteInfo = null;
        foreach ($expedientes as $exp) {
            if ($exp['id'] == $expediente_id) {
                $expedienteInfo = $exp;
                break;
            }
        }
        
        if ($expedienteInfo && $expedienteInfo['honorarios'] > 0) {
            $total_pagado = $pagosPorExpediente[$expediente_id] ?? 0;
            $nuevo_total = $total_pagado + $monto;
            
            if ($nuevo_total > $expedienteInfo['honorarios']) {
                $errors[] = "El monto excede los honorarios del expediente. Honorarios: $" . 
                           number_format($expedienteInfo['honorarios'], 2) . 
                           ", Ya pagado: $" . number_format($total_pagado, 2) .
                           ", Saldo: $" . number_format($expedienteInfo['honorarios'] - $total_pagado, 2);
            }
        }
    }
    
    // Procesar archivo de comprobante (mantener igual)
    $comprobante = null;
    if (isset($_FILES['comprobante']) && $_FILES['comprobante']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['comprobante'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = "Tipo de archivo no permitido. Solo se permiten JPG, PNG, GIF y PDF";
        } elseif ($file['size'] > $max_size) {
            $errors[] = "El archivo es demasiado grande. Máximo 5MB";
        } else {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $comprobante = 'comprobante_' . time() . '_' . uniqid() . '.' . $extension;
            $upload_dir = 'uploads/comprobantes/';
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            if (!move_uploaded_file($file['tmp_name'], $upload_dir . $comprobante)) {
                $errors[] = "Error al subir el comprobante";
                $comprobante = null;
            }
        }
    }
    
    // Si no hay errores, insertar en la base de datos
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Preparar descripción según el tipo
            if ($es_consulta) {
                if (empty($descripcion)) {
                    $descripcion = "Consulta - " . date('d/m/Y');
                } else {
                    $descripcion = "Consulta - " . $descripcion;
                }
            }
            
            // Insertar pago - CORREGIDO: usar expediente_id o NULL para consultas
            $query = "INSERT INTO pagos (expediente_id, monto, tipo_pago, fecha_pago, metodo_pago, descripcion, comprobante) 
                      VALUES (:expediente_id, :monto, :tipo_pago, :fecha_pago, :metodo_pago, :descripcion, :comprobante)";
            
            $stmt = $db->prepare($query);
            // Para consultas, expediente_id debe ser NULL
            $expediente_final = $es_consulta ? null : $expediente_id;
            $stmt->bindParam(':expediente_id', $expediente_final, PDO::PARAM_INT);
            $stmt->bindParam(':monto', $monto);
            $stmt->bindParam(':tipo_pago', $tipo_pago);
            $stmt->bindParam(':fecha_pago', $fecha_pago);
            $stmt->bindParam(':metodo_pago', $metodo_pago);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->bindParam(':comprobante', $comprobante);
            
            if ($stmt->execute()) {
                $pago_id = $db->lastInsertId();
                
                // Generar movimiento automático solo para expedientes (no para consultas)
                if ($generar_movimiento && $expediente_id && !$es_consulta) {
                    $tipo_mov = 'Pago Registrado';
                    $desc_mov = "Se registró pago de $" . number_format($monto, 2) . " - " . 
                               ucfirst($tipo_pago) . " (" . ucfirst($metodo_pago) . ")";
                    
                    if (!empty($descripcion)) {
                        $desc_mov .= " - " . $descripcion;
                    }
                    
                    $movimientoQuery = "
                        INSERT INTO movimientos (expediente_id, tipo_movimiento, descripcion, fecha_movimiento) 
                        VALUES (:expediente_id, :tipo_movimiento, :descripcion, :fecha_movimiento)
                    ";
                    
                    $movStmt = $db->prepare($movimientoQuery);
                    $movStmt->bindParam(':expediente_id', $expediente_id, PDO::PARAM_INT);
                    $movStmt->bindParam(':tipo_movimiento', $tipo_mov);
                    $movStmt->bindParam(':descripcion', $desc_mov);
                    $movStmt->bindParam(':fecha_movimiento', $fecha_pago);
                    $movStmt->execute();
                }
                
                $db->commit();
                $success = true;
                
                // Limpiar campos para nuevo registro
                $expediente_id = $cliente_id = $monto = $tipo_pago = $fecha_pago = $metodo_pago = $descripcion = '';
                $es_consulta = $generar_movimiento = false;
                
            } else {
                $db->rollBack();
                $errors[] = "Error al registrar el pago: " . $stmt->errorInfo()[2];
            }
        } catch (PDOException $e) {
            $db->rollBack();
            $errors[] = "Error de base de datos: " . $e->getMessage();
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php include('includes/sidebar.php'); ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-plus-circle me-2"></i>
                    Registrar Pago / Consulta
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="pagos.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Volver a Pagos
                    </a>
                </div>
            </div>

            <!-- Alertas -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <strong>¡Éxito!</strong> El pago se ha registrado correctamente.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Error:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Formulario -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-money-bill-wave me-2"></i>
                                Información del Pago
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data" id="pagoForm">
                                
                                <!-- Selector de Tipo CORREGIDO -->
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="es_consulta" id="pago_expediente" value="0" checked onchange="toggleTipoPago()">
                                            <label class="form-check-label" for="pago_expediente">
                                                <i class="fas fa-folder me-1"></i> Pago de Expediente
                                            </label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="es_consulta" id="pago_consulta" value="1" onchange="toggleTipoPago()">
                                            <label class="form-check-label" for="pago_consulta">
                                                <i class="fas fa-stethoscope me-1"></i> Consulta / Honorarios Varios
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Campos para Expediente -->
                                <div class="row" id="camposExpediente">
                                    <div class="col-md-12 mb-3">
                                        <label for="expediente_id" class="form-label">
                                            <i class="fas fa-folder me-1"></i>
                                            Expediente <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="expediente_id" name="expediente_id" onchange="actualizarInfoExpediente()">
                                            <option value="">Seleccionar expediente...</option>
                                            <?php foreach ($expedientes as $expediente): 
                                                $total_pagado = $pagosPorExpediente[$expediente['id']] ?? 0;
                                                $saldo_pendiente = $expediente['honorarios'] - $total_pagado;
                                            ?>
                                                <option value="<?php echo $expediente['id']; ?>" 
                                                    data-honorarios="<?php echo $expediente['honorarios']; ?>"
                                                    data-pagado="<?php echo $total_pagado; ?>"
                                                    data-saldo="<?php echo $saldo_pendiente; ?>"
                                                    data-cliente="<?php echo ($expediente['nombre'] ?? ''); ?>"
                                                    data-tipo="<?php echo $expediente['tipo']; ?>"
                                                    data-abogado="<?php echo $expediente['abogado_nombre'] ?? 'No asignado'; ?>"
                                                    <?php echo (isset($expediente_id) && $expediente_id == $expediente['id']) ? 'selected' : ''; ?>>
                                                    <?php echo $expediente['numero_expediente']; ?> - 
                                                    <?php echo substr($expediente['caratula'], 0, 40); ?>...
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text" id="infoExpediente">
                                            Seleccione un expediente para ver información detallada
                                        </div>
                                    </div>
                                </div>

                                <!-- Campos para Consulta -->
                                <div class="row d-none" id="camposConsulta">
                                    <div class="col-md-12 mb-3">
                                        <label for="cliente_id" class="form-label">
                                            <i class="fas fa-user me-1"></i>
                                            Cliente <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="cliente_id" name="cliente_id">
                                            <option value="">Seleccionar cliente...</option>
                                            <?php foreach ($clientes as $cliente): ?>
                                                <option value="<?php echo $cliente['id']; ?>" 
                                                    <?php echo (isset($cliente_id) && $cliente_id == $cliente['id']) ? 'selected' : ''; ?>>
                                                    <?php echo $cliente['nombre']; ?>
                                                    <?php if (!empty($cliente['dni'])): ?> - DNI: <?php echo $cliente['dni']; ?><?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text">
                                            Seleccione el cliente para la consulta
                                        </div>
                                    </div>
                                </div>

                                <!-- Campos comunes -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="monto" class="form-label">
                                            <i class="fas fa-dollar-sign me-1"></i>
                                            Monto <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" id="monto" name="monto" 
                                                   step="0.01" min="0.01" required 
                                                   value="<?php echo isset($monto) ? $monto : ''; ?>" 
                                                   placeholder="0.00">
                                        </div>
                                        <div class="form-text" id="infoHonorarios"></div>
                                    </div>

                                    <div class="col-md-6 mb-3" id="campoTipoPago">
                                        <label for="tipo_pago" class="form-label">
                                            <i class="fas fa-tag me-1"></i>
                                            Tipo de Pago <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="tipo_pago" name="tipo_pago" required onchange="toggleHonorarioValidation()">
                                            <option value="honorario" <?php echo (isset($tipo_pago) && $tipo_pago == 'honorario') ? 'selected' : ''; ?>>Honorarios</option>
                                            <option value="gastos" <?php echo (isset($tipo_pago) && $tipo_pago == 'gastos') ? 'selected' : ''; ?>>Gastos</option>
                                            <option value="adelanto" <?php echo (isset($tipo_pago) && $tipo_pago == 'adelanto') ? 'selected' : ''; ?>>Adelanto</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label for="metodo_pago" class="form-label">
                                            <i class="fas fa-credit-card me-1"></i>
                                            Método de Pago <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="metodo_pago" name="metodo_pago" required>
                                            <option value="efectivo" <?php echo (isset($metodo_pago) && $metodo_pago == 'efectivo') ? 'selected' : ''; ?>>Efectivo</option>
                                            <option value="transferencia" <?php echo (isset($metodo_pago) && $metodo_pago == 'transferencia') ? 'selected' : ''; ?>>Transferencia</option>
                                            <option value="tarjeta" <?php echo (isset($metodo_pago) && $metodo_pago == 'tarjeta') ? 'selected' : ''; ?>>Tarjeta</option>
                                            <option value="cheque" <?php echo (isset($metodo_pago) && $metodo_pago == 'cheque') ? 'selected' : ''; ?>>Cheque</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label for="fecha_pago" class="form-label">
                                            <i class="fas fa-calendar-alt me-1"></i>
                                            Fecha de Pago <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" 
                                               required value="<?php echo isset($fecha_pago) ? $fecha_pago : date('Y-m-d'); ?>">
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label for="comprobante" class="form-label">
                                            <i class="fas fa-file-upload me-1"></i>
                                            Comprobante (Opcional)
                                        </label>
                                        <input type="file" class="form-control" id="comprobante" name="comprobante" 
                                               accept=".jpg,.jpeg,.png,.gif,.pdf">
                                        <div class="form-text">
                                            Formatos permitidos: JPG, PNG, GIF, PDF (Máx. 5MB)
                                        </div>
                                    </div>

                                    <div class="col-12 mb-3">
                                        <label for="descripcion" class="form-label">
                                            <i class="fas fa-align-left me-1"></i>
                                            Descripción
                                        </label>
                                        <textarea class="form-control" id="descripcion" name="descripcion" 
                                                  rows="3" placeholder="Descripción del pago..."><?php echo isset($descripcion) ? $descripcion : ''; ?></textarea>
                                        <div class="form-text" id="ayudaDescripcion">
                                            Para expedientes: descripción del pago. Para consultas: se agregará automáticamente "Consulta - "
                                        </div>
                                    </div>

                                    <div class="col-12 mb-3" id="campoMovimiento">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="generar_movimiento" 
                                                   name="generar_movimiento" <?php echo isset($generar_movimiento) && $generar_movimiento ? 'checked' : 'checked'; ?>>
                                            <label class="form-check-label" for="generar_movimiento">
                                                Generar movimiento automático en el expediente
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="pagos.php" class="btn btn-outline-secondary me-md-2">
                                        <i class="fas fa-times me-1"></i>
                                        Cancelar
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>
                                        Registrar Pago
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Panel de Información (mantener igual) -->
                <div class="col-lg-4">
                    <!-- Información del Expediente/Cliente -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                <span id="tituloPanel">Información del Expediente</span>
                            </h6>
                        </div>
                        <div class="card-body" id="detalleExpediente">
                            <div class="text-center text-muted">
                                <i class="fas fa-folder-open fa-2x mb-2"></i>
                                <p>Seleccione un expediente para ver los detalles</p>
                            </div>
                        </div>
                    </div>

                    <!-- Estadísticas Rápidas (mantener igual) -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-chart-line me-2"></i>
                                Estadísticas del Mes
                            </h6>
                        </div>
                        <div class="card-body">
                            <?php
                            $statsQuery = "SELECT 
                                COUNT(*) as total_pagos_mes,
                                COALESCE(SUM(monto), 0) as total_mes,
                                COALESCE(SUM(CASE WHEN tipo_pago = 'honorario' THEN monto ELSE 0 END), 0) as honorarios_mes,
                                COALESCE(SUM(CASE WHEN tipo_pago = 'gastos' THEN monto ELSE 0 END), 0) as gastos_mes,
                                COALESCE(SUM(CASE WHEN expediente_id IS NULL THEN monto ELSE 0 END), 0) as consultas_mes
                                FROM pagos 
                                WHERE MONTH(fecha_pago) = MONTH(CURDATE()) 
                                AND YEAR(fecha_pago) = YEAR(CURDATE())";
                            $statsMes = $db->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <div class="text-center">
                                <h4 class="text-success">$<?php echo number_format($statsMes['total_mes'], 2, ',', '.'); ?></h4>
                                <p class="text-muted small mb-0">Total recaudado este mes</p>
                                
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <small class="text-muted">Honorarios</small>
                                        <div class="fw-bold text-success">$<?php echo number_format($statsMes['honorarios_mes'], 2, ',', '.'); ?></div>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Gastos</small>
                                        <div class="fw-bold text-warning">$<?php echo number_format($statsMes['gastos_mes'], 2, ',', '.'); ?></div>
                                    </div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-12">
                                        <small class="text-muted">Consultas/Varios</small>
                                        <div class="fw-bold text-info">$<?php echo number_format($statsMes['consultas_mes'], 2, ',', '.'); ?></div>
                                    </div>
                                </div>
                                
                                <hr>
                                <p class="text-muted small mb-0">
                                    <strong><?php echo $statsMes['total_pagos_mes']; ?></strong> pagos registrados
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function toggleTipoPago() {
    const esConsulta = document.getElementById('pago_consulta').checked;
    const camposExpediente = document.getElementById('camposExpediente');
    const camposConsulta = document.getElementById('camposConsulta');
    const campoTipoPago = document.getElementById('campoTipoPago');
    const campoMovimiento = document.getElementById('campoMovimiento');
    const tituloPanel = document.getElementById('tituloPanel');
    const ayudaDescripcion = document.getElementById('ayudaDescripcion');
    const tipoPagoSelect = document.getElementById('tipo_pago');
    
    if (esConsulta) {
        camposExpediente.classList.add('d-none');
        camposConsulta.classList.remove('d-none');
        campoTipoPago.classList.add('d-none');
        campoMovimiento.classList.add('d-none');
        tituloPanel.textContent = 'Consulta / Honorarios Varios';
        ayudaDescripcion.textContent = 'Para consultas, se agregará automáticamente "Consulta - " al inicio';
        
        // Forzar tipo de pago a honorario para consultas
        tipoPagoSelect.value = 'honorario';
        tipoPagoSelect.disabled = true;
        
        // Limpiar información de expediente
        document.getElementById('detalleExpediente').innerHTML = `
            <div class="text-center text-muted">
                <i class="fas fa-stethoscope fa-2x mb-2"></i>
                <p>Registro de consulta o honorarios varios</p>
                <small>No asociado a expediente específico</small>
            </div>
        `;
        
        // Limpiar selección de expediente
        document.getElementById('expediente_id').value = '';
    } else {
        camposExpediente.classList.remove('d-none');
        camposConsulta.classList.add('d-none');
        campoTipoPago.classList.remove('d-none');
        campoMovimiento.classList.remove('d-none');
        tituloPanel.textContent = 'Información del Expediente';
        ayudaDescripcion.textContent = 'Para expedientes: descripción del pago. Para consultas: se agregará automáticamente "Consulta - "';
        
        // Habilitar selección de tipo de pago
        tipoPagoSelect.disabled = false;
        
        // Limpiar selección de cliente
        document.getElementById('cliente_id').value = '';
        
        // Actualizar información del expediente seleccionado
        actualizarInfoExpediente();
    }
    
    toggleHonorarioValidation();
}

function actualizarInfoExpediente() {
    const select = document.getElementById('expediente_id');
    const selectedOption = select.options[select.selectedIndex];
    const detalleExpediente = document.getElementById('detalleExpediente');
    const infoHonorarios = document.getElementById('infoHonorarios');
    
    if (selectedOption.value) {
        const honorarios = parseFloat(selectedOption.getAttribute('data-honorarios')) || 0;
        const pagado = parseFloat(selectedOption.getAttribute('data-pagado')) || 0;
        const saldo = parseFloat(selectedOption.getAttribute('data-saldo')) || 0;
        const cliente = selectedOption.getAttribute('data-cliente');
        const tipo = selectedOption.getAttribute('data-tipo');
        const abogado = selectedOption.getAttribute('data-abogado');
        
        // Actualizar información del expediente
        detalleExpediente.innerHTML = `
            <div class="mb-2">
                <strong>Cliente:</strong> ${cliente}
            </div>
            <div class="mb-2">
                <strong>Tipo:</strong> <span class="badge bg-primary">${tipo}</span>
            </div>
            <div class="mb-2">
                <strong>Abogado:</strong> ${abogado}
            </div>
            <hr>
            <div class="mb-1">
                <strong>Honorarios:</strong> $${honorarios.toFixed(2)}
            </div>
            <div class="mb-1">
                <strong>Pagado:</strong> $${pagado.toFixed(2)}
            </div>
            <div class="mb-1">
                <strong>Saldo:</strong> <span class="fw-bold text-${saldo > 0 ? 'danger' : 'success'}">$${saldo.toFixed(2)}</span>
            </div>
        `;
        
        // Actualizar información de honorarios
        if (honorarios > 0) {
            infoHonorarios.innerHTML = `
                Honorarios: $${honorarios.toFixed(2)} | 
                Pagado: $${pagado.toFixed(2)} | 
                Saldo: $${saldo.toFixed(2)}
            `;
        } else {
            infoHonorarios.innerHTML = 'Expediente sin honorarios definidos';
        }
    } else {
        detalleExpediente.innerHTML = `
            <div class="text-center text-muted">
                <i class="fas fa-folder-open fa-2x mb-2"></i>
                <p>Seleccione un expediente para ver los detalles</p>
            </div>
        `;
        infoHonorarios.innerHTML = '';
    }
    
    toggleHonorarioValidation();
}

function toggleHonorarioValidation() {
    const tipoPago = document.getElementById('tipo_pago').value;
    const montoInput = document.getElementById('monto');
    const esConsulta = document.getElementById('pago_consulta').checked;
    
    if ((tipoPago === 'honorario' && !esConsulta) || esConsulta) {
        montoInput.setAttribute('data-validation', 'honorario');
    } else {
        montoInput.removeAttribute('data-validation');
    }
}

// Validación del formulario CORREGIDA
document.getElementById('pagoForm').addEventListener('submit', function(e) {
    const esConsulta = document.getElementById('pago_consulta').checked;
    const monto = parseFloat(document.getElementById('monto').value);
    const fecha = document.getElementById('fecha_pago').value;
    
    // Validaciones CORREGIDAS
    if (esConsulta) {
        const clienteId = document.getElementById('cliente_id').value;
        const expedienteId = document.getElementById('expediente_id').value;
        
        if (!clienteId) {
            e.preventDefault();
            alert('Para registrar una consulta debe seleccionar un cliente');
            return false;
        }
        if (expedienteId) {
            e.preventDefault();
            alert('Las consultas no deben tener expediente asociado');
            return false;
        }
    } else {
        const expedienteId = document.getElementById('expediente_id').value;
        const clienteId = document.getElementById('cliente_id').value;
        
        if (!expedienteId) {
            e.preventDefault();
            alert('Para pagos de expediente debe seleccionar un expediente');
            return false;
        }
        if (clienteId) {
            e.preventDefault();
            alert('El cliente se toma automáticamente del expediente seleccionado');
            return false;
        }
        
        // Validación específica para honorarios con expediente
        const tipoPago = document.getElementById('tipo_pago').value;
        if (tipoPago === 'honorario') {
            const expedienteSelect = document.getElementById('expediente_id');
            const selectedOption = expedienteSelect.options[expedienteSelect.selectedIndex];
            const honorarios = parseFloat(selectedOption.getAttribute('data-honorarios')) || 0;
            const pagado = parseFloat(selectedOption.getAttribute('data-pagado')) || 0;
            const saldo = honorarios - pagado;
            
            if (honorarios > 0 && monto > saldo) {
                e.preventDefault();
                alert(`El monto excede el saldo pendiente del expediente. Saldo disponible: $${saldo.toFixed(2)}`);
                return false;
            }
        }
    }
    
    // Validaciones generales
    if (monto <= 0) {
        e.preventDefault();
        alert('El monto debe ser mayor a 0');
        return false;
    }
    
    if (!fecha) {
        e.preventDefault();
        alert('La fecha de pago es obligatoria');
        return false;
    }
});

// Inicializar al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    toggleTipoPago();
    actualizarInfoExpediente();
});
</script>

<?php include('includes/footer.php'); ?>