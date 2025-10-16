<?php
// admin.php (Versión con Gestión de Talleres Y Gestión de Números de Control)
session_start();
include 'db_config.php';

// 🔑 CLAVE DE ACCESO DEL ADMINISTRADOR
define('ADMIN_PASS', 'MiClaveSegura2025');

$error = "";
$gestion_mensaje_taller = "";
$gestion_mensaje_control = "";

// -----------------------------------------------------
// --- Lógica de Inicio de Sesión y Logout (Igual)
// -----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['clave'])) {
    if ($_POST['clave'] === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
    } else {
        $error = "Clave incorrecta.";
    }
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit();
}
// Redirección si no ha iniciado sesión (Mantener el código de login)
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // ... (El código HTML para el formulario de LOGIN va aquí) ...
    // Se recomienda mantener el HTML de login original para este bloque.
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Acceso Admin</title>
        <link rel="stylesheet" href="styles.css">
    </head>
    <body>
        <div class="container">
             <img src="logo_institucion.png" alt="Logo Institución" class="login-logo">
            <h2>Acceso de Administrador</h2>
            <form method="POST" action="admin.php" class="admin-form">
                <label for="clave">Clave de Acceso:</label>
                <input type="password" id="clave" name="clave" required>
                <button type="submit">Ingresar</button>
            </form>
            <?php if ($error): ?><p class="error-msg"><?php echo $error; ?></p><?php endif; ?>
            <p><a href="index.php">Volver al registro</a></p>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// -----------------------------------------------------
// --- Lógica de GESTIÓN DE TALLERES (Igual) -----------
// -----------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Lógica para AGREGAR TALLER
    if (isset($_POST['agregar_taller'])) {
        $nombre = $conn->real_escape_string(trim($_POST['nombre_taller']));
        $cupo = (int)$_POST['cupo_taller'];

        if (!empty($nombre) && $cupo > 0) {
            $sql_insert = "INSERT INTO talleres (nombre, cupo_maximo) VALUES ('$nombre', $cupo)";
            if ($conn->query($sql_insert) === TRUE) {
                $gestion_mensaje_taller = "✅ Taller '$nombre' agregado con éxito.";
            } else {
                $gestion_mensaje_taller = "❌ Error al agregar taller: " . $conn->error;
            }
        } else {
            $gestion_mensaje_taller = "❌ El nombre y el cupo son obligatorios.";
        }
    }

    // 2. Lógica para QUITAR TALLER
    if (isset($_POST['quitar_taller'])) {
        $taller_id = (int)$_POST['taller_id_eliminar'];
        $sql_check = "SELECT inscritos FROM talleres WHERE id = $taller_id";
        $result_check = $conn->query($sql_check);
        $taller_info = $result_check->fetch_assoc();

        if ($taller_info['inscritos'] > 0) {
            $gestion_mensaje_taller = "❌ Error: El taller tiene {$taller_info['inscritos']} inscripciones activas. Debes eliminar las inscripciones de este taller antes de eliminarlo.";
        } else {
            $sql_delete = "DELETE FROM talleres WHERE id = $taller_id";
            if ($conn->query($sql_delete) === TRUE) {
                $gestion_mensaje_taller = "✅ Taller ID $taller_id eliminado con éxito.";
            } else {
                $gestion_mensaje_taller = "❌ Error al eliminar taller: " . $conn->error;
            }
        }
    }
    
    // -----------------------------------------------------
    // --- Lógica de GESTIÓN DE NÚMEROS DE CONTROL (NUEVO)
    // -----------------------------------------------------
    
    // 3. Lógica para AGREGAR NÚMERO DE CONTROL
    if (isset($_POST['agregar_control'])) {
        $num_control_nuevo = $conn->real_escape_string(trim($_POST['num_control_nuevo']));
        
        if (!empty($num_control_nuevo)) {
            $sql_insert = "INSERT INTO estudiantes_validos (num_control) VALUES ('$num_control_nuevo')";
            if ($conn->query($sql_insert) === TRUE) {
                $gestion_mensaje_control = "✅ Número de Control '$num_control_nuevo' agregado con éxito y activado como acceso.";
            } else {
                // Error 1062 es para entrada duplicada (UNIQUE KEY)
                if ($conn->errno == 1062) {
                    $gestion_mensaje_control = "❌ Error: El Número de Control '$num_control_nuevo' ya existe en la lista de accesos.";
                } else {
                    $gestion_mensaje_control = "❌ Error al agregar Número de Control: " . $conn->error;
                }
            }
        } else {
            $gestion_mensaje_control = "❌ El Número de Control es obligatorio.";
        }
    }

    // 4. Lógica para QUITAR NÚMERO DE CONTROL
    if (isset($_POST['quitar_control'])) {
        $control_id_eliminar = (int)$_POST['control_id_eliminar'];
        $num_control = $conn->real_escape_string(trim($_POST['num_control_asociado']));

        // Es crucial verificar si este número de control ya está inscrito.
        $sql_check_inscripcion = "SELECT * FROM inscripciones WHERE num_control = '$num_control'";
        if ($conn->query($sql_check_inscripcion)->num_rows > 0) {
            $gestion_mensaje_control = "❌ Error: El estudiante con Control '$num_control' ya está inscrito en un taller. Eliminar su acceso ahora no deshará su inscripción.";
            // Si quieres que la eliminación sea más estricta, puedes forzar la eliminación aquí:
            // $conn->query("DELETE FROM inscripciones WHERE num_control = '$num_control'");
            // $gestion_mensaje_control .= "⚠️ Se eliminó su inscripción para poder quitar el acceso.";
        }
        
        // Se procede a eliminar el acceso (el registro en estudiantes_validos)
        $sql_delete = "DELETE FROM estudiantes_validos WHERE id = $control_id_eliminar";
        if ($conn->query($sql_delete) === TRUE) {
            $gestion_mensaje_control = "✅ Acceso (Número de Control: $num_control) eliminado con éxito.";
        } else {
            $gestion_mensaje_control = "❌ Error al eliminar acceso: " . $conn->error;
        }
    }
}

// -----------------------------------------------------
// --- Datos para la Vista (Recargar)
// -----------------------------------------------------

// Talleres
$sql_talleres_resumen = "SELECT id, nombre, inscritos, cupo_maximo FROM talleres ORDER BY nombre";
$result_talleres_eliminar = $conn->query($sql_talleres_resumen);
$result_talleres_resumen = $conn->query($sql_talleres_resumen);

// Números de Control Válidos
$sql_controles = "SELECT id, num_control FROM estudiantes_validos ORDER BY num_control";
$result_controles = $conn->query($sql_controles);
$total_controles = $result_controles->num_rows;

// Inscripciones
$sql_inscripciones = "SELECT i.num_control, t.nombre AS taller, i.fecha_inscripcion 
                      FROM inscripciones i JOIN talleres t ON i.taller_id = t.id
                      ORDER BY t.nombre, i.num_control";
$result_inscripciones = $conn->query($sql_inscripciones);
$total_inscritos = $result_inscripciones->num_rows;

// -----------------------------------------------------
// --- Vista HTML del Panel de Control
// -----------------------------------------------------
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Control Admin</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <h1>Panel de Control de Talleres 🛠️</h1>
        <div style="margin-top: 20px; text-align: right;">
    <p style="font-weight: bold; margin-bottom: 5px;">Opciones de Exportación (CSV/Excel):</p>
    <a href="export.php?type=accesos" class="btn-exportar">Descargar Lista de Accesos Válidos</a>
    <a href="export.php?type=inscritos" class="btn-exportar">Descargar Registros de Inscripción</a>
</div>
        <p class="admin-link"><a href="admin.php?logout=true">Cerrar Sesión</a></p>

        <?php if ($gestion_mensaje_taller): ?>
            <p class="<?php echo (strpos($gestion_mensaje_taller, '✅') !== false) ? 'success-msg' : 'error-msg'; ?>"><?php echo $gestion_mensaje_taller; ?></p>
        <?php endif; ?>
        <?php if ($gestion_mensaje_control): ?>
            <p class="<?php echo (strpos($gestion_mensaje_control, '✅') !== false) ? 'success-msg' : 'error-msg'; ?>"><?php echo $gestion_mensaje_control; ?></p>
        <?php endif; ?>

        <hr>
        
        <div class="gestion-seccion">
            <h2>Gestión de Accesos (Números de Control Válidos)</h2>
            <p>Total de accesos habilitados: <span style="font-weight: bold; color: var(--primary-color);"><?php echo $total_controles; ?></span></p>

            <h3>➕ Habilitar Nuevo Acceso</h3>
            <form method="POST" action="admin.php" class="form-inline">
                <input type="text" name="num_control_nuevo" placeholder="Ej: A2010150" required>
                <button type="submit" name="agregar_control">Habilitar Control</button>
            </form>
            
            <hr>

            <h3>➖ Quitar Acceso Existente</h3>
            <table class="admin-table detalle-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Número de Control</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($control = $result_controles->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $control['id']; ?></td>
                        <td><?php echo htmlspecialchars($control['num_control']); ?></td>
                        <td>
                            <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('¿Estás seguro de quitar el acceso al Control: <?php echo htmlspecialchars($control['num_control']); ?>? Esto impedirá su registro.');">
                                <input type="hidden" name="control_id_eliminar" value="<?php echo $control['id']; ?>">
                                <input type="hidden" name="num_control_asociado" value="<?php echo htmlspecialchars($control['num_control']); ?>">
                                <button type="submit" name="quitar_control" class="btn-eliminar">Quitar Acceso</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <hr>
        
        <div class="gestion-seccion">
            <h2>Gestión de Talleres (Agregar/Quitar)</h2>
            
            <h3>➕ Agregar Nuevo Taller</h3>
            <form method="POST" action="admin.php" class="form-inline">
                <input type="text" name="nombre_taller" placeholder="Nombre del Taller" required>
                <input type="number" name="cupo_taller" placeholder="Cupo (ej. 30)" required value="30" min="1" max="999">
                <button type="submit" name="agregar_taller">Agregar Taller</button>
            </form>
            
            <hr>

            <h3>➖ Quitar Taller Existente</h3>
            <table class="admin-table detalle-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Inscritos</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    while($taller = $result_talleres_eliminar->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $taller['id']; ?></td>
                        <td><?php echo htmlspecialchars($taller['nombre']); ?></td>
                        <td><?php echo $taller['inscritos']; ?></td>
                        <td>
                            <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('¿Estás seguro de quitar el taller: <?php echo htmlspecialchars($taller['nombre']); ?>? ¡Se perderán los datos si hay inscripciones!');">
                                <input type="hidden" name="taller_id_eliminar" value="<?php echo $taller['id']; ?>">
                                <button type="submit" name="quitar_taller" class="btn-eliminar">Quitar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <hr>

        <h2>Resumen de Cupos</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Taller</th>
                    <th>Inscritos</th>
                    <th>Cupo Máx.</th>
                    <th>Disponibles</th>
                </tr>
            </thead>
            <tbody>
                <?php while($taller = $result_talleres_resumen->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($taller['nombre']); ?></td>
                    <td><?php echo $taller['inscritos']; ?></td>
                    <td><?php echo $taller['cupo_maximo']; ?></td>
                    <td class="disponibles-cell" style="color: <?php echo ($taller['cupo_maximo'] - $taller['inscritos'] == 0) ? 'red' : 'green'; ?>;">
                        <?php echo $taller['cupo_maximo'] - $taller['inscritos']; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <hr>

        <h2>Detalle de Inscripciones (Total: <?php echo $total_inscritos; ?>)</h2>
        <table class="admin-table detalle-table">
            <thead>
                <tr>
                    <th>Número de Control</th>
                    <th>Taller Inscrito</th>
                    <th>Fecha de Registro</th>
                </tr>
            </thead>
            <tbody>
                <?php while($inscripcion = $result_inscripciones->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($inscripcion['num_control']); ?></td>
                    <td><?php echo htmlspecialchars($inscripcion['taller']); ?></td>
                    <td><?php echo $inscripcion['fecha_inscripcion']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
<?php $conn->close(); ?>