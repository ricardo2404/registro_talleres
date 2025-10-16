<?php
// db_config.php

// 🔔 CAMBIA estos valores por los de tu servidor MySQL.
// Por defecto, XAMPP usa 'root' sin contraseña.
$servername = "localhost";
$username = "root"; // Tu usuario de la base de datos
$password = "";     // Tu contraseña (déjala vacía si usas XAMPP por defecto)
$dbname = "registro_talleres"; // El nombre de la BD que crearás en phpMyAdmin

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
$conn->set_charset("utf8");
?>