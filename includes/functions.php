<?php
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)));
}

function formatDate($date) {
    if (empty($date) || $date == '0000-00-00') return '-';
    return date('d/m/Y', strtotime($date));
}

function formatDateTime($datetime) {
    if (empty($datetime) || $datetime == '0000-00-00 00:00:00') return '-';
    return date('d/m/Y H:i', strtotime($datetime));
}

function getTipoExpediente($tipo) {
    $tipos = [
        'civil' => 'Civil',
        'penal' => 'Penal',
        'familia' => 'Familia',
        'laboral' => 'Laboral',
        'comercial' => 'Comercial',
        'administrativo' => 'Administrativo',
        'otros' => 'Otros'
    ];
    return $tipos[$tipo] ?? $tipo;
}

function getEstadoExpediente($estado) {
    $estados = [
        'activo' => ['label' => 'Activo', 'class' => 'success'],
        'archivado' => ['label' => 'Archivado', 'class' => 'secondary'],
        'finalizado' => ['label' => 'Finalizado', 'class' => 'info']
    ];
    return $estados[$estado] ?? ['label' => $estado, 'class' => 'secondary'];
}

function getEstadoTurno($estado) {
    $estados = [
        'pendiente' => ['label' => 'Pendiente', 'class' => 'warning'],
        'confirmado' => ['label' => 'Confirmado', 'class' => 'success'],
        'realizado' => ['label' => 'Realizado', 'class' => 'info'],
        'cancelado' => ['label' => 'Cancelado', 'class' => 'danger'],
        'no_asistio' => ['label' => 'No Asistió', 'class' => 'secondary']
    ];
    return $estados[$estado] ?? ['label' => $estado, 'class' => 'secondary'];
}

function uploadFile($file, $upload_dir = '../uploads/') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Error en la subida del archivo'];
    }

    // Crear directorio si no existe
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    if (!is_writable($upload_dir)) {
        $result['error'] = "El directorio no tiene permisos de escritura";
        return $result;
    }

    $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'error' => 'Tipo de archivo no permitido'];
    }

    // Generar nombre único
    $new_filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
    $file_path = $upload_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        return [
            'success' => true, 
            'file_path' => $file_path,
            'file_name' => $new_filename,
            'original_name' => $file['name']
        ];
    } else {
        return ['success' => false, 'error' => 'Error al guardar el archivo'];
    }
}

function getColorByTipo($tipo) {
    $colores = [
        'civil' => '#3498db',
        'penal' => '#e74c3c',
        'familia' => '#9b59b6',
        'laboral' => '#f39c12',
        'comercial' => '#1abc9c',
        'administrativo' => '#34495e',
        'otros' => '#95a5a6'
    ];
    return $colores[$tipo] ?? '#95a5a6';
}

// Función para calcular edad desde fecha de nacimiento
function calcularEdad($fecha_nacimiento) {
    
    $nacimiento = new DateTime($fecha_nacimiento);
    $hoy = new DateTime();
    $edad = $hoy->diff($nacimiento);
    return $edad->y;
}

// Función para formatear números de teléfono
function formatTelefono($telefono) {
    if (empty($telefono)) return '-';
    
    // Eliminar caracteres no numéricos
    $telefono = preg_replace('/[^0-9]/', '', $telefono);
    
    // Formatear según la longitud
    if (strlen($telefono) == 10) {
        return preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $telefono);
    } elseif (strlen($telefono) == 8) {
        return preg_replace('/(\d{4})(\d{4})/', '$1-$2', $telefono);
    }
    
    return $telefono;
}

// Función para validar DNI
function validarDNI($dni) {
    if (empty($dni)) return true; // DNI opcional
    
    // Eliminar puntos y espacios
    $dni = preg_replace('/[.\s]/', '', $dni);
    
    // Verificar que sean solo números y tenga longitud válida
    if (!preg_match('/^\d{7,8}$/', $dni)) {
        return false;
    }
    
    return true;
}

function checkAdminAccess() {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        $_SESSION['error'] = "No tienes permisos para acceder a esta sección";
        header("Location: dashboard.php");
        exit();
    }
}
function canEditUser($user_id) {
    // Los usuarios solo pueden editar su propio perfil, no otros usuarios
    // Los administradores pueden editar otros usuarios desde la administración
    if ($_SESSION['user_id'] == $user_id) {
        return false; // No permitir editar propio usuario desde admin
    }
    return true; // Permitir editar otros usuarios si es admin
}

?>