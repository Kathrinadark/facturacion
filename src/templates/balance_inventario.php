<?php
require_once 'conexion.php';

$sql = "SELECT p.id_producto, p.nombre, p.costo_unidad, p.precio_venta, p.stock, c.nombre AS categoria
        FROM producto p
        LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
        ORDER BY p.id_producto ASC";
$resultado = $mysqli->query($sql);

$total_inversion = 0;
$total_venta = 0;
$total_utilidad = 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Balance de Inventario</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f1f5f9; }
        .container { max-width: 1000px; margin: 20px auto; background: white; padding: 20px; border-radius: 12px; }
        h1 { text-align: center; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
        th { background: #111827; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .totales { font-weight: bold; background: #e2e8f0; }
        .botones { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; margin-top: 15px; }
        .btn { background: #111827; color: white; padding: 10px 16px; border-radius: 6px; text-decoration: none; }
        .btn:hover { opacity: 0.9; }
        @media print {
            .botones, .volver { display: none; }
            .container { box-shadow: none; margin: 0; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Balance de Inventario</h1>

    <div class="botones">
        <a href="exportar_balance_excel.php" class="btn">📥 Exportar a Excel</a>
        <a href="#" onclick="window.print();" class="btn" style="background:#28a745;">🖨️ Imprimir</a>
        <a href="template.php?page=productos" class="btn volver" style="background:#007bff;">↩️ Volver a Productos</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Producto</th>
                <th>Categoría</th>
                <th>Costo Unidad</th>
                <th>Precio Venta</th>
                <th>Stock</th>
                <th>Total Invertido</th>
                <th>Total Venta</th>
                <th>Ganancia</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $resultado->fetch_assoc()):
            $inversion = $row['costo_unidad'] * $row['stock'];
            $venta = $row['precio_venta'] * $row['stock'];
            $ganancia = $venta - $inversion;
            $total_inversion += $inversion;
            $total_venta += $venta;
            $total_utilidad += $ganancia;
        ?>
            <tr>
                <td><?= $row['id_producto'] ?></td>
                <td><?= htmlspecialchars($row['nombre']) ?></td>
                <td><?= htmlspecialchars($row['categoria'] ?? 'Sin categoría') ?></td>
                <td><?= '$' . number_format($row['costo_unidad'], 0, ',', '.') ?></td>
                <td><?= '$' . number_format($row['precio_venta'], 0, ',', '.') ?></td>
                <td><?= $row['stock'] ?></td>
                <td><?= '$' . number_format($inversion, 0, ',', '.') ?></td>
                <td><?= '$' . number_format($venta, 0, ',', '.') ?></td>
                <td><?= '$' . number_format($ganancia, 0, ',', '.') ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr class="totales">
                <td colspan="6">Totales</td>
                <td><?= '$' . number_format($total_inversion, 0, ',', '.') ?></td>
                <td><?= '$' . number_format($total_venta, 0, ',', '.') ?></td>
                <td><?= '$' . number_format($total_utilidad, 0, ',', '.') ?></td>
            </tr>
        </tfoot>
    </table>
</div>
</body>
</html>
<?php $mysqli->close(); ?>
