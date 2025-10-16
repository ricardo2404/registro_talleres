<?php
// index.php
session_start();
include 'db_config.php';

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['num_control'])) {
    $num_control = $conn->real_escape_string($_POST['num_control']);

    // 1. 🔑 Verificar que el Número de Control EXISTA en la lista de estudiantes válidos
    $sql_valido = "SELECT num_control FROM estudiantes_validos WHERE num_control = '$num_control'";
    $result_valido = $conn->query($sql_valido);

    if ($result_valido->num_rows == 0) {
        $mensaje = "❌ Error. El número de control **$num_control** no es válido o no existe en el sistema.";
    } else {
        // 2. 🚫 Verificar si el estudiante ya está registrado y OBTENER el nombre del taller.
        $sql_check_inscripcion = "
            SELECT t.nombre 
            FROM inscripciones i 
            JOIN talleres t ON i.taller_id = t.id
            WHERE i.num_control = '$num_control'
        ";
        $result_check_inscripcion = $conn->query($sql_check_inscripcion);

        if ($result_check_inscripcion->num_rows > 0) {
            // El estudiante YA está registrado. Obtenemos el nombre del taller.
            $inscripcion = $result_check_inscripcion->fetch_assoc();
            $taller_registrado = htmlspecialchars($inscripcion['nombre']);
            
            // Generamos el mensaje de error mejorado
            $mensaje = "❌ ¡Error! El número de control **$num_control** ya tiene un registro. Estás inscrito en el taller: **$taller_registrado**.";
        } else {
            // 3. ✅ Número válido y no inscrito: Permitir el acceso.
            $_SESSION['num_control'] = $num_control;
            header("Location: talleres.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Talleres</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="login-body">
    <div class="header-band"></div> <div class="login-container">
        <div class="login-header">
            <img src="logo_institucion.png" alt="Logo Institución" class="login-logo">
            <h2>Registro Talleres</h2>
        </div>

        <form method="POST" action="index.php" class="login-form">
            <input type="text" id="num_control" name="num_control" placeholder="Número de Control" required>
            <button type="submit">Ingresar</button>
        </form>

        <?php if ($mensaje): ?>
            <p class="error-msg"><?php echo $mensaje; ?></p>
        <?php endif; ?>

        <div class="login-footer">
            <a href="admin.php">Acceso Administrador</a>
            </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>