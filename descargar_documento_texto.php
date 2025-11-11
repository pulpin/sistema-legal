<?php
include('includes/auth.php');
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

$query = "SELECT * FROM documentos WHERE id = :id AND tipo_contenido = 'texto'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

$documento = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$documento) {
    $_SESSION['error'] = "Documento no encontrado";
    header("Location: documentos.php");
    exit();
}

// Configurar headers para descarga
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $documento['nombre_archivo'] . '.html"');
header('Pragma: no-cache');

// Generar contenido HTML para descarga
$html = '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($documento['nombre_archivo']) . '</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; margin: 40px; }
        h1, h2, h3, h4, h5, h6 { margin-top: 1.5em; margin-bottom: 0.5em; }
        p { margin-bottom: 1em; }
        ul, ol { margin-bottom: 1em; padding-left: 2em; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 1em; }
        table, th, td { border: 1px solid #ddd; padding: 8px; }
        th { background-color: #f8f9fa; }
        .header-info { border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
        .footer-info { border-top: 1px solid #333; padding-top: 20px; margin-top: 30px; font-size: 0.9em; color: #666; }
    </style>
</head>
<body>
    <div class="header-info">
        <h1>' . htmlspecialchars($documento['nombre_archivo']) . '</h1>
        <p><strong>Generado:</strong> ' . date('d/m/Y H:i') . '</p>
        ' . (!empty($documento['descripcion']) ? '<p><strong>Descripción:</strong> ' . htmlspecialchars($documento['descripcion']) . '</p>' : '') . '
    </div>

    ' . $documento['contenido_editor'] . '

    <div class="footer-info">
        <p>Documento generado por Sistema Legal - Andrade & Asociados</p>
    </div>
</body>
</html>';

echo $html;
exit();
?>