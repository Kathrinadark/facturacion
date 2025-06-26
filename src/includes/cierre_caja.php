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

// 🚨 GUARDAR CIERRE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['guardar_cierre'])) {
    $id_empleado_cierre = $_POST['id_empleado_cierre'];
    $fecha_cierre = $_POST['fecha_cierre'];
    $total_cierre = $_POST['total_cierre'];
    $cantidad_cierre = $_POST['cantidad_cierre'];

    $verifica = $conn->prepare("SELECT id_cierre FROM cierre_caja WHERE id_empleado = ? AND fecha = ?");
    $verifica->bind_param("is", $id_empleado_cierre, $fecha_cierre);
    $verifica->execute();
    $verifica->store_result();

    if ($verifica->num_rows === 0) {
        $guardar = $conn->prepare("INSERT INTO cierre_caja (id_empleado, fecha, total, cantidad_facturas) VALUES (?, ?, ?, ?)");
        $guardar->bind_param("isdi", $id_empleado_cierre, $fecha_cierre, $total_cierre, $cantidad_cierre);
        $guardar->execute();
        echo "<script>alert('✅ Cierre de caja guardado con éxito.'); window.location='template.php?page=cierre_caja';</script>";
        exit();
    } else {
        echo "<script>alert('⚠️ Ya se hizo el cierre para ese cajero ese día.');</script>";
    }
}

// 🔍 Obtener filtros
$fecha = $_GET['fecha'] ?? date('Y-m-d');
$id_empleado = $_GET['id_empleado'] ?? '';

// Cajeros
$empleados = $conn->query("SELECT id_empleado, nombre FROM empleados ORDER BY nombre ASC");

// Si se seleccionó cajero y fecha
$total = 0;
$cantidad = 0;
$facturas = [];

if ($id_empleado && $fecha) {
    $stmt = $conn->prepare("
        SELECT f.id_factura, f.fecha_factura, f.monto, c.nombre AS cliente
        FROM factura f
        JOIN cliente c ON f.id_cliente = c.id_cliente
        WHERE f.id_empleado = ? AND f.fecha_factura = ?
        ORDER BY f.id_factura DESC
    ");
    $stmt->bind_param("is", $id_empleado, $fecha);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($row = $resultado->fetch_assoc()) {
        $facturas[] = $row;
        $total += $row['monto'];
        $cantidad++;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cierre de Caja</title>
    <link href="src/static/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .container {
            max-width: 1000px;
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
            min-width: 200px;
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

        .total {
            text-align: right;
            margin-top: 20px;
            font-size: 18px;
            font-weight: bold;
        }

        .btn-confirmar {
            margin-top: 20px;
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .btn-confirmar:hover {
            background-color: #1e7e34;
        }
    </style>
</head>

<body>
<div class="container">
    <h2>Cierre de Caja</h2>

    <form method="GET" class="filtros">
        <input type="hidden" name="page" value="cierre_caja">
        <select name="id_empleado" required>
            <option value="">-- Seleccionar Cajero --</option>
            <?php while ($emp = $empleados->fetch_assoc()): ?>
                <option value="<?= $emp['id_empleado'] ?>" <?= ($emp['id_empleado'] == $id_empleado) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($emp['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <input type="date" name="fecha" value="<?= $fecha ?>" required>
        <button type="submit">Consultar</button>
    </form>

    <?php if ($facturas): ?>
        <table>
            <thead>
                <tr>
                    <th>Factura #</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Monto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($facturas as $f): ?>
                    <tr>
                        <td><?= $f['id_factura'] ?></td>
                        <td><?= htmlspecialchars($f['cliente']) ?></td>
                        <td><?= $f['fecha_factura'] ?></td>
                        <td>$<?= number_format($f['monto'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">
            Total: $<?= number_format($total, 2) ?> | Facturas: <?= $cantidad ?>
        </div>

        <form method="POST">
            <input type="hidden" name="guardar_cierre" value="1">
            <input type="hidden" name="fecha_cierre" value="<?= $fecha ?>">
            <input type="hidden" name="id_empleado_cierre" value="<?= $id_empleado ?>">
            <input type="hidden" name="total_cierre" value="<?= $total ?>">
            <input type="hidden" name="cantidad_cierre" value="<?= $cantidad ?>">
            <button type="submit" class="btn-confirmar">✅ Confirmar Cierre de Caja</button>
        </form>
    <?php elseif ($id_empleado && $fecha): ?>
        <div class="alert alert-warning mt-3">No hay facturas para este cajero en esta fecha.</div>
    <?php endif; ?>
</div>
</body>
<h3 style="color: #007acc;">📄 Historial de Cierres Realizados</h3>

<?php
$cierres = $conn->query("
    SELECT c.id_cierre, c.fecha, c.total, c.cantidad_facturas, c.creado_en, e.nombre AS cajero
    FROM cierre_caja c
    JOIN empleados e ON c.id_empleado = e.id_empleado
    ORDER BY c.fecha DESC, c.id_cierre DESC
");
?>

<?php if ($cierres->num_rows > 0): ?>
    <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
        <thead style="background-color: #333; color: white;">
            <tr>
                <th style="padding: 10px;">#</th>
                <th style="padding: 10px;">Cajero</th>
                <th style="padding: 10px;">Fecha</th>
                <th style="padding: 10px;">Total</th>
                <th style="padding: 10px;">Facturas</th>
                <th style="padding: 10px;">Registrado</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($fila = $cierres->fetch_assoc()): ?>
                <tr style="text-align: center; background-color: <?= ($fila['fecha'] == date('Y-m-d')) ? '#e6f7ff' : '#f9f9f9' ?>;">
                    <td style="padding: 10px;"><?= $fila['id_cierre'] ?></td>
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
    <p style="text-align: center; font-style: italic;">Aún no hay cierres registrados.</p>
<?php endif; ?>

</html>
