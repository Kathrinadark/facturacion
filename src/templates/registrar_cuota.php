<?php
include 'conexion.php';

$id_factura = $_POST['id_factura'];
$tipo = $_POST['tipo']; // Mensual o Quincenal
$num_cuotas = $_POST['numero_cuotas'];
$valor_total = $_POST['valor_total'];

// Validaciones
if ($tipo === "Quincenal" && $num_cuotas > 20) {
    die("Error: El máximo de cuotas quincenales es 20.");
}

if ($tipo === "Mensual") {
    if ($num_cuotas < 3) {
        die("Error: El mínimo de cuotas mensuales es 3.");
    }
    if ($num_cuotas > 10) {
        die("Error: El máximo de cuotas mensuales es 10.");
    }
}

// Calcular interés
$interes = ($tipo === "Quincenal") ? 0.01 : 0.02;

// Calcular valor de cada cuota con interés
$valor_con_interes = $valor_total + ($valor_total * $interes * $num_cuotas);
$valor_cuota = $valor_con_interes / $num_cuotas;

// Insertar cuotas
for ($i = 1; $i <= $num_cuotas; $i++) {
    $fecha_vencimiento = date('Y-m-d', strtotime("+$i month"));

    $sql = "INSERT INTO cuotas (valor_cuota, numero_cuota, interes, dia_pago, fecha_vencimiento, estado, tipo, id_factura)
            VALUES ('$valor_cuota', '$i', '$interes', CURDATE(), '$fecha_vencimiento', 'Pendiente', '$tipo', '$id_factura')";
    mysqli_query($conexion, $sql);
}

echo "Cuotas registradas correctamente.";
?>
