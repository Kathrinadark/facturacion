<?php
// Incluir la conexión
include 'conexion.php';

// 1️⃣ Recibir el id_factura desde la URL
$id_factura = isset($_GET['id_factura']) ? intval($_GET['id_factura']) : 0;

// Validar que se haya pasado un id_factura
if ($id_factura <= 0) {
    die("Factura no válida.");
}

// 2️⃣ Consulta para traer las cuotas de esta factura
$sql = "
    SELECT c.*, 
           DATEDIFF(c.fecha_vencimiento, CURDATE()) AS dias_restantes
    FROM cuotas c
    WHERE c.id_factura = $id_factura
    ORDER BY c.fecha_vencimiento ASC
";

$result = mysqli_query($conexion, $sql);

// Validar si hay cuotas
if (!$result) {
    die("Error en la consulta: " . mysqli_error($conexion));
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle de Cartera</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container mt-4">

    <h2>Detalle de cartera - Factura #<?= $id_factura ?></h2>
    <a href="listar_factura.php" class="btn btn-secondary mb-3">⬅ Volver</a>

    <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th># Cuota</th>
                <th>Valor</th>
                <th>Fecha de Vencimiento</th>
                <th>Estado</th>
                <th>Alerta</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $row['numero_cuota'] ?></td>
                    <td>$<?= number_format($row['valor'], 0, ',', '.') ?></td>
                    <td><?= $row['fecha_vencimiento'] ?></td>
                    <td><?= $row['estado'] ?></td>
                    <td>
                        <?php
                        // Mostrar alerta según días restantes
                        if ($row['dias_restantes'] <= 0) {
                            echo "<span class='badge bg-danger'>Vencida</span>";
                        } elseif ($row['dias_restantes'] <= 3) {
                            echo "<span class='badge bg-warning text-dark'>Próxima a vencer</span>";
                        } else {
                            echo "<span class='badge bg-success'>Al día</span>";
                        }
                        ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

</body>
</html>
