<?php
require_once 'conexion.php';

// Obtener el ID del producto
$id = $_GET['id'] ?? null;

if (!$id) {
    echo "ID de producto no proporcionado.";
    exit;
}

// Eliminar directamente
$delete = $mysqli->prepare("DELETE FROM producto WHERE id_producto = ?");
$delete->bind_param("i", $id);

if ($delete->execute()) {
    header("Location: template.php?page=productos");
    exit;
} else {
    echo "Error al eliminar el producto: " . $delete->error;
}
?>