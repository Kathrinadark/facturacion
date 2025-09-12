<?php
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = $_POST['id_producto'];
    $nombre = $_POST['nombre'];
    $costo_unidad = $_POST['costo_unidad'];
    $precio_venta = $_POST['precio_venta'];
    $stock = $_POST['stock'];
    $id_categoria = $_POST['id_categoria'];

    // Validación simple
    if (empty($nombre) || $costo_unidad <= 0 || $precio_venta <= 0 || $stock < 0 || !is_numeric($id_categoria)) {
        die("⚠️ Datos inválidos, verifique el formulario.");
    }

    $sql = "UPDATE producto SET nombre = ?, costo_unidad = ?, precio_venta = ?, stock = ?, id_categoria = ? WHERE id_producto = ?";
    $stmt = $mysqli->prepare($sql);

    if (!$stmt) {
        die("❌ Error en prepare(): " . $mysqli->error);
    }

    $stmt->bind_param("sddiii", $nombre, $costo_unidad, $precio_venta, $stock, $id_categoria, $id);

    if ($stmt->execute()) {
        header("Location: ../../template.php?page=productos");
        exit;
    } else {
        echo "❌ Error al actualizar el producto: " . $stmt->error;
    }
} else {
    echo "⛔ Acceso no permitido.";
}

