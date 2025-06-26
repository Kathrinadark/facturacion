<?php
session_start();

$conexion = new mysqli("localhost", "root", "", "facturacion");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $correo = $_POST['correo'];
    $contrasena = $_POST['contrasena'];

    $stmt = $conexion->prepare("SELECT * FROM empleados WHERE correo = ? AND contrasena = ?");
    $stmt->bind_param("ss", $correo, $contrasena);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $usuario = $resultado->fetch_assoc();

        // Variables de sesión originales
        $_SESSION['usuario'] = $usuario['correo'];
        $_SESSION['rol'] = $usuario['rol'];

        // ✅ Variables de sesión agregadas
        $_SESSION['id_empleado'] = $usuario['id_empleado'];
        $_SESSION['nombre_empleado'] = $usuario['nombre'];

        if ($usuario['rol'] === 'administrador') {
            header("Location: template.php?page=dashboard");
        } else {
            header("Location: template.php?page=dashboard_cajero");
        }
        exit();
    } else {
        echo "<script>alert('Correo o contraseña incorrectos'); window.location='login.php';</script>";
    }

    $stmt->close();
    $conexion->close();
} else {
    header("Location: login.php");
    exit();
}
