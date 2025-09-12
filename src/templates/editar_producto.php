<?php
require_once 'conexion.php';

$id = $_GET['id_producto'] ?? null;

if (!$id || !is_numeric($id)) {
    echo "ID de producto no proporcionado o inválido.";
    exit;
}

$sql = "SELECT * FROM producto WHERE id_producto = ?";
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    die("Error en prepare(): " . $mysqli->error);
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Producto no encontrado.";
    exit;
}

$producto = $result->fetch_assoc();
$categorias = $mysqli->query("SELECT * FROM categoria");
?>

<style>
    body {
        font-family: 'Segoe UI', sans-serif;
        background-color: #f4f4f4;
        margin: 0;
        padding: 0;
    }

    .form-container {
        max-width: 600px;
        margin: 40px auto;
        background: #fff;
        border-radius: 12px;
        padding: 30px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    h2 {
        text-align: center;
        margin-bottom: 25px;
        color: #333;
    }

    label {
        display: block;
        margin-bottom: 6px;
        font-weight: bold;
        color: #222;
    }

    input[type="text"],
    input[type="number"],
    select {
        width: 100%;
        padding: 10px;
        margin-bottom: 20px;
        border-radius: 8px;
        border: 1px solid #ccc;
        background-color: #f9f9f9;
        font-size: 16px;
    }

    input[type="submit"] {
        background-color: black;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 16px;
        width: 100%;
        transition: background-color 0.3s ease;
    }

    input[type="submit"]:hover {
        background-color: #333;
    }
</style>

<div class="form-container">
    <h2>Editar Producto</h2>
    <form action="src/templates/actualizar_producto.php" method="POST">
        <input type="hidden" name="id_producto" value="<?= htmlspecialchars($producto['id_producto'] ?? '') ?>">

        <label>Nombre:</label>
        <input type="text" name="nombre" value="<?= htmlspecialchars($producto['nombre'] ?? '') ?>" required>

        <label>Costo por Unidad:</label>
        <input type="number" name="costo_unidad" step="0.01" min="0" value="<?= htmlspecialchars($producto['costo_unidad'] ?? '') ?>" required>

        <label>Precio de Venta:</label>
        <input type="number" name="precio_venta" step="0.01" min="0" value="<?= htmlspecialchars($producto['precio_venta'] ?? '') ?>" required>

        <label>Stock:</label>
        <input type="number" name="stock" min="0" value="<?= htmlspecialchars($producto['stock'] ?? '') ?>" required>

        <label>Categoría:</label>
        <select name="id_categoria" required>
            <?php while ($cat = $categorias->fetch_assoc()): ?>
                <option value="<?= $cat['id_categoria'] ?>" <?= $cat['id_categoria'] == $producto['id_categoria'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <input type="submit" value="Actualizar">
    </form>
</div>
