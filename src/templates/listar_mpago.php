<?php

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    echo "<script>alert('Acceso denegado'); window.location='template.php?page=dashboard_cajero';</script>";
    exit();
}

require 'conexion.php';

$sql = "SELECT * FROM modo_pago ORDER BY num_pago ASC";
$resultado = $mysqli->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Métodos de Pago</title>
    <link href="../static/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(to right, #f0f8ff, #eaf1ff);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            margin: 40px auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            max-width: 1000px;
        }
        h2 {
            text-align: center;
            font-weight: bold;
            margin-bottom: 30px;
        }
        .btn-crear {
            background: linear-gradient(135deg, #000, #333);
            color: white;
            font-weight: bold;
            padding: 10px 20px;
            border: none;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
        }
        .btn-crear:hover {
            transform: scale(1.05);
            background-color: #111;
        }
        .table {
            margin-top: 20px;
            border-radius: 10px;
            overflow: hidden;
        }
        .table thead {
            background-color: #000;
            color: white;
        }
        .table th, .table td {
            text-align: center;
            vertical-align: middle;
            padding: 12px;
            font-size: 14px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Métodos de Pago Registrados</h2>

    <div class="text-end mb-3">
        <a href="template.php?page=registrar_mpago" class="btn-crear">+ Nuevo Método</a>
    </div>

    <?php if ($resultado->num_rows > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre del Método</th>
                    <th>Detalles</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?= $fila['num_pago'] ?></td>
                        <td><?= htmlspecialchars($fila['nombre']) ?></td>
                        <td><?= htmlspecialchars($fila['otros_detalles']) ?: 'Sin detalles' ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info text-center">No hay métodos de pago registrados aún.</div>
    <?php endif; ?>
</div>
</body>
</html>
<?php $mysqli->close(); ?>
