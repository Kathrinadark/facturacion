<?php
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $precio = $_POST['precio'];
    $stock = $_POST['stock'];
    $id_categoria = $_POST['id_categoria'];

    $stmt = $mysqli->prepare("INSERT INTO producto (nombre, precio, stock, id_categoria) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdii", $nombre, $precio, $stock, $id_categoria);

    if ($stmt->execute()) {
        header("Location: listar_p.php");
        exit;
    } else {
        echo "Error: " . $mysqli->error;
    }
}

$res = $mysqli->query("SELECT id_categoria, nombre FROM categoria");
?>

<h2>Registrar nuevo producto</h2>
<form method="POST" class="formulario">
    <label>Nombre:</label><input type="text" name="nombre" required>
    <label>Precio:</label><input type="number" step="0.01" name="precio" required>
    <label>Stock:</label><input type="number" name="stock" required>
    <label>Categoría:</label>
    <select name="id_categoria" required>
        <?php while ($cat = $res->fetch_assoc()): ?>
            <option value="<?= $cat['id_categoria'] ?>"><?= $cat['nombre'] ?></option>
        <?php endwhile; ?>
    </select>
    <button type="submit">Guardar</button>
</form>
<style>
.formulario { max-width: 400px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
label { display: block; margin-bottom: 6px; font-weight: bold; }
input, select { width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 6px; border: 1px solid #ccc; }
button { background-color: #111827; color: white; padding: 10px 15px; border: none; border-radius: 6px; cursor: pointer; }
</style>
