<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'src/templates/conexion.php';

$rol = $_SESSION['rol'] ?? ''; // 'administrador' o 'cajero'

$sql = "SELECT producto.id_producto, producto.nombre, producto.precio, producto.stock, categoria.nombre AS categoria
        FROM producto
        LEFT JOIN categoria ON producto.id_categoria = categoria.id_categoria
        ORDER BY producto.nombre ASC";

$resultado = $mysqli->query($sql);
if (!$resultado) {
    die("Error en la consulta: " . $mysqli->error);
}
?>

<div class="container">
    <h1>Productos</h1>
    <p class="subtitle">Gestiona tu inventario de productos</p>

    <div class="buscar">
        <input type="text" id="buscador" placeholder="🔍 Buscar productos...">
        <?php if ($rol === 'administrador'): ?>
            <a href="src/templates/registrar_p.php" class="nuevo-btn">+ Nuevo Producto</a>
        <?php endif; ?>
    </div>

    <table id="tabla-productos">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Categoría</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Estado</th>
                <?php if ($rol === 'administrador'): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $resultado->fetch_assoc()) : ?>
                <tr>
                    <td class="nombre"><strong><?php echo htmlspecialchars($row['nombre']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['categoria']); ?></td>
                    <td><?php echo '$' . number_format($row['precio'], 2, ',', '.'); ?></td>
                    <td><?php echo $row['stock'] . ' unidades'; ?></td>
                    <td>
                        <span class="badge">
                            <?php echo $row['stock'] > 0 ? 'En Stock' : 'Agotado'; ?>
                        </span>
                    </td>
                    <?php if ($rol === 'administrador'): ?>
                        <td class="acciones">
                            <a href="editar_p.php?id=<?= $row['id_producto'] ?>" style="margin-right: 8px; color: #007bff;                         text-decoration: none;">
                                <i class="fa fa-edit" title="Editar"></i>
                            </a>
                            <a href="eliminar_p.php?id=<?= $row['id_producto'] ?>" onclick="return confirm('¿Seguro que deseas                         eliminar este producto?');" style="color: red; text-decoration: none;">
                                <i class="fa fa-trash" title="Eliminar"></i>
                            </a>
                        </td>

                    <?php endif; ?>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Estilos -->
<style>
.container {
    background-color: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    margin: 20px auto;
    max-width: 1100px;
    font-family: 'Segoe UI', sans-serif;
}
h1 { font-size: 28px; margin-bottom: 10px; }
.subtitle { color: #6b7280; margin-bottom: 30px; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 14px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
th { background-color: #f3f4f6; color: #374151; }
tr:hover { background-color: #f9fafb; }
.badge {
    background-color: #111827;
    color: white;
    padding: 4px 10px;
    border-radius: 9999px;
    font-size: 12px;
}
.acciones i {
    cursor: pointer;
    margin-right: 12px;
}
.buscar {
    margin-bottom: 20px;
}
.buscar input {
    padding: 10px;
    width: 300px;
    border-radius: 8px;
    border: 1px solid #d1d5db;
    font-size: 14px;
}
.nuevo-btn {
    float: right;
    background-color: #111827;
    color: white;
    padding: 10px 18px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
}
</style>

<!-- Íconos -->
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

<!-- Buscador funcional -->
<script>
document.getElementById("buscador").addEventListener("keyup", function() {
    const filtro = this.value.toLowerCase();
    const filas = document.querySelectorAll("#tabla-productos tbody tr");

    filas.forEach(fila => {
        const nombre = fila.querySelector(".nombre").textContent.toLowerCase();
        fila.style.display = nombre.includes(filtro) ? "" : "none";
    });
});
</script>
