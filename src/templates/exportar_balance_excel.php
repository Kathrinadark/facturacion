<?php
$mysqli = new mysqli("localhost", "root", "", "facturacion");
if ($mysqli->connect_error) {
    die("Error de conexión: " . $mysqli->connect_error);
}

// Cabeceras para Excel
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=Balance_Inventario_" . date('Ymd_His') . ".xls");

// Consulta productos
$sql = "SELECT p.id_producto, p.nombre, p.costo_unidad, p.precio_venta, p.stock, c.nombre AS categoria
        FROM producto p
        LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
        ORDER BY p.id_producto ASC";
$resultado = $mysqli->query($sql);

// Tabla principal
echo "<table border='1'>";
echo "<tr style='font-weight:bold; background-color:#cce5ff;'>
        <th colspan='9'>Balance de Inventario - " . date('d/m/Y H:i') . "</th>
      </tr>";
echo "<tr style='background-color:#f2f2f2; font-weight:bold;'>
        <th>ID</th>
        <th>Producto</th>
        <th>Categoría</th>
        <th>Costo Unidad</th>
        <th>Precio Venta</th>
        <th>Stock</th>
        <th>Total Invertido</th>
        <th>Total Venta Esperada</th>
        <th>Ganancia Potencial</th>
      </tr>";

// Inicializar totales
$total_inversion = 0;
$total_venta = 0;
$total_ganancia = 0;

// Filas de productos
while ($row = $resultado->fetch_assoc()) {
    $inversion = $row['costo_unidad'] * $row['stock'];
    $venta_esperada = $row['precio_venta'] * $row['stock'];
    $ganancia = $venta_esperada - $inversion;

    $total_inversion += $inversion;
    $total_venta += $venta_esperada;
    $total_ganancia += $ganancia;

    echo "<tr>
            <td>{$row['id_producto']}</td>
            <td>{$row['nombre']}</td>
            <td>{$row['categoria']}</td>
            <td>" . number_format($row['costo_unidad'], 0, ',', '.') . "</td>
            <td>" . number_format($row['precio_venta'], 0, ',', '.') . "</td>
            <td>{$row['stock']}</td>
            <td>" . number_format($inversion, 0, ',', '.') . "</td>
            <td>" . number_format($venta_esperada, 0, ',', '.') . "</td>
            <td>" . number_format($ganancia, 0, ',', '.') . "</td>
          </tr>";
}

// Fila de totales
echo "<tr style='font-weight:bold; background-color:#d4edda;'>
        <td colspan='6' style='text-align:right;'>TOTALES GENERALES:</td>
        <td>" . number_format($total_inversion, 0, ',', '.') . "</td>
        <td>" . number_format($total_venta, 0, ',', '.') . "</td>
        <td>" . number_format($total_ganancia, 0, ',', '.') . "</td>
      </tr>";
echo "</table>";

// Porcentaje de ganancia
$porcentaje = ($total_inversion > 0) ? ($total_ganancia / $total_inversion) * 100 : 0;

// Tabla resumen
echo "<br><br>";
echo "<table border='1'>";
echo "<tr style='font-weight:bold; background-color:#ffc107;'><th colspan='3'>Resumen Financiero</th></tr>";
echo "<tr style='font-weight:bold; background-color:#f8f9fa;'>
        <th>Total / Indicador</th>
        <th>¿Qué representa?</th>
        <th>Valor</th>
      </tr>";

echo "<tr>
        <td>💲 Total invertido</td>
        <td>Lo que pagaste por los productos (costo de adquisición).</td>
        <td>" . number_format($total_inversion, 0, ',', '.') . "</td>
      </tr>";

echo "<tr>
        <td>💲 Total de ventas</td>
        <td>El valor por el que venderías todos los productos (precio × stock).</td>
        <td>" . number_format($total_venta, 0, ',', '.') . "</td>
      </tr>";

echo "<tr>
        <td>💲 Utilidad bruta</td>
        <td>Diferencia entre lo que ganaste y lo que invertiste: ventas - inversión.</td>
        <td>" . number_format($total_ganancia, 0, ',', '.') . "</td>
      </tr>";

echo "<tr>
        <td>💯 % de ganancia</td>
        <td>Qué tanto ganaste respecto a lo que invertiste: (utilidad / inversión) × 100.</td>
        <td>" . number_format($porcentaje, 2, ',', '.') . " %</td>
      </tr>";
echo "</table>";

$mysqli->close();
?>
