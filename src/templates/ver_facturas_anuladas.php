<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$rol = $_SESSION['rol'] ?? '';

$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

$metodos = $conn->query("SELECT num_pago, nombre FROM modo_pago");

$filtros = ["factura.estado = 'anulada'"];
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
    <title>Facturas Anuladas</title>
    <link href="../static/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2 class="text-center mb-4 text-danger">Facturas Anuladas</h2>

    <div class="mb-3 d-flex justify-content-between">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="page" value="ver_facturas_anuladas">
            <input type="text" name="cliente_busqueda" placeholder="Cliente o correo" value="<?= $_GET['cliente_busqueda'] ?? '' ?>" class="form-control" />
            <select name="metodo_pago_id" class="form-select">
                <option value="">Todos</option>
                <?php while ($row = $metodos->fetch_assoc()): ?>
                    <option value="<?= $row['num_pago'] ?>" <?= (isset($_GET['metodo_pago_id']) && $_GET['metodo_pago_id'] == $row['num_pago']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['nombre']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <input type="date" name="fecha_inicio" value="<?= $_GET['fecha_inicio'] ?? '' ?>" class="form-control" />

            <button type="submit" class="btn btn-dark">Filtrar</button>
        </form>
        <a href="template.php?page=listar_factura" class="btn btn-secondary">← Volver a facturas</a>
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
                </tr>
            </thead>
            <tbody>
                <?php while ($f = $resultado->fetch_assoc()): ?>
                    <tr class="table-danger">
                        <td><?= $f['id_factura'] ?></td>
                        <td><?= htmlspecialchars($f['cliente']) ?></td>
                        <td><?= htmlspecialchars($f['metodo']) ?></td>
                        <td><?= $f['fecha_factura'] ?></td>
                        <td><?= "COP $" . number_format($f['monto'], 0, ",", ".") ?></td>
                        <td><?= htmlspecialchars($f['cajero'] ?? 'Desconocido') ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="text-center">
            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                <a href="template.php?page=ver_facturas_anuladas&pagina=<?= $i ?><?= isset($_GET['cliente_busqueda']) ? '&cliente_busqueda=' . urlencode($_GET['cliente_busqueda']) : '' ?><?= isset($_GET['metodo_pago_id']) ? '&metodo_pago_id=' . urlencode($_GET['metodo_pago_id']) : '' ?><?= isset($_GET['fecha_inicio']) ? '&fecha_inicio=' . urlencode($_GET['fecha_inicio']) : '' ?>"
                   class="btn btn-sm <?= ($i == $pagina) ? 'btn-dark' : 'btn-outline-dark' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-warning text-center">No se encontraron facturas anuladas.</div>
    <?php endif; ?>
</div>
<?php $conn->close(); ?>
</body>
</html>
