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

// Obtener métodos de pago
$metodos = $conn->query("SELECT num_pago, nombre FROM modo_pago");

// Procesar filtros
$filtros = [];
$parametros = [];
$tipos = "";

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    // Filtro por búsqueda de cliente (nombre, correo u otro campo)
    if (!empty($_GET["cliente_busqueda"])) {
        $filtros[] = "(cliente.nombre LIKE ? OR cliente.correo LIKE ?)";
        $busqueda = '%' . $_GET["cliente_busqueda"] . '%';
        $parametros[] = $busqueda;
        $parametros[] = $busqueda;
        $tipos .= "ss";
    }

    // Filtro por método de pago
    if (!empty($_GET["metodo_pago_id"])) {
        $filtros[] = "factura.num_pago = ?";
        $parametros[] = $_GET["metodo_pago_id"];
        $tipos .= "i";
    }

    // Filtro por rango de fechas
    if (!empty($_GET["fecha_inicio"]) && !empty($_GET["fecha_fin"])) {
        $filtros[] = "factura.fecha_factura BETWEEN ? AND ?";
        $parametros[] = $_GET["fecha_inicio"];
        $parametros[] = $_GET["fecha_fin"];
        $tipos .= "ss";
    }

    $sql = "
        SELECT factura.id_factura, factura.fecha_factura, cliente.nombre AS cliente, modo_pago.nombre AS metodo, factura.monto
        FROM factura
        JOIN cliente ON factura.id_cliente = cliente.id_cliente
        JOIN modo_pago ON factura.num_pago = modo_pago.num_pago
    ";

    if (!empty($filtros)) {
        $sql .= " WHERE " . implode(" AND ", $filtros);
    }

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
    <title>Filtro de Facturas</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        form { margin-bottom: 20px; }
        label { margin-right: 10px; }
        input[type="text"], select, input[type="date"] { padding: 5px; margin-right: 10px; }
        button { padding: 5px 10px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h2>Filtrar Facturas</h2>
    <form method="GET">
        <label>Buscar Cliente:</label>
        <input type="text" name="cliente_busqueda" placeholder="Nombre o correo" value="<?= $_GET['cliente_busqueda'] ?? '' ?>">

        <label>Método de Pago:</label>
        <select name="metodo_pago_id">
            <option value="">-- Todos --</option>
            <?php while ($row = $metodos->fetch_assoc()): ?>
                <option value="<?= $row['num_pago'] ?>" <?= (isset($_GET['metodo_pago_id']) && $_GET['metodo_pago_id'] == $row['num_pago']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Fecha Inicio:</label>
        <input type="date" name="fecha_inicio" value="<?= $_GET['fecha_inicio'] ?? '' ?>">

        <label>Fecha Fin:</label>
        <input type="date" name="fecha_fin" value="<?= $_GET['fecha_fin'] ?? '' ?>">

        <button type="submit">Filtrar</button>
    </form>

    <?php if (isset($resultado)): ?>
        <h3>Resultados</h3>
        <table>
            <tr>
                <th>ID Factura</th>
                <th>Cliente</th>
                <th>Método de Pago</th>
                <th>Fecha</th>
                <th>Monto</th>
            </tr>
            <?php while ($fila = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?= $fila['id_factura'] ?></td>
                    <td><?= htmlspecialchars($fila['cliente']) ?></td>
                    <td><?= htmlspecialchars($fila['metodo']) ?></td>
                    <td><?= $fila['fecha_factura'] ?></td>
                    <td>$<?= number_format($fila['monto'], 2) ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

</body>
</html>

<?php $conn->close(); ?>
