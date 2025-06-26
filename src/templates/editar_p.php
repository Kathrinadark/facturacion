<?php
require_once 'conexion.php';

$id = $_GET['id'] ?? 0;
$producto = $mysqli->query("SELECT * FROM producto WHERE id_producto = $id")->fetch_assoc();
$categorias = $mysqli->query("SELECT * FROM categoria");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $precio = $_POST['precio'];
    $stock = $_POST['stock'];
    $id_categoria = $_POST['id_categoria'];

    $stmt = $mysqli->prepare("UPDATE producto SET nombre=?, precio=?, stock=?, id_categoria=? WHERE id_producto=?");
    $stmt->bind_param("sdiii", $nombre, $precio, $stock, $id_categoria, $id);

    if ($stmt->execute()) {
        header("Location: listar_p.php");
        exit;
    } else {
        echo "Error: " . $mysqli->error;
    }
}
?>

<h2>Editar producto</h2>
<form method="POST" class="formulario">
    <label>Nombre:</label><input type="text" name="nombre" value="<?= $producto['nombre'] ?>" required>
    <label>Precio:</label><input type="number" step="0.01" name="precio" value="<?= $producto['precio'] ?>" required>
    <label>Stock:</label><input type="number" name="stock" value="<?= $producto['stock'] ?>" required>
    <label>Categoría:</label>
    <select name="id_categoria" required>
        <?php while ($cat = $categorias->fetch_assoc()): ?>
            <option value="<?= $cat['id_categoria'] ?>" <?= $cat['id_categoria'] == $producto['id_categoria'] ? 'selected' : '' ?>>
                <?= $cat['nombre'] ?>
            </option>
        <?php endwhile; ?>
    </select>
    <button type="submit">Actualizar</button>
</form>
