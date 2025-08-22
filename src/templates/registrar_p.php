<?php
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST['nombre']);
    $costo_unidad = isset($_POST['costo_unidad']) ? floatval($_POST['costo_unidad']) : 0;
    $precio_venta = isset($_POST['precio_venta']) ? floatval($_POST['precio_venta']) : 0;
    $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
    $id_categoria = $_POST['id_categoria'];

    if ($id_categoria === 'otra') {
        $nueva_categoria = trim($_POST['nueva_categoria'] ?? '');
        $descripcion = trim($_POST['descripcion_categoria'] ?? '');

        if (!empty($nueva_categoria)) {
            $stmt_cat = $mysqli->prepare("INSERT INTO categoria (nombre, descripcion) VALUES (?, ?)");
            if (!$stmt_cat) {
                die("❌ Error al preparar categoría: " . $mysqli->error);
            }
            $stmt_cat->bind_param("ss", $nueva_categoria, $descripcion);
            $stmt_cat->execute();
            $id_categoria = $mysqli->insert_id;
        } else {
            die("⚠️ Debes ingresar el nombre de la nueva categoría.");
        }
    }

    if (empty($nombre) || $costo_unidad <= 0 || $precio_venta <= 0 || $stock < 0 || !is_numeric($id_categoria)) {
        die("⚠️ Verifica que todos los campos sean correctos.");
    }

    $stmt = $mysqli->prepare("INSERT INTO producto (nombre, costo_unidad, precio_venta, stock, id_categoria) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) {
        die("❌ Error en prepare(): " . $mysqli->error);
    }

    $stmt->bind_param("sddii", $nombre, $costo_unidad, $precio_venta, $stock, $id_categoria);

    if ($stmt->execute()) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
              <script>
                Swal.fire({
                    icon: 'success',
                    title: 'Producto guardado correctamente',
                    showConfirmButton: false,
                    timer: 1800,
                    timerProgressBar: true,
                    position: 'center',
                    didClose: () => { window.location.href = 'template.php?page=productos'; }
                });
              </script>";
        exit;
    } else {
        die("❌ Error al insertar producto: " . $stmt->error);
    }
}

$res = $mysqli->query("SELECT id_categoria, nombre FROM categoria WHERE nombre != ''");
?>

<h2 style="text-align:center;">Registrar nuevo producto</h2>
<form method="POST" class="formulario">
    <label>Nombre del producto:</label>
    <input type="text" name="nombre" required>

    <label>Costo por Unidad:</label>
    <input type="number" name="costo_unidad" step="0.01" min="0" required>

    <label>Precio de Venta:</label>
    <input type="number" name="precio_venta" step="0.01" min="0" required>

    <label>Stock:</label>
    <input type="number" name="stock" min="0" required>

    <label>Categoría:</label>
    <select name="id_categoria" id="id_categoria" onchange="mostrarFormularioCategoria()" required>
        <option value="">-- Selecciona --</option>
        <?php while ($row = $res->fetch_assoc()): ?>
            <option value="<?= $row['id_categoria'] ?>"><?= htmlspecialchars($row['nombre']) ?></option>
        <?php endwhile; ?>
        <option value="otra">Otra...</option>
    </select>

    <div id="form_categoria" style="display: none;">
        <label>Nueva Categoría:</label>
        <input type="text" name="nueva_categoria">

        <label>Descripción:</label>
        <input type="text" name="descripcion_categoria">
    </div>

    <button type="submit">Guardar producto</button>
</form>

<style>
body { font-family: Arial, sans-serif; background: #f1f5f9; }
.formulario {
    max-width: 500px;
    margin: 30px auto;
    background: #ffffff;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 0 12px rgba(0,0,0,0.08);
}
label { display: block; margin-bottom: 6px; font-weight: bold; }
input, select {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 6px;
    border: 1px solid #ccc;
}
button {
    background-color: #111827;
    color: white;
    padding: 12px 15px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
}
button:hover { background-color: #1f2937; }
</style>

<script>
function mostrarFormularioCategoria() {
    const formCat = document.getElementById("form_categoria");
    formCat.style.display = document.getElementById("id_categoria").value === "otra" ? "block" : "none";
}
</script>
