<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    echo "<script>alert('Acceso denegado. Solo para administradores.'); window.location='template.php?page=dashboard';</script>";
    exit();
}

$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) {
    die("Error: " . $conn->connect_error);
}

// Listar empleados y métodos de pago
$empleados = $conn->query("SELECT id_empleado, nombre FROM empleados ORDER BY nombre");
$pagos = $conn->query("SELECT num_pago, nombre FROM modo_pago");

// Captura de filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin    = $_GET['fecha_fin'] ?? date('Y-m-d');
$id_empleado  = $_GET['id_empleado'] ?? '';
$num_pago     = $_GET['num_pago'] ?? '';

$total = 0;
$cantidad = 0;
$facturas = [];

$sql = "SELECT f.id_factura, f.fecha_factura, f.monto, c.nombre AS cliente, e.nombre AS cajero, mp.nombre AS metodo
        FROM factura f
        JOIN cliente c ON f.id_cliente = c.id_cliente
        JOIN empleados e ON f.id_empleado = e.id_empleado
        JOIN modo_pago mp ON f.num_pago = mp.num_pago
        WHERE f.fecha_factura BETWEEN ? AND ?";

$params = [$fecha_inicio, $fecha_fin];
$types = "ss";

if (!empty($id_empleado)) {
    $sql .= " AND f.id_empleado = ?";
    $params[] = $id_empleado;
    $types .= "i";
}

if (!empty($num_pago)) {
    $sql .= " AND f.num_pago = ?";
    $params[] = $num_pago;
    $types .= "i";
}

$sql .= " ORDER BY f.fecha_factura DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $facturas[] = $row;
    $total += $row['monto'];
    $cantidad++;
}

$promedio = $cantidad > 0 ? $total / $cantidad : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes</title>
    <link rel="stylesheet" href="src/static/css/bootstrap.min.css">
    <style>
        body {
            background: #f8f9fa;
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

        .filtros {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
            justify-content: center;
        }

        .filtros select, .filtros input[type="date"] {
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid #ccc;
            min-width: 180px;
        }

        .filtros button {
            background-color: #007acc;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            cursor: pointer;
        }

        .filtros button:hover {
            background-color: #005f99;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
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

        .resumen {
            margin-top: 25px;
            font-size: 16px;
            font-weight: 500;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Reportes de Facturación</h2>

    <form method="GET" class="filtros">
        <input type="hidden" name="page" value="reportes">
        <input type="date" name="fecha_inicio" value="<?= $fecha_inicio ?>" required>
        <input type="date" name="fecha_fin" value="<?= $fecha_fin ?>" required>

        <select name="id_empleado">
            <option value="">Todos los cajeros</option>
            <?php while ($e = $empleados->fetch_assoc()): ?>
                <option value="<?= $e['id_empleado'] ?>" <?= ($e['id_empleado'] == $id_empleado) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($e['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="num_pago">
            <option value="">Todos los métodos</option>
            <?php while ($m = $pagos->fetch_assoc()): ?>
                <option value="<?= $m['num_pago'] ?>" <?= ($m['num_pago'] == $num_pago) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit">Consultar</button>
    </form>

    <?php if ($facturas): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Cajero</th>
                    <th>Método</th>
                    <th>Monto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($facturas as $f): ?>
                    <tr>
                        <td><?= $f['id_factura'] ?></td>
                        <td><?= $f['fecha_factura'] ?></td>
                        <td><?= htmlspecialchars($f['cliente']) ?></td>
                        <td><?= htmlspecialchars($f['cajero']) ?></td>
                        <td><?= htmlspecialchars($f['metodo']) ?></td>
                        <td>$<?= number_format($f['monto'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="resumen">
            <p>Total facturado: <strong>$<?= number_format($total, 2) ?></strong></p>
            <p>Número de facturas: <strong><?= $cantidad ?></strong></p>
            <p>Promedio por factura: <strong>$<?= number_format($promedio, 2) ?></strong></p>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No se encontraron datos para los filtros aplicados.</div>
    <?php endif; ?>
</div>
</body>
</html>
