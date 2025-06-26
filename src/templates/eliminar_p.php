<?php
require_once 'conexion.php';
$id = $_GET['id'] ?? 0;
if ($id > 0) {
    $stmt = $mysqli->prepare("DELETE FROM producto WHERE id_producto = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: listar_p.php");
        exit;
    } else {
        echo "Error al eliminar: " . $mysqli->error;
    }
} else {
    echo "ID no válido.";
}
?>