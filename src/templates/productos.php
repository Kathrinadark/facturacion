<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'src/templates/conexion.php';

$rol = $_SESSION['rol'] ?? '';

$por_pagina = 10;
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$inicio = ($pagina - 1) * $por_pagina;

$total_resultado = $mysqli->query("SELECT COUNT(*) AS total FROM producto");
$total_fila = $total_resultado->fetch_assoc();
$total_productos = $total_fila['total'];
$total_paginas = ceil($total_productos / $por_pagina);

$sql = "SELECT producto.id_producto, producto.nombre, producto.costo_unidad, producto.precio_venta, producto.stock, categoria.nombre AS categoria
        FROM producto
        LEFT JOIN categoria ON producto.id_categoria = categoria.id_categoria
        ORDER BY producto.id_producto ASC
        LIMIT $inicio, $por_pagina";

$resultado = $mysqli->query($sql);
if (!$resultado) {
    die("Error en la consulta: " . $mysqli->error);
}
?>

<div class="container">
    <h1>Productos</h1>
    <p class="subtitle">Gestión de inventario</p>

    <div class="buscar">
        <input type="text" id="buscador" placeholder="🔍 Buscar por ID o Nombre...">
        <div class="botones">
            <?php if ($rol === 'administrador'): ?>
                <a href="template.php?page=registrar_p" class="nuevo-btn">+ Nuevo Producto</a>
                <a href="src/templates/exportar_balance_excel.php" class="nuevo-btn exportar-btn">📥 Exportar a Excel</a>
                <a href="#" onclick="window.print();" class="nuevo-btn imprimir-btn">🖨️ Imprimir</a>
            <?php endif; ?>
        </div>
    </div>

    <table id="tabla-productos">
        <thead>
            <tr>
                <th>ID</th>
                <th>Producto</th>
                <th>Categoría</th>
                <th>Costo Unidad</th>
                <th>Precio Venta</th>
                <th>Stock</th>
                <th>Estado</th>
                <?php if ($rol === 'administrador'): ?>
                    <th class="col-acciones">Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            $total_inversion = 0;
            $total_venta = 0;
            $total_ganancia = 0;
            while ($row = $resultado->fetch_assoc()):
                $costo = $row['costo_unidad'];
                $precio = $row['precio_venta'];
                $stock = $row['stock'];
                $inversion = $costo * $stock;
                $venta = $precio * $stock;
                $ganancia = $venta - $inversion;

                $total_inversion += $inversion;
                $total_venta += $venta;
                $total_ganancia += $ganancia;
            ?>
                <tr>
                    <td class="id_producto"><?= htmlspecialchars($row['id_producto']) ?></td>
                    <td class="nombre_producto"><?= htmlspecialchars($row['nombre']) ?></td>
                    <td><?= htmlspecialchars($row['categoria'] ?? 'Sin categoría') ?></td>
                    <td><?= '$' . number_format($costo, 0, ',', '.') ?></td>
                    <td><?= '$' . number_format($precio, 0, ',', '.') ?></td>
                    <td><?= $stock . ' unidades' ?></td>
                    <td><span class="badge"><?= $stock > 0 ? 'En Stock' : 'Agotado' ?></span></td>
                    <?php if ($rol === 'administrador'): ?>
                        <td class="acciones col-acciones">
                            <a href="template.php?page=editar_producto&id_producto=<?= urlencode($row['id_producto']) ?>" style="margin-right: 8px; color: #007bff;"><i class="fa fa-edit"></i></a>
                            <a href="template.php?page=eliminar_p&id=<?= $row['id_producto'] ?>" onclick="return confirm('¿Seguro que deseas eliminar este producto?');" style="color: red;"><i class="fa fa-trash"></i></a>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="paginacion">
        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
            <a href="template.php?page=productos&pagina=<?= $i ?>" class="<?= $i == $pagina ? 'actual' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>

    <!-- Resumen Financiero -->
    <?php if ($rol === 'administrador'): ?>
        <div class="resumen-financiero">
            <h2>📊 Resumen Financiero</h2>
            <table>
                <tr><th>Indicador</th><th>Descripción</th><th>Valor</th></tr>
                <tr><td>Total invertido</td><td>Lo que pagaste por los productos (costo × stock)</    td><td>$<?= number_format($total_inversion, 0, ',', '.') ?></td></tr>
                <tr><td>Total ventas</td><td>Lo que ganarías si vendes todo (precio × stock)</    td><td>$<?= number_format($total_venta, 0, ',', '.') ?></td></tr>
                <tr><td>Utilidad bruta</td><td>Diferencia entre venta e inversión</td><td>$<?=     number_format($total_ganancia, 0, ',', '.') ?></td></tr>
                <tr><td>% Ganancia</td><td>Ganancia relativa a la inversión</td><td><?=     number_format(($total_inversion > 0 ? $total_ganancia / $total_inversion * 100 :     0), 2, ',', '.') ?>%</td></tr>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Estilos normales -->
<style>
body {
    background: #f1f5f9;
    font-family: 'Segoe UI', sans-serif;
}
.container {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    margin: 20px auto;
    max-width: 1100px;
}
h1, h2 {
    margin-bottom: 10px;
}
.buscar {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.buscar input {
    padding: 10px;
    width: 300px;
    border-radius: 8px;
    border: 1px solid #ccc;
}
.botones {
    display: flex;
    gap: 10px;
}
.nuevo-btn {
    background-color: #111827;
    color: white;
    padding: 10px 14px;
    border-radius: 6px;
    text-decoration: none;
}
.exportar-btn { background-color: #007bff; }
.imprimir-btn { background-color: #28a745; }
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}
th, td {
    padding: 10px;
    border-bottom: 1px solid #ddd;
}
th {
    background: #f3f4f6;
    color: #374151;
}
.badge {
    padding: 4px 10px;
    border-radius: 9999px;
    font-size: 12px;
    color: white;
    background: #111827;
}
.paginacion {
    text-align: center;
    margin-top: 20px;
}
.paginacion a {
    padding: 8px 12px;
    background: #eee;
    margin: 0 3px;
    border-radius: 5px;
    text-decoration: none;
}
.paginacion a.actual {
    background: #111827;
    color: white;
}
.resumen-financiero {
    margin-top: 40px;
}
.resumen-financiero table {
    border: 1px solid #ccc;
    width: 100%;
    margin-top: 10px;
}
.resumen-financiero th, .resumen-financiero td {
    border: 1px solid #ccc;
    padding: 10px;
}
.resumen-financiero th {
    background: #f8f9fa;
}
</style>

<!-- Estilos para impresión -->
<style media="print">
body * {
    visibility: hidden;
}
.container, .container * {
    visibility: visible;
}
.container {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    margin: 0;
    box-shadow: none !important;
    padding: 0;
}
.buscar, .paginacion, .col-acciones, .imprimir-btn, .exportar-btn, .nuevo-btn {
    display: none !important;
}
table {
    border: 1px solid black;
    border-collapse: collapse;
    font-size: 11px;
}
th, td {
    border: 1px solid black;
    padding: 6px;
}
h1, h2 {
    font-size: 18px;
}
</style>

<!-- Buscador funcional -->
<script>
document.getElementById("buscador").addEventListener("keyup", function() {
    const filtro = this.value.toLowerCase();
    const filas = document.querySelectorAll("#tabla-productos tbody tr");
    filas.forEach(fila => {
        const id = fila.querySelector(".id_producto").textContent.toLowerCase();
        const nombre = fila.querySelector(".nombre_producto").textContent.toLowerCase();
        fila.style.display = id.includes(filtro) || nombre.includes(filtro) ? "" : "none";
    });
});
</script>

<!-- FontAwesome -->
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
