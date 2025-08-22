<?php
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    echo "<script>alert('Acceso denegado'); window.location.href='template.php?page=listar_factura';</script>";
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>alert('ID no válido'); window.location.href='template.php?page=listar_factura';</script>";
    exit;
}

$id_factura = (int)$_GET['id'];
require_once 'conexion.php';

$stmt = $mysqli->prepare("SELECT estado FROM factura WHERE id_factura = ?");
$stmt->bind_param("i", $id_factura);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Factura no encontrada'); window.location.href='template.php?page=listar_factura';</script>";
    exit;
}

$estado = $result->fetch_assoc()['estado'];
if ($estado === 'anulada') {
    echo "<script>alert('Factura ya está anulada'); window.location.href='template.php?page=listar_factura';</script>";
    exit;
}

$stmt = $mysqli->prepare("UPDATE factura SET estado = 'anulada' WHERE id_factura = ?");
$stmt->bind_param("i", $id_factura);
if ($stmt->execute()) {
    echo "<script>alert('Factura anulada correctamente'); window.location.href='template.php?page=listar_factura';</script>";
} else {
    echo "<script>alert('Error al anular'); window.location.href='template.php?page=listar_factura';</script>";
}
?>
