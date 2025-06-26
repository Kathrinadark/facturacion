<?php
$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$clientes = $conn->query("SELECT id_cliente, nombre FROM cliente");
$metodos = $conn->query("SELECT num_pago, nombre FROM modo_pago");

$filtros = [];
$parametros = [];
$tipos = "";

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if (!empty($_GET["cliente_id"])) {
        $filtros[] = "factura.id_cliente = ?";
        $parametros[] = $_GET["cliente_id"];
        $tipos .= "i";
    }

    if (!empty($_GET["metodo_pago_id"])) {
        $filtros[] = "factura.num_pago = ?";
        $parametros[] = $_GET["metodo_pago_id"];
        $tipos .= "i";
    }

    if (!empty($_GET["fecha_inicio"]) && !empty($_GET["fecha_fin"])) {
        $filtros[] = "factura.fecha_factura BETWEEN ? AND ?";
        $parametros[] = $_GET["fecha_inicio"];
        $parametros[] = $_GET["fecha_fin"];
        $tipos .= "ss";
    }

    // ✅ CAMBIO: se agrega el nombre del cajero (empleado)
    $sql = "
        SELECT factura.id_factura, factura.fecha_factura, factura.monto,
               cliente.nombre AS cliente, modo_pago.nombre AS metodo,
               empleados.nombre AS cajero
        FROM factura
        JOIN cliente ON factura.id_cliente = cliente.id_cliente
        JOIN modo_pago ON factura.num_pago = modo_pago.num_pago
        LEFT JOIN empleados ON factura.id_empleado = empleados.id_empleado
    ";

    if (!empty($filtros)) {
        $sql .= " WHERE " . implode(" AND ", $filtros);
    }

    $sql .= " ORDER BY factura.fecha_factura DESC";

    $stmt = $conn->prepare($sql);
    if (!empty($parametros)) {
        $stmt->bind_param($tipos, ...$parametros);
    }
    $stmt->execute();
    $resultado = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Facturas</title>
    <link href="../static/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(to bottom, #f0f8ff, #cceeff);
            font-family: 'Segoe UI', sans-serif;
            color: #003344;
            margin: 0;
            padding: 0;
        }

        .container {
            margin-top: 40px;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #007acc;
        }

        .btn-contenedor {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .boton-registro {
            background: linear-gradient(135deg, #007acc, #00bfff);
            color: white;
            font-weight: bold;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
        }

        .boton-registro:hover {
            background: linear-gradient(135deg, #005f99, #0099cc);
            transform: scale(1.05);
            color: white;
        }

        .table {
            background-color: #fff;
            border-radius: 10px;
            overflow: hidden;
            width: 100%;
        }

        .table thead {
            background-color: #0099cc;
            color: white;
        }

        .table th, .table td {
            text-align: center;
            vertical-align: middle;
            padding: 10px;
            font-size: 14px;
        }

        form.filtro-form label {
            margin-right: 10px;
        }

        form.filtro-form select, form.filtro-form input[type="date"] {
            margin-right: 20px;
            padding: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .btn-filtro {
            background-color: #007acc;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-filtro:hover {
            background-color: #005f99;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Lista de Facturas</h2>

    <div class="btn-contenedor">
        <form method="GET" class="filtro-form">
            <input type="hidden" name="page" value="listar_factura">
            <label>Cliente:</label>
            <select name="cliente_id">
                <option value="">Todos</option>
                <?php while ($row = $clientes->fetch_assoc()): ?>
                    <option value="<?= $row['id_cliente'] ?>" <?= (isset($_GET['cliente_id']) && $_GET['cliente_id'] == $row['id_cliente']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['nombre']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Método de Pago:</label>
            <select name="metodo_pago_id">
                <option value="">Todos</option>
                <?php while ($row = $metodos->fetch_assoc()): ?>
                    <option value="<?= $row['num_pago'] ?>" <?= (isset($_GET['metodo_pago_id']) && $_GET['metodo_pago_id'] == $row['num_pago']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['nombre']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Día:</label>
            <input type="date" name="fecha_inicio" value="<?= $_GET['fecha_inicio'] ?? '' ?>">

            <button type="submit" class="btn-filtro">Filtrar</button>
        </form>

        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'cajero'): ?>
            <a href="?page=registrar_factura" class="boton-registro">Registrar nueva factura</a>
        <?php endif; ?>

    </div>

    <?php if (isset($resultado) && $resultado->num_rows > 0): ?>
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Método</th>
                    <th>Fecha</th>
                    <th>Monto</th>
                    <th>Cajero</th> <!-- ✅ NUEVA COLUMNA -->
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?= $fila['id_factura'] ?></td>
                        <td><?= htmlspecialchars($fila['cliente']) ?></td>
                        <td><?= htmlspecialchars($fila['metodo']) ?></td>
                        <td><?= $fila['fecha_factura'] ?></td>
                        <td>$<?= number_format($fila['monto'], 2) ?></td>
                        <td><?= htmlspecialchars($fila['cajero'] ?? 'Desconocido') ?></td> <!-- ✅ MOSTRAR CAJERO -->
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info mt-3">No se encontraron facturas con esos filtros.</div>
    <?php endif; ?>
</div>
<?php $conn->close(); ?>
</body>
</html>
