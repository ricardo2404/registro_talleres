<?php
// talleres.php
session_start();
include 'db_config.php';

// Si no hay número de control en sesión, redirigir al inicio
if (!isset($_SESSION['num_control'])) {
    header("Location: index.php");
    exit();
}

$num_control = $_SESSION['num_control'];
$mensaje = "";

// Lógica de Inscripción
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['taller_id'])) {
    $taller_id = (int)$_POST['taller_id'];

    // 1. Re-verificar que el estudiante no esté inscrito (seguridad adicional)
    $sql_check = "SELECT * FROM inscripciones WHERE num_control = '$num_control'";
    if ($conn->query($sql_check)->num_rows > 0) {
        $mensaje = "❌ Ya estás inscrito en un taller. No se puede proceder.";
    } else {
        // 2. Verificar cupo disponible
        $sql_cupo = "SELECT nombre, inscritos, cupo_maximo FROM talleres WHERE id = $taller_id";
        $result_cupo = $conn->query($sql_cupo);
        $taller_info = $result_cupo->fetch_assoc();

        if ($taller_info['inscritos'] < $taller_info['cupo_maximo']) {
            // Iniciar Transacción (Mejor Práctica)
            $conn->begin_transaction();
            try {
                // A. Registrar la inscripción
                $sql_insert = "INSERT INTO inscripciones (num_control, taller_id, fecha_inscripcion) VALUES ('$num_control', $taller_id, NOW())";
                $conn->query($sql_insert);

                // B. Actualizar el contador de inscritos
                $sql_update = "UPDATE talleres SET inscritos = inscritos + 1 WHERE id = $taller_id";
                $conn->query($sql_update);

                $conn->commit();
                $mensaje = "✅ ¡Inscripción exitosa! Te has inscrito a: **" . htmlspecialchars($taller_info['nombre']) . "**";
                // Destruir la sesión para impedir que recargue y se reinscriba
                session_destroy();
            } catch (Exception $e) {
                $conn->rollback();
                $mensaje = "❌ Error en la inscripción. Inténtalo de nuevo. Detalle: " . $e->getMessage();
            }
        } else {
            $mensaje = "❌ Lo sentimos, el taller **" . htmlspecialchars($taller_info['nombre']) . "** ya no tiene cupo disponible.";
        }
    }
}

// Obtener la lista de talleres para mostrar
$sql_talleres = "SELECT id, nombre, inscritos, cupo_maximo FROM talleres ORDER BY nombre";
$result_talleres = $conn->query($sql_talleres);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Selección de Talleres</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <h1>Selección de Talleres</h1>
        <p>Estudiante: **<?php echo htmlspecialchars($num_control); ?>**</p>

        <?php if ($mensaje): ?>
            <p class="<?php echo (strpos($mensaje, '✅') !== false) ? 'success-msg' : 'error-msg'; ?>"><?php echo $mensaje; ?></p>
        <?php endif; ?>

        <?php if (strpos($mensaje, '✅') === false && strpos($mensaje, 'Ya estás inscrito') === false): // Mostrar tabla solo si no se ha inscrito ?>
            <h2>Elige tu Taller (Solo puedes inscribirte a uno)</h2>
            <table class="talleres-table">
                <thead>
                    <tr>
                        <th>Taller</th>
                        <th>Cupo</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($taller = $result_talleres->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($taller['nombre']); ?></td>
                        <td><?php echo $taller['inscritos'] . " / " . $taller['cupo_maximo']; ?></td>
                        <td>
                            <?php if ($taller['inscritos'] < $taller['cupo_maximo']): ?>
                                <form method="POST" action="talleres.php" style="display:inline;">
                                    <input type="hidden" name="taller_id" value="<?php echo $taller['id']; ?>">
                                    <button type="submit" class="btn-inscribir">Inscribirse</button>
                                </form>
                            <?php else: ?>
                                <span class="cupo-agotado">AGOTADO</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p><a href="index.php">Volver al inicio</a></p>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>