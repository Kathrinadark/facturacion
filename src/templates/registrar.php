<?php
// Conexión a la base de datos
$host = "localhost";
$usuario = "root";
$contrasena = "";
$base_datos = "facturacion";

$conn = new mysqli($host, $usuario, $contrasena, $base_datos);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $cedula = $_POST['cedula'];
    $direccion = $_POST['direccion'];
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $telefono = $_POST['telefono'];
    $email = $_POST['email'];

    $fecha_actual = new DateTime();
    $fecha_nac = new DateTime($fecha_nacimiento);
    $edad = $fecha_actual->diff($fecha_nac)->y;

    if ($edad < 18) {
        $mensaje = "❌ Debes tener al menos 18 años para registrarte.";
    } else {
        $sql = "INSERT INTO cliente (cedula, nombre, apellido, direccion, fecha_nacimiento, telefono, email)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issssis", $cedula, $nombre, $apellido, $direccion, $fecha_nacimiento, $telefono, $email);

        if ($stmt->execute()) {
            $mensaje = "✅ Registro exitoso. Cliente registrado correctamente.";
        } else {
            $mensaje = "❌ Error al registrar: " . $stmt->error;
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Cliente</title>
    <style>
        .registro-container {
            max-width: 600px;
            background-color: #fff;
            margin: 40px auto;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #111;
            margin-bottom: 25px;
        }

        label {
            font-weight: bold;
            color: #111;
        }

        input[type="text"],
        input[type="date"],
        input[type="email"] {
            width: 100%;
            padding: 10px 12px;
            margin: 8px 0 16px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #f9f9f9;
            color: #000;
        }

        input[type="submit"] {
            width: 100%;
            background-color: #333;
            color: #fff;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        input[type="submit"]:hover {
            background-color: #111;
        }

        .mensaje {
            background-color: #e9ecef;
            padding: 12px;
            border-left: 5px solid #6c757d;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
            color: #333;
            text-align: center;
        }

        @media (max-width: 600px) {
            .registro-container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="registro-container">
        <h2>Registro de Cliente</h2>

        <?php if (!empty($mensaje)) : ?>
            <div class="mensaje"><?php echo $mensaje; ?></div>
        <?php endif; ?>

        <form action="" method="post">
            <label for="cedula">Cédula:</label>
            <input type="text" id="cedula" name="cedula" required>

            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" required>

            <label for="apellido">Apellido:</label>
            <input type="text" id="apellido" name="apellido" required>

            <label for="direccion">Dirección:</label>
            <input type="text" id="direccion" name="direccion" required>

            <label for="fecha_nacimiento">Fecha de Nacimiento:</label>
            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" required>

            <label for="telefono">Teléfono:</label>
            <input type="text" id="telefono" name="telefono" required pattern="\d{7,15}">

            <label for="email">Correo electrónico:</label>
            <input type="email" id="email" name="email" required>

            <input type="submit" value="Registrar Cliente">
        </form>
    </div>
</body>
</html>
