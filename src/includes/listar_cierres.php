<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    echo "<script>alert('Acceso denegado'); window.location='template.php?page=dashboard';</script>";
    exit();
}

$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) {
    die("Error: " . $conn->connect_error);
}

// Obtener empleados
$empleados = $conn->query("SELECT id_empleado, nombre FROM empleados");

// Filtros
$fecha = $_GET['fecha'] ?? '';
$id_empleado = $_GET['id_empleado'] ?? '';

$sql = "
    SELECT c.id_cierre, c.fecha, c.total, c.cantidad_facturas, c.creado_en,
           e.nombre AS cajero
    FROM cierre_caja c
    JOIN empleados e ON c.id_empleado = e.id_empleado
    WHERE 1=1
";

$params = [];
$types = '';

if (!empty($id_empleado)) {
    $sql .= " AND c.id_empleado = ?";
    $params[] = $id_empleado;
    $types .= 'i';
}

if (!empty($fecha)) {
    $sql .= " AND c.fecha = ?";
    $params[] = $fecha;
    $types .= 's';
}

$sql .= " ORDER BY c.fecha DESC, c.id_cierre DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resultado = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Cierres</title>
    <link href="src/static/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f9f9f9;
            font-family: 'Segoe UI', sans-serif;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #007acc;
            margin-bottom: 30px;
        }

        form.filtros {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        form.filtros select, form.filtros input[type="date"] {
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            min-width: 200px;
        }

        .btn-filtrar {
            background-color: #007acc;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            cursor: pointer;
        }

        .btn-filtrar:hover {
            background-color: #005f99;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table thead {
            background-color: #333;
            color: white;
        }

        table th, table td {
            padding: 10px;
            text-align: center;
        }

        table tbody tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .sin-resultados {
            margin-top: 20px;
            text-align: center;
            font-style: italic;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Historial de Cierres de Caja</h2>

    <form method="GET" class="filtros">
        <input type="hidden" name="page" value="listar_cierres">
        <select name="id_empleado">
            <option value="">Todos los cajeros</option>
            <?php while ($e = $empleados->fetch_assoc()): ?>
                <option value="<?= $e['id_empleado'] ?>" <?= ($id_empleado == $e['id_empleado']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($e['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <input type="date" name="fecha" value="<?= $fecha ?>">
        <button type="submit" class="btn-filtrar">Filtrar</button>
    </form>

    <?php if ($resultado->num_rows > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Cierre #</th>
                    <th>Cajero</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Facturas</th>
                    <th>Registrado el</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?= $fila['id_cierre'] ?></td>
                        <td><?= htmlspecialchars($fila['cajero']) ?></td>
                        <td><?= $fila['fecha'] ?></td>
                        <td>$<?= number_format($fila['total'], 2) ?></td>
                        <td><?= $fila['cantidad_facturas'] ?></td>
                        <td><?= $fila['creado_en'] ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="sin-resultados">No se encontraron cierres con esos filtros.</div>
    <?php endif; ?>
</div>
</body>
</html>
