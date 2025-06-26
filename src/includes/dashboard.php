<?php
if (!isset($_SESSION['rol'])) {
    header("Location: index.php");
    exit();
}
?>

<?php
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    echo "<div style='padding:20px;'><h2>Acceso denegado</h2></div>";
    exit();
}

// Conexión a la base de datos
$conexion = new mysqli("localhost", "root", "", "facturacion");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Métricas generales
$facturas_result = $conexion->query("SELECT COUNT(*) AS total FROM factura WHERE estado = 'valida'");
$facturas = $facturas_result->fetch_assoc()['total'];

$mes_actual = date('m');
$anio_actual = date('Y');
$ventas_result = $conexion->query("
    SELECT SUM(monto) AS total_ventas 
    FROM factura 
    WHERE MONTH(fecha_factura) = $mes_actual AND YEAR(fecha_factura) = $anio_actual AND estado = 'valida'
");
$ventas = $ventas_result->fetch_assoc()['total_ventas'] ?? 0;

$gastos = $ventas * 0.80;
$ganancia = $ventas - $gastos;

// Últimas facturas (realizado recientemente)
$recientes_result = $conexion->query("
    SELECT f.id_factura AS id, c.nombre AS cliente, f.fecha_factura, f.monto, m.nombre AS metodo
    FROM factura f
    JOIN cliente c ON f.id_cliente = c.id_cliente
    JOIN modo_pago m ON f.num_pago = m.num_pago
    WHERE f.estado = 'valida'
    ORDER BY f.fecha_factura DESC
    LIMIT 5
");

?>

<h2 style="margin-bottom: 30px;">Bienvenido, <?= $_SESSION['nombre'] ?? 'Administrador' ?></h2>

<!-- CARDS DE MÉTRICAS -->
<div class="cards">
    <div class="card blue">
        <div class="info">
            <h3>Total Facturas</h3>
            <p><?= $facturas ?></p>
        </div>
        <div class="icon"><i class="fas fa-file-invoice"></i></div>
    </div>
    <div class="card green">
        <div class="info">
            <h3>Ventas del Mes</h3>
            <p>$<?= number_format($ventas, 0, ',', '.') ?></p>
        </div>
        <div class="icon"><i class="fas fa-dollar-sign"></i></div>
    </div>
    <div class="card red">
        <div class="info">
            <h3>Gastos del Mes</h3>
            <p>$<?= number_format($gastos, 0, ',', '.') ?></p>
        </div>
        <div class="icon"><i class="fas fa-coins"></i></div>
    </div>
    <div class="card orange">
        <div class="info">
            <h3>Ganancia Neta</h3>
            <p>$<?= number_format($ganancia, 0, ',', '.') ?></p>
        </div>
        <div class="icon"><i class="fas fa-chart-bar"></i></div>
    </div>
</div>

<!-- SECCIÓN REALIZADO RECIENTEMENTE -->
<h3 style="margin-top: 40px; margin-bottom: 15px;">Realizado recientemente</h3>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Cliente</th>
            <th>Fecha</th>
            <th>Monto</th>
            <th>Método de Pago</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $recientes_result->fetch_assoc()): ?>
        <tr>
            <td>#<?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['cliente']) ?></td>
            <td><?= $row['fecha_factura'] ?></td>
            <td>$<?= number_format($row['monto'], 0, ',', '.') ?></td>
            <td><?= htmlspecialchars($row['metodo']) ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
