<?php
include 'conexion.php';

$term = $_GET['term'];

$query = $mysqli->prepare("SELECT id_cliente, nombre, apellido FROM cliente WHERE nombre LIKE CONCAT('%', ?, '%') OR apellido LIKE CONCAT('%', ?, '%') LIMIT 10");
$query->bind_param("ss", $term, $term);
$query->execute();
$result = $query->get_result();

$suggestions = [];
while ($row = $result->fetch_assoc()) {
    $suggestions[] = [
        'label' => $row['nombre'] . ' ' . $row['apellido'],
        'value' => $row['nombre'] . ' ' . $row['apellido'],
        'id_cliente' => $row['id_cliente']
    ];
}

echo json_encode($suggestions);
?>
