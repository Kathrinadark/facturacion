<?php
// Validación de sesión incluida en el template principal
?>

<h2 style="margin-bottom: 30px;">Panel del Cajero</h2>

<div class="cards">
    <div class="card blue">
        <div class="info">
            <h3>Facturas Hoy</h3>
            <p>
            <?php
            $conexion = new mysqli("localhost", "root", "", "facturacion");
            $hoy = date('Y-m-d');
            $res = $conexion->query("SELECT COUNT(*) AS total FROM factura WHERE fecha_factura = '$hoy' AND estado = 'valida'");
            echo $res->fetch_assoc()['total'];
            ?>
            </p>
        </div>
        <div class="icon"><i class="fas fa-receipt"></i></div>
    </div>
    <div class="card green">
        <div class="info">
            <h3>Ventas Hoy</h3>
            <p>
            <?php
            $res = $conexion->query("SELECT SUM(monto) AS total FROM factura WHERE fecha_factura = '$hoy' AND estado = 'valida'");
            echo "$" . number_format($res->fetch_assoc()['total'] ?? 0, 0, ',', '.');
            ?>
            </p>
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
        $query = $conexion->query("SELECT f.id_factura, c.nombre, f.fecha_factura, f.monto FROM factura f JOIN cliente c ON f.id_cliente = c.id_cliente WHERE f.estado = 'valida' ORDER BY f.fecha_factura DESC LIMIT 5");
        while ($row = $query->fetch_assoc()): ?>
            <tr>
                <td>#<?= $row['id_factura'] ?></td>
                <td><?= htmlspecialchars($row['nombre']) ?></td>
                <td><?= $row['fecha_factura'] ?></td>
                <td>$<?= number_format($row['monto'], 0, ',', '.') ?></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>
