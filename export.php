<?php
// export.php
session_start();

// Verifica si el administrador ha iniciado sesión
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin.php");
    exit();
}

include 'db_config.php';

// Determina qué tabla exportar
$type = isset($_GET['type']) ? $_GET['type'] : 'inscritos';

// -----------------------------------------------------
// 1. Configuración de la cabecera para descarga CSV
// -----------------------------------------------------
if ($type == 'accesos') {
    $filename = "accesos_validos_" . date('Ymd_His') . ".csv";
    $sql = "SELECT num_control, nombre FROM estudiantes_validos ORDER BY num_control";
    $headers = array("NUMERO_CONTROL", "NOMBRE");
} else { // Por defecto, exportar inscritos
    $filename = "registro_talleres_" . date('Ymd_His') . ".csv";
    // SQL para obtener la información de las inscripciones
    $sql = "SELECT i.num_control, t.nombre AS taller, i.fecha_inscripcion 
            FROM inscripciones i JOIN talleres t ON i.taller_id = t.id
            ORDER BY t.nombre, i.num_control";
    $headers = array("NUMERO_CONTROL", "TALLER_INSCRITO", "FECHA_INSCRIPCION");
}

// Configura las cabeceras HTTP para forzar la descarga
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// -----------------------------------------------------
// 2. Generación del Contenido CSV
// -----------------------------------------------------

$output = fopen('php://output', 'w'); // Abre el buffer de salida
fputcsv($output, $headers, ';'); // Escribe los encabezados separados por ; (Estándar en muchos Excel)

$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row, ';'); // Escribe la fila de datos
    }
}

fclose($output);
$conn->close();
exit();
?>