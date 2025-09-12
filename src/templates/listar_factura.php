<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$rol = $_SESSION['rol'] ?? '';

$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

$metodos = $conn->query("SELECT num_pago, nombre FROM modo_pago");

$ver_anuladas = isset($_GET['ver_anuladas']) && $_GET['ver_anuladas'] === '1';
$filtros = $ver_anuladas ? ["factura.estado = 'anulada'"] : ["factura.estado != 'anulada'"];

$parametros = [];
$tipos = "";

$por_pagina = 10;
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$inicio = ($pagina - 1) * $por_pagina;

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if (!empty($_GET["cliente_busqueda"])) {
        $filtros[] = "(cliente.nombre LIKE ? OR cliente.email LIKE ?)";
        $busqueda = '%' . $_GET["cliente_busqueda"] . '%';
        $parametros[] = $busqueda;
        $parametros[] = $busqueda;
        $tipos .= "ss";
    }
    if (!empty($_GET["metodo_pago_id"])) {
        $filtros[] = "factura.num_pago = ?";
        $parametros[] = $_GET["metodo_pago_id"];
        $tipos .= "i";
    }
    if (!empty($_GET["fecha_inicio"])) {
        $filtros[] = "factura.fecha_factura = ?";
        $parametros[] = $_GET["fecha_inicio"];
        $tipos .= "s";
    }

    $count_sql = "
        SELECT COUNT(*) AS total
        FROM factura
        JOIN cliente ON factura.id_cliente = cliente.id_cliente
        JOIN modo_pago ON factura.num_pago = modo_pago.num_pago
        LEFT JOIN empleados ON factura.id_empleado = empleados.id_empleado
        WHERE " . implode(" AND ", $filtros);
    $stmt_count = $conn->prepare($count_sql);
    if (!empty($parametros)) $stmt_count->bind_param($tipos, ...$parametros);
    $stmt_count->execute();
    $total_filas = $stmt_count->get_result()->fetch_assoc()['total'];
    $total_paginas = ceil($total_filas / $por_pagina);

    $sql = "
        SELECT factura.id_factura, factura.fecha_factura, factura.monto,
               cliente.nombre AS cliente, modo_pago.nombre AS metodo,
               empleados.nombre AS cajero
        FROM factura
        JOIN cliente ON factura.id_cliente = cliente.id_cliente
        JOIN modo_pago ON factura.num_pago = modo_pago.num_pago
        LEFT JOIN empleados ON factura.id_empleado = empleados.id_empleado
        WHERE " . implode(" AND ", $filtros) . "
        ORDER BY factura.fecha_factura DESC
        LIMIT ?, ?";
    if (!empty($parametros)) {
        $tipos_paginacion = $tipos . "ii";
        $parametros_paginacion = array_merge($parametros, [$inicio, $por_pagina]);
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($tipos_paginacion, ...$parametros_paginacion);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $inicio, $por_pagina);
    }
    $stmt->execute();
    $resultado = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Facturas</title>
    <link href="../static/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(to bottom, #f0f8ff, rgb(253, 253, 253));
            font-family: 'Segoe UI', sans-serif;
            color: rgb(12, 12, 12);
            margin: 0;
            padding: 0;
        }

        .container {
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            width: 95%;
            max-width: 1400px;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            font-weight: bold;
            color: rgb(0, 0, 0);
        }

        .top-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-bottom: 25px;
        }

        .top-bar form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }

        .top-bar input[type="text"],
        .top-bar input[type="date"],
        .top-bar select {
            padding: 8px;
            border-radius: 8px;
            border: 1px solid #ccc;
            min-width: 150px;
        }

        .top-bar .btn {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-dark {
            background: linear-gradient(135deg, #000000, #2b2b2b);
            color: white;
            border: none;
        }

        .btn-dark:hover {
            background: linear-gradient(135deg, #222, #444);
        }

        .btn-outline-danger {
            background: linear-gradient(135deg, #000000, #2b2b2b);
            border: 2px solid rgb(15, 15, 15);
            color: rgb(247, 247, 247);
            background-color: transparent;
        }

        .btn-outline-danger:hover {
            background: linear-gradient(135deg,rgb(226, 15, 15), #2b2b2b);
        }

        .btn-success {
            background: linear-gradient(135deg,rgb(7, 7, 7),rgb(5, 5, 5));
            color: white;
        }

        .table {
            background-color: #fff;
            border-radius: 10px;
            overflow: hidden;
            width: 100%;
        }

        .table thead {
            background-color: rgb(0, 0, 0);
            color: white;
        }

        .table th, .table td {
            text-align: center;
            vertical-align: middle;
            padding: 10px;
            font-size: 14px;
        }

        .paginacion {
            margin-top: 25px;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .paginacion a {
            padding: 8px 12px;
            background-color: #e5e7eb;
            border-radius: 8px;
            text-decoration: none;
            color: #111827;
            font-weight: 500;
        }

        .paginacion a.actual {
            background-color: #111827;
            color: white;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="container mt-4">
    <h2>Lista de Facturas <?= $ver_anuladas ? '(Anuladas)' : '' ?></h2>

    <div class="top-bar">
        <form method="GET">
            <input type="hidden" name="page" value="listar_factura">
            <?php if ($ver_anuladas): ?>
                <input type="hidden" name="ver_anuladas" value="1">
            <?php endif; ?>
            <input type="text" name="cliente_busqueda" placeholder="Nombre o correo" value="<?= $_GET['cliente_busqueda'] ?? '' ?>">
            <select name="metodo_pago_id">
                <option value="">Todos</option>
                <?php while ($row = $metodos->fetch_assoc()): ?>
                    <option value="<?= $row['num_pago'] ?>" <?= (isset($_GET['metodo_pago_id']) && $_GET['metodo_pago_id'] == $row['num_pago']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['nombre']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <input type="date" name="fecha_inicio" value="<?= $_GET['fecha_inicio'] ?? '' ?>">
            <button type="submit" class="btn btn-dark">Filtrar</button>
        </form>

        <a href="template.php?page=registrar_factura" class="btn btn-success">+ Nueva factura</a>

        <?php if ($rol === 'administrador'): ?>
            <a href="template.php?page=listar_factura<?= $ver_anuladas ? '' : '&ver_anuladas=1' ?>" class="btn btn-outline-danger">
                <?= $ver_anuladas ? '← Volver a facturas' : 'Ver anuladas' ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if (isset($resultado) && $resultado->num_rows > 0): ?>
        <table class="table table-bordered text-center">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Método</th>
                    <th>Fecha</th>
                    <th>Monto</th>
                    <th>Cajero</th>
                    <?php if ($rol === 'administrador' && !$ver_anuladas): ?>
                        <th>Acciones</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php while ($f = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?= $f['id_factura'] ?></td>
                        <td><?= htmlspecialchars($f['cliente']) ?></td>
                        <td><?= htmlspecialchars($f['metodo']) ?></td>
                        <td><?= $f['fecha_factura'] ?></td>
                        <td><?= "COP $" . number_format($f['monto'], 0, ",", ".") ?></td>
                        <td><?= htmlspecialchars($f['cajero'] ?? 'Desconocido') ?></td>

                        <?php if ($rol === 'administrador' && !$ver_anuladas): ?>
                            <td>
                                <!-- Botón Cartera SOLO si en_cartera = 1 -->
                                <?php if (isset($f['en_cartera']) && $f['en_cartera'] == 1): ?>
                                    <a href="template.php?page=registrar_cartera&id_factura=<?= $f                     ['id_factura'] ?>" 
                                    class="btn btn-sm btn-primary" 
                                    title="Crear cartera para esta factura">💰 Cartera</a>
                                <?php endif; ?>

                                <!-- Botón Anular -->
                                <a href="template.php?page=anular_factura&id=<?= $f['id_factura'] ?>" 
                                class="btn btn-sm btn-danger"
                                onclick="return confirm('¿Deseas anular esta factura?')" 
                                title="Anular factura">🗑 Anular</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
            </tbody>

        </table>

        <div class="paginacion">
            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                <a href="template.php?page=listar_factura&pagina=<?= $i ?><?= $ver_anuladas ? '&ver_anuladas=1' : '' ?><?= isset($_GET['cliente_busqueda']) ? '&cliente_busqueda=' . urlencode($_GET['cliente_busqueda']) : '' ?><?= isset($_GET['metodo_pago_id']) ? '&metodo_pago_id=' . urlencode($_GET['metodo_pago_id']) : '' ?><?= isset($_GET['fecha_inicio']) ? '&fecha_inicio=' . urlencode($_GET['fecha_inicio']) : '' ?>"
                   class="<?= ($i == $pagina) ? 'actual' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">No se encontraron facturas.</div>
    <?php endif; ?>
</div>
<?php $conn->close(); ?>
</body>
</html>