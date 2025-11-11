<?php
// LIMPIAR CUALQUIER BUFFER DE SALIDA EXISTENTE
while (ob_get_level()) {
    ob_end_clean();
}

// Iniciar nuevo buffer
ob_start();

// Incluir la base de datos al inicio para capturar cualquier error
include('config/database.php');

// Configurar headers JSON inmediatamente
header('Content-Type: application/json');

// Activar reporte de errores para debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Incluir PHPMailer al principio del archivo
require_once 'phpmailer/src/Exception.php';
require_once 'phpmailer/src/PHPMailer.php';
require_once 'phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Función auxiliar para obtener el texto completo del área de consulta
function obtenerTextoAreaConsulta($area) {
    $areas = [
        'penal' => 'Derecho Penal',
        'civil' => 'Derecho Civil',
        'laboral' => 'Derecho Laboral',
        'comercial' => 'Derecho Comercial',
        'familia' => 'Derecho de Familia',
        'administrativo' => 'Derecho Administrativo',
        'otro' => 'Otra área'
    ];
    
    return $areas[$area] ?? 'Área no especificada';
}

// Función para construir el cuerpo del email
function construirCuerpoEmail($nombre_cliente, $email_cliente, $fecha_formateada, $area_consulta_texto, $turno_id) {
    return "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background: #1a3a5f; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
            .content { padding: 25px; background: #f9f9f9; }
            .footer { background: #e9ecef; padding: 15px; text-align: center; border-radius: 0 0 5px 5px; font-size: 0.9em; }
            .info-box { background: white; padding: 15px; border-radius: 5px; border-left: 4px solid #1a3a5f; margin: 15px 0; }
            .alert-box { background: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107; margin: 15px 0; }
            .turno-id { background: #1a3a5f; color: white; padding: 5px 10px; border-radius: 3px; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h2>Estudio Jurídico Andrade & Asociados</h2>
            <h3>Nuevo Turno Registrado</h3>
        </div>
        
        <div class='content'>
            <div class='info-box'>
                <h4>📋 Información del Turno</h4>
                <p><strong>ID de Turno:</strong> <span class='turno-id'>#$turno_id</span></p>
                <p><strong>Cliente:</strong> $nombre_cliente</p>
                <p><strong>Email:</strong> " . ($email_cliente ?: 'No proporcionado') . "</p>
                <p><strong>Fecha y Hora:</strong> $fecha_formateada</p>
                <p><strong>Área de Consulta:</strong> $area_consulta_texto</p>
                <p><strong>Estado:</strong> <span style='color: #856404; font-weight: bold;'>Pendiente de confirmación</span></p>
            </div>
            
            <div class='alert-box'>
                <h4>📌 Información Importante</h4>
                <ul>
                    <li>El cliente debe presentarse 10 minutos antes de la hora asignada</li>
                    <li>Verificar disponibilidad del abogado asignado</li>
                    <li>Confirmar el turno con 24 horas de anticipación</li>
                    <li>Preparar la sala de reuniones si es necesario</li>
                </ul>
            </div>
        </div>
        
        <div class='footer'>
            <p><strong>Estudio Jurídico Andrade & Asociados</strong><br>
            Av. Principal 1234, Ciudad<br>
            Tel: +54 11 1234-5678<br>
            Email: contacto@andradeasociados.com</p>
            <p style='font-size: 0.8em; color: #6c757d;'>Este es un email automático, por favor no responder.</p>
        </div>
    </body>
    </html>
    ";
}

// Función para enviar email usando PHPMailer
// Función para enviar email usando PHPMailer
function enviarEmailConfirmacion($email_cliente, $nombre_cliente, $fecha_turno, $area_consulta, $turno_id) {
    try {
        $mail = new PHPMailer(true);
        
        // Configuración del servidor - MÁS DETALLADA
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'estudiojuridicoandraderg@gmail.com';
        $mail->Password = 'cmtv yjsx cgoc jwmj'; // REEMPLAZA ESTO
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Configuraciones adicionales para mejor compatibilidad
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->SMTPDebug = 0; // Cambia a 2 para ver debug detallado
        $mail->Debugoutput = 'error_log';
        
        // Configurar caracteres
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        
        // Remitente
        $mail->setFrom('estudiojuridicoandraderg@gmail.com', 'Estudio Jurídico Andrade & Asociados');
        $mail->addReplyTo('no-responder@andradeasociados.com', 'No Responder');
        
        // Destinatarios
        $destinatarios = [
            'hugoorlan21@gmail.com',
            'estudiojuridicoandraderg@gmail.com'
        ];
        
        // Agregar cliente si tiene email
        if (!empty($email_cliente) && filter_var($email_cliente, FILTER_VALIDATE_EMAIL)) {
            $destinatarios[] = $email_cliente;
        }
        
        foreach ($destinatarios as $destinatario) {
            if (filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
                $mail->addAddress($destinatario);
            }
        }
        
        // Contenido
        $mail->isHTML(true);
        $mail->Subject = 'Nuevo Turno Registrado - Estudio Jurídico Andrade & Asociados';
        
        $fecha_formateada = date('d/m/Y H:i', strtotime($fecha_turno));
        $area_consulta_texto = obtenerTextoAreaConsulta($area_consulta);
        
        $mail->Body = construirCuerpoEmail($nombre_cliente, $email_cliente, $fecha_formateada, $area_consulta_texto, $turno_id);
        
        // Texto alternativo para clientes de email que no soportan HTML
        $mail->AltBody = "Nuevo Turno Registrado\nCliente: $nombre_cliente\nFecha: $fecha_formateada\nÁrea: $area_consulta_texto\nID Turno: $turno_id";
        
        // Enviar email
        if ($mail->send()) {
            error_log("✅ Email enviado exitosamente para el turno $turno_id");
            return true;
        } else {
            error_log("❌ Error al enviar email: " . $mail->ErrorInfo);
            return false;
        }
        
    } catch (Exception $e) {
        error_log("❌ Excepción PHPMailer: " . $e->getMessage());
        return false;
    }
}

try {
    // Verificar método
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    $database = new Database();
    $db = $database->getConnection();

    // Recibir y validar datos
    $nombre_apellido = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $area_consulta = trim($_POST['area_consulta'] ?? '');
    $motivo_consulta = trim($_POST['motivo'] ?? '');
    $fecha = trim($_POST['fecha'] ?? '');
    $hora = trim($_POST['hora'] ?? '');

    // Validaciones básicas
    if (empty($nombre_apellido) || empty($telefono) || empty($area_consulta) || empty($motivo_consulta) || empty($fecha) || empty($hora)) {
        throw new Exception('Todos los campos obligatorios deben ser completados');
    }

    // Validar formato de fecha y hora
    $fecha_turno = $fecha . ' ' . $hora . ':00';
    if (!strtotime($fecha_turno)) {
        throw new Exception('Fecha u hora inválida');
    }

    // Verificar si el cliente ya existe
    $cliente_id = null;
    if (!empty($email) || !empty($telefono)) {
        $query_cliente = "SELECT id FROM clientes WHERE email = :email OR telefono = :telefono LIMIT 1";
        $stmt_cliente = $db->prepare($query_cliente);
        $stmt_cliente->bindParam(':email', $email);
        $stmt_cliente->bindParam(':telefono', $telefono);
        
        if (!$stmt_cliente->execute()) {
            throw new Exception('Error al buscar cliente existente');
        }
        
        $cliente_existente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);
        if ($cliente_existente) {
            $cliente_id = $cliente_existente['id'];
            
            // Actualizar datos del cliente existente
            $update_cliente = "UPDATE clientes SET nombre = :nombre, telefono = :telefono";
            $params = [':nombre' => $nombre_apellido, ':telefono' => $telefono];
            
            if (!empty($email)) {
                $update_cliente .= ", email = :email";
                $params[':email'] = $email;
            }
            
            $update_cliente .= " WHERE id = :id";
            $params[':id'] = $cliente_id;
            
            $stmt_update = $db->prepare($update_cliente);
            if (!$stmt_update->execute($params)) {
                throw new Exception('Error al actualizar cliente');
            }
        }
    }

    // Si no existe, crear nuevo cliente
    if (!$cliente_id) {
        $query_insert_cliente = "INSERT INTO clientes (nombre, email, telefono, fecha_creacion) 
                                VALUES (:nombre, :email, :telefono, NOW())";
        $stmt_insert_cliente = $db->prepare($query_insert_cliente);
        
        $params_cliente = [
            ':nombre' => $nombre_apellido,
            ':email' => $email,
            ':telefono' => $telefono
        ];
        
        if ($stmt_insert_cliente->execute($params_cliente)) {
            $cliente_id = $db->lastInsertId();
        } else {
            throw new Exception('Error al crear el cliente');
        }
    }

    // Asignar un abogado disponible
    $abogado_id = null;
    $query_abogado = "SELECT id FROM usuarios WHERE rol = 'abogado' AND activo = 1 LIMIT 1";
    $stmt_abogado = $db->prepare($query_abogado);
    
    if ($stmt_abogado->execute()) {
        $abogado = $stmt_abogado->fetch(PDO::FETCH_ASSOC);
        $abogado_id = $abogado ? $abogado['id'] : null;
    }

    // Mapear área de consulta
    $tipo_consulta = 'nueva';
    $mapa_consultas = [
        'penal' => 'nueva', 'civil' => 'nueva', 'laboral' => 'nueva',
        'comercial' => 'nueva', 'familia' => 'nueva', 
        'administrativo' => 'administrativa', 'otro' => 'otra'
    ];
    
    $tipo_consulta = $mapa_consultas[$area_consulta] ?? 'nueva';

    // Insertar el turno
    $query_turno = "INSERT INTO turnos 
                   (cliente_id, nombre_apellido, telefono, email, tipo_consulta, 
                    fecha_turno, duracion_minutos, estado, abogado_id, motivo_consulta, fecha_creacion) 
                   VALUES 
                   (:cliente_id, :nombre_apellido, :telefono, :email, :tipo_consulta, 
                    :fecha_turno, 30, 'pendiente', :abogado_id, :motivo_consulta, NOW())";

    $stmt_turno = $db->prepare($query_turno);
    
    $params_turno = [
        ':cliente_id' => $cliente_id,
        ':nombre_apellido' => $nombre_apellido,
        ':telefono' => $telefono,
        ':email' => $email,
        ':tipo_consulta' => $tipo_consulta,
        ':fecha_turno' => $fecha_turno,
        ':abogado_id' => $abogado_id,
        ':motivo_consulta' => $motivo_consulta
    ];
    
    if ($stmt_turno->execute($params_turno)) {
        $turno_id = $db->lastInsertId();
        
        // Enviar email de confirmación a múltiples destinatarios
        $email_enviado = enviarEmailConfirmacion($email, $nombre_apellido, $fecha_turno, $area_consulta, $turno_id);
        
        if ($email_enviado) {
            $message = '✅ Turno registrado exitosamente. Nos contactaremos a la brevedad para confirmar el turno.';
        } else {
            $message = '✅ Turno registrado exitosamente. El equipo será notificado internamente.';
        }

        // LIMPIAR BUFFER ANTES DE ENVIAR JSON
        ob_clean();


        echo json_encode([
            'success' => true, 
            'message' => $message,
            'turno_id' => $turno_id,
            'email_enviado' => $email_enviado
        ]);
        
    } else {
        $errorInfo = $stmt_turno->errorInfo();
        throw new Exception('Error al registrar el turno: ' . $errorInfo[2]);
    }

} catch (Exception $e) {
    error_log("Error en procesar_turno2.php: " . $e->getMessage());
    
    // LIMPIAR BUFFER ANTES DE ENVIAR JSON DE ERROR
    ob_clean();
    
    // Asegurarse de que solo se envía JSON
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
    exit;
}
?>