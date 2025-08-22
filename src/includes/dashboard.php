<?php
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    echo "<div style='padding:20px;'><h2>Acceso denegado</h2></div>";
    exit();
}

// Zona horaria Colombia
date_default_timezone_set('America/Bogota');
$hoy = date('Y-m-d');
echo "<div style='padding:10px;'>Fecha detectada por PHP: $hoy</div>"; // Debug temporal

// Conexión a la base de datos
$conexion = new mysqli("localhost", "root", "", "facturacion");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// ================= METRICAS ===================== //
$facturas = 0;
$ventas = 0;

// Facturas del día
$facturas_sql = "SELECT COUNT(*) AS total FROM factura WHERE estado = 'valida' AND DATE(fecha_factura) = '$hoy'";
$facturas_result = $conexion->query($facturas_sql);
if ($facturas_result) {
    $row = $facturas_result->fetch_assoc();
    $facturas = $row['total'] ?? 0;
} else {
    die("Error en query facturas: " . $conexion->error);
}

// Ventas del mes
$mes_actual = date('m');
$anio_actual = date('Y');
$ventas_sql = "SELECT SUM(monto) AS total_ventas FROM factura WHERE MONTH(fecha_factura) = $mes_actual AND YEAR(fecha_factura) = $anio_actual AND estado = 'valida'";
$ventas_result = $conexion->query($ventas_sql);
if ($ventas_result) {
    $row = $ventas_result->fetch_assoc();
    $ventas = $row['total_ventas'] ?? 0;
} else {
    die("Error en query ventas: " . $conexion->error);
}

$gastos = $ventas * 0.80;
$ganancia = $ventas - $gastos;

// ================= ULTIMAS FACTURAS ===================== //
$recientes_sql = "
    SELECT f.id_factura AS id, c.nombre AS cliente, f.fecha_factura, f.monto, m.nombre AS metodo
    FROM factura f
    JOIN cliente c ON f.id_cliente = c.id_cliente
    JOIN modo_pago m ON f.num_pago = m.num_pago
    WHERE f.estado = 'valida'
    ORDER BY f.fecha_factura DESC
    LIMIT 5
";
$recientes_result = $conexion->query($recientes_sql);
if (!$recientes_result) {
    die("Error en query recientes: " . $conexion->error);
}
?>

<h2 style="margin-bottom: 30px;">Bienvenido, <?= htmlspecialchars($_SESSION['nombre'] ?? 'Administrador') ?></h2>

<!-- ================= CARDS DE METRICAS ================= -->
<div class="cards">
    <div class="card blue">
        <div class="info">
            <h3>Total Facturas Hoy</h3>
            <p><?= $facturas ?></p>
        </div>
        <div class="icon"><i class="fas fa-file-invoice"></i></div>
    </div>
    <div class="card green">
        <div class="info">
            <h3>Ventas del Mes</h3>
            <p>$<?= number_format($ventas ?? 0, 0, ',', '.') ?></p>
        </div>
        <div class="icon"><i class="fas fa-dollar-sign"></i></div>
    </div>
    <div class="card red">
        <div class="info">
            <h3>Gastos del Mes (80%)</h3>
            <p>$<?= number_format($gastos ?? 0, 0, ',', '.') ?></p>
        </div>
        <div class="icon"><i class="fas fa-coins"></i></div>
    </div>
    <div class="card orange">
        <div class="info">
            <h3>Ganancia Neta</h3>
            <p>$<?= number_format($ganancia ?? 0, 0, ',', '.') ?></p>
        </div>
        <div class="icon"><i class="fas fa-chart-bar"></i></div>
    </div>
</div>

<!-- ================= TABLA ULTIMAS FACTURAS ================= -->
<h3 style="margin-top: 40px; margin-bottom: 15px;">Últimas Facturas</h3>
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
        <?php if ($recientes_result->num_rows > 0): ?>
            <?php while ($row = $recientes_result->fetch_assoc()): ?>
                <tr>
                    <td>#<?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['cliente']) ?></td>
                    <td><?= $row['fecha_factura'] ?></td>
                    <td>$<?= number_format($row['monto'], 0, ',', '.') ?></td>
                    <td><?= htmlspecialchars($row['metodo']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="5">No hay facturas registradas aún.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
