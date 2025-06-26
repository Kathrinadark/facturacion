<?php
require_once 'conexion.php';
$rol = $_SESSION['rol'] ?? '';

$sql = "SELECT producto.id_producto, producto.nombre, producto.precio, producto.stock, categoria.nombre AS categoria
        FROM producto
        LEFT JOIN categoria ON producto.id_categoria = categoria.id_categoria
        ORDER BY producto.nombre ASC";

$resultado = $mysqli->query($sql);
if (!$resultado) { die("Error en la consulta: " . $mysqli->error); }
?>

<div class="container">
    <h1>Productos</h1>
    <p class="subtitle">Gestiona tu inventario de productos</p>

    <div class="buscar">
        <input type="text" placeholder="🔍 Buscar productos...">
        <?php if ($rol === 'admin'): ?>
            <a href="registrar_producto.php" class="nuevo-btn">+ Nuevo Producto</a>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Estado</th>
                <?php if ($rol === 'admin'): ?><th>Acciones</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $resultado->fetch_assoc()) : ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['nombre']) ?></strong></td>
                    <td><?= htmlspecialchars($row['categoria']) ?></td>
                    <td><?= '$' . number_format($row['precio'], 2, ',', '.') ?></td>
                    <td><?= $row['stock'] . ' unidades' ?></td>
                    <td><span class="badge"><?= $row['stock'] > 0 ? 'En Stock' : 'Agotado' ?></span></td>
                    <?php if ($rol === 'admin'): ?>
                        <td class="acciones">
                            <a href="editar_p.php?id=<?= $row['id_producto'] ?>"><i class="fa fa-edit"></i></a>
                            <a href="eliminar_p.php?id=<?= $row['id_producto'] ?>" onclick="return confirm('¿Seguro?');"><i class="fa fa-trash"></i></a>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<style>
.container { background-color: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 1100px; margin: 20px auto; font-family: 'Segoe UI'; }
h1 { font-size: 28px; }
.subtitle { color: #6b7280; margin-bottom: 30px; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 14px; border-bottom: 1px solid #e5e7eb; text-align: left; }
.badge { background: #111827; color: #fff; padding: 4px 10px; border-radius: 9999px; font-size: 12px; }
.acciones i { margin-right: 12px; cursor: pointer; }
.nuevo-btn { float: right; background: #111827; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; }
</style>
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
