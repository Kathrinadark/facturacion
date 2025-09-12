<?php
include 'conexion.php';

$term = $_GET['term'];

$query = $mysqli->prepare("SELECT id_producto, nombre, precio_venta, stock FROM producto WHERE nombre LIKE CONCAT('%', ?, '%') LIMIT 10");
$query->bind_param("s", $term);
$query->execute();
$result = $query->get_result();

$suggestions = [];
while ($row = $result->fetch_assoc()) {
    $suggestions[] = [
        'label' => $row['nombre'],
        'value' => $row['nombre'],
        'id_producto' => $row['id_producto'],
        'precio_venta' => $row['precio_venta'],
        'stock' => $row['stock']
    ];
}

echo json_encode($suggestions);
?>
