<?php

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    echo "<script>alert('Acceso denegado'); window.location='template.php?page=dashboard_cajero';</script>";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $conn = new mysqli("localhost", "root", "", "facturacion");
    if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

    $nombre = trim($_POST["nombre"]);
    $detalles = trim($_POST["otros_detalles"]);

    if (!empty($nombre)) {
        $stmt = $conn->prepare("INSERT INTO modo_pago (nombre, otros_detalles) VALUES (?, ?)");
        $stmt->bind_param("ss", $nombre, $detalles);
        if ($stmt->execute()) {
            echo "<script>alert('Método de pago registrado exitosamente'); window.location='template.php?page=registrar_pago';</script>";
        } else {
            echo "<script>alert('Error al registrar el método');</script>";
        }
        $stmt->close();
    } else {
        echo "<script>alert('El nombre del método es obligatorio');</script>";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Método de Pago</title>
    <link href="../static/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(to right, #f0f8ff, #e6ecf9);
            font-family: 'Segoe UI', sans-serif;
            color: #333;
            margin: 0;
            padding: 0;
        }

        .container {
            margin: 60px auto;
            background: #fff;
            padding: 40px 60px;
            border-radius: 20px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
            max-width: 800px;
        }

        h2 {
            text-align: center;
            font-weight: bold;
            margin-bottom: 40px;
            color: #000;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-control {
            border-radius: 12px;
            padding: 12px;
            border: 1px solid #ccc;
            font-size: 15px;
            width: 100%;
            box-sizing: border-box;
        }

        textarea.form-control {
            height: 120px;
            resize: none;
        }

        .btn-dark {
            background: linear-gradient(135deg, #000000, #2d2d2d);
            border: none;
            border-radius: 10px;
            font-weight: bold;
            padding: 10px 28px;
            color: white;
        }

        .btn-dark:hover {
            background: linear-gradient(135deg, #1b1b1b, #3b3b3b);
        }

        .btn-secondary {
            border-radius: 10px;
            padding: 10px 25px;
            font-weight: bold;
        }

        .botones {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }

        @media (max-width: 576px) {
            .container {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Registrar Método de Pago</h2>
    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label">Nombre del método *</label>
            <input type="text" name="nombre" class="form-control" required placeholder="Ej: Efectivo, Nequi, Tarjeta de crédito">
        </div>
        <div class="form-group">
            <label class="form-label">Otros detalles (opcional)</label>
            <textarea name="otros_detalles" class="form-control" placeholder="Ej: QR, banco, cuenta, instrucciones..."></textarea>
        </div>
        <div class="botones">
            <button type="submit" class="btn btn-dark">Registrar</button>
            <a href="template.php?page=dashboard_cajero" class="btn btn-secondary">Volver</a>
        </div>
    </form>
</div>
</body>
</html>
