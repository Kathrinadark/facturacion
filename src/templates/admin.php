<?php 
session_start();

if (isset($_SESSION['rol'])) {
    // Redirige según el rol
    if ($_SESSION['rol'] === 'administrador') {
        header("Location: template.php?page=dashboard.php");
    } else {
        header("Location: template.php?page=dashboard_cajero.php");
    }
    exit();
}
?>
<?php
// Conexión a la base de datos
$conexion = new mysqli("localhost", "root", "", "facturacion");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Consultas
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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="src/static/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- Navbar superior moderna -->
<nav class="navbar">
    <div class="logo">Mi Facturación</div>
    <ul>
        <li><a href="admin.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="listar_empleado.php"><i class="fas fa-users"></i> Empleados</a></li>
        <li><a href="registrar_p.php"><i class="fas fa-box"></i> Productos</a></li>
        <li><a href="listar_factura.php"><i class="fas fa-receipt"></i> Facturas</a></li>
        <li><a href="#"><i class="fas fa-chart-line"></i> Reportes</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
    </ul>
</nav>

<main class="main-content">
    <h2>Bienvenido, <?= $_SESSION['nombre'] ?? 'Administrador' ?></h2>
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
</main>

</body>
</html>
