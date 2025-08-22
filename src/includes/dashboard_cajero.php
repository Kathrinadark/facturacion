<?php
// dashboard_cajero.php
// Panel del cajero completamente funcional

// Conexión a la base de datos
$conexion = new mysqli("localhost", "root", "", "facturacion");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Zona horaria (ajústala si es necesario)
date_default_timezone_set('America/Bogota');
$hoy = date('Y-m-d');

// Contar facturas válidas de hoy
$resFacturas = $conexion->query("SELECT COUNT(*) AS total FROM factura WHERE fecha_factura = '$hoy' AND estado = 'valida'");
$totalFacturasHoy = ($resFacturas && $row = $resFacturas->fetch_assoc()) ? $row['total'] : 0;

// Sumar monto de facturas de hoy
$resVentas = $conexion->query("SELECT SUM(monto) AS total FROM factura WHERE fecha_factura = '$hoy' AND estado = 'valida'");
$totalVentasHoy = ($resVentas && $row = $resVentas->fetch_assoc()) ? $row['total'] : 0;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Cajero</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
      
        .cards {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .card {
            flex: 1;
            min-width: 250px;
            background: white;
            border-radius: 10px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        }
        .card.blue { border-left: 6px solid #3498db; }
        .card.green { border-left: 6px solid #27ae60; }
        .info h3 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }
        .info p {
            font-size: 24px;
            margin: 5px 0 0 0;
            font-weight: bold;
            color: #555;
        }
        .icon i {
            font-size: 32px;
            color: #ccc;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        }
        thead {
            background: #000;
            color: white;
        }
        th, td {
            padding: 12px;
            text-align: left;
        }
        tr:nth-child(even) {
            background: #f2f2f2;
        }
    </style>
</head>
<body>

<h2 style="margin-bottom: 30px;">Panel del Cajero</h2>

<div class="cards">
    <div class="card blue">
        <div class="info">
            <h3>Facturas Hoy</h3>
            <p><?= $totalFacturasHoy ?></p>
        </div>
        <div class="icon"><i class="fas fa-receipt"></i></div>
    </div>
    <div class="card green">
        <div class="info">
            <h3>Ventas Hoy</h3>
            <p>$<?= number_format($totalVentasHoy ?? 0, 0, ',', '.') ?></p>
        </div>
        <div class="icon"><i class="fas fa-cash-register"></i></div>
    </div>
</div>

<h3 style="margin-top: 40px; margin-bottom: 15px;">Últimas Facturas</h3>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Cliente</th>
            <th>Fecha</th>
            <th>Monto</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $query = $conexion->query("
            SELECT f.id_factura, c.nombre, f.fecha_factura, f.monto 
            FROM factura f 
            JOIN cliente c ON f.id_cliente = c.id_cliente 
            WHERE f.estado = 'valida' 
            ORDER BY f.fecha_factura DESC, f.id_factura DESC 
            LIMIT 5
        ");
        while ($row = $query->fetch_assoc()):
        ?>
            <tr>
                <td>#<?= $row['id_factura'] ?></td>
                <td><?= htmlspecialchars($row['nombre']) ?></td>
                <td><?= $row['fecha_factura'] ?></td>
                <td>$<?= number_format($row['monto'], 0, ',', '.') ?></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>
