<?php
if (session_status() === PHP_SESSION_NONE) session_start();



date_default_timezone_set('America/Bogota');

$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) die("Error de conexión: " . $conn->connect_error);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cerrar_caja_total'])) {
    $idEmpleado = intval($_POST['id_empleado']);
    $fecha = $_POST['fecha'];

    // Calcular total ventas del día para este empleado
    $resFacturas = $conn->query("
        SELECT COUNT(*) AS cantidad, SUM(monto) AS total
        FROM factura
        WHERE id_empleado = $idEmpleado AND DATE(fecha_factura) = '$fecha'
    ");
    $factData = $resFacturas->fetch_assoc();
    $total = $factData['total'] ?? 0;
    $cantidad = $factData['cantidad'] ?? 0;

    // Insertar en cierre_caja
    $conn->query("
        INSERT INTO cierre_caja (id_empleado, fecha, total, cantidad_facturas)
        VALUES ($idEmpleado, '$fecha', $total, $cantidad)
    ");

    // Actualizar la caja como cerrada
    $conn->query("
        UPDATE caja
        SET estado = 'cerrada', fecha_cierre = NOW(), monto_cierre = $total
        WHERE id_empleado = $idEmpleado AND DATE(fecha_apertura) = '$fecha'
    ");

    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <script>
    Swal.fire({
        title: '✅ Cierre de caja exitoso',
        text: 'La caja ha sido cerrada correctamente.',
        icon: 'success',
        confirmButtonText: 'OK'
    }).then(() => {
        window.location.href = 'template.php?page=cierre_caja';
    });
    </script>";
    exit;
}


$fecha = $_GET['fecha'] ?? date('Y-m-d');

$cierres_por_cajero = [];
$totales_generales = [];
$total_general = 0;

$consulta = $conn->query("
    SELECT f.id_factura, e.id_empleado, e.nombre AS cajero, m.nombre AS metodo, f.monto, c.nombre AS cliente
    FROM factura f
    JOIN empleados e ON f.id_empleado = e.id_empleado
    JOIN modo_pago m ON f.num_pago = m.num_pago
    JOIN cliente c ON f.id_cliente = c.id_cliente
    WHERE DATE(f.fecha_factura) = '$fecha'
    ORDER BY e.nombre, m.nombre
");

while ($row = $consulta->fetch_assoc()) {
    $id_empleado = $row['id_empleado'];
    $cajero = $row['cajero'];
    $metodo = $row['metodo'];
    $monto = (float)$row['monto'];
    $cliente = $row['cliente'];
    $id_factura = $row['id_factura'];

    $detalle_res = $conn->query("
        SELECT p.nombre, df.cantidad, df.subtotal
        FROM detalle_factura df
        JOIN producto p ON df.id_producto = p.id_producto
        WHERE df.id_factura = $id_factura
    ");
    $productos = [];
    while ($d = $detalle_res->fetch_assoc()) {
        $productos[] = $d;
    }

    $cierres_por_cajero[$cajero]['id_empleado'] = $id_empleado;
    $cierres_por_cajero[$cajero]['metodos'][$metodo]['total'] =
        ($cierres_por_cajero[$cajero]['metodos'][$metodo]['total'] ?? 0) + $monto;
    $cierres_por_cajero[$cajero]['metodos'][$metodo]['facturas'][] = [
        'id' => $id_factura,
        'cliente' => $cliente,
        'monto' => $monto,
        'productos' => $productos
    ];
    $cierres_por_cajero[$cajero]['total'] = ($cierres_por_cajero[$cajero]['total'] ?? 0) + $monto;

    $totales_generales[$metodo] = ($totales_generales[$metodo] ?? 0) + $monto;
    $total_general += $monto;
}
?>

<div class="contenedor">
    <h2>Cierre de Caja - <?= $fecha ?></h2><br>

    <form method="GET" class="form-filtro">
        <input type="hidden" name="page" value="cierre_caja">
        <label>Fecha:</label>
        <input type="date" name="fecha" value="<?= $fecha ?>" required>
        <button>Consultar</button>
    </form>

    <?php foreach ($cierres_por_cajero as $cajero => $datos): ?>
        <div class="tarjeta">
            <div class="tarjeta-encabezado">
                <div>
                    <?= htmlspecialchars($cajero) ?>

                    <?php
                    $montoApertura = 0;
                    $idEmp = $datos['id_empleado'];
                    $resCaja = $conn->query("
                        SELECT monto_inicial FROM caja
                        WHERE id_empleado = $idEmp
                        AND DATE(fecha_apertura) = '$fecha'
                        LIMIT 1
                    ");
                    if ($resCaja && $resCaja->num_rows > 0) {
                        $rowCaja = $resCaja->fetch_assoc();
                        $montoApertura = (float)$rowCaja['monto_inicial'];
                    }
                     $montoApertura = 0;
                    $estadoCaja = 'abierta';
                    $idEmp = $datos['id_empleado'];

                    $resCaja = $conn->query("
                        SELECT monto_inicial, estado FROM caja
                        WHERE id_empleado = $idEmp
                        AND DATE(fecha_apertura) = '$fecha'
                        LIMIT 1
                    ");

                    if ($resCaja && $resCaja->num_rows > 0) {
                        $rowCaja = $resCaja->fetch_assoc();
                        $montoApertura = (float)$rowCaja['monto_inicial'];
                        $estadoCaja = $rowCaja['estado'];
                    }

                    $montoFinalCaja = $montoApertura + $datos['total'];

                    $montoFinalCaja = $montoApertura + $datos['total'];
                    ?>

                    <div style="font-size: 13px; margin-top: 5px;">
                        💼 Monto Inicial: <strong style="color:#007acc">COP $<?= number_format($montoApertura, 0, ',', '.') ?></strong><br>
                        🧾 Total Ventas: <strong style="color:#28a745">COP $<?= number_format($datos['total'], 0, ',', '.') ?></strong><br>
                        📦 Total Caja: <strong style="color:#e55300">COP $<?= number_format($montoFinalCaja, 0, ',', '.') ?></strong>
                    </div>

                    <?php
                    $idEmp = $datos['id_empleado']; // ID del cajero actual

                    // Verificar si ya se cerró la caja para ese cajero en esa fecha
                    $resCierre = $conn->query("SELECT * FROM cierre_caja WHERE id_empleado = $idEmp AND fecha = '$fecha'");
                    if ($resCierre && $resCierre->num_rows > 0): ?>
                        <div style="margin-top: 10px; color: green;">
                            ✅ Caja ya cerrada para este cajero
                        </div>
                    <?php else: ?>
                        <form method="POST" id="form-cerrar-caja-<?= $idEmp ?>" style="display:inline-block; margin-top:10px;">
                            <input type="hidden" name="cerrar_caja_total" value="1">
                            <input type="hidden" name="id_empleado" value="<?= $idEmp ?>">
                            <input type="hidden" name="fecha" value="<?= $fecha ?>">
                            
                        </form>
                    <?php endif; ?>

                    <?php if ($estadoCaja === 'abierta'): ?>
                        <form method="POST" id="form-cerrar-caja-<?= $datos['id_empleado'] ?>" style="display:inline-block;                     margin-top:10px;">
                            <input type="hidden" name="cerrar_caja_total" value="1">
                            <input type="hidden" name="id_empleado" value="<?= $datos['id_empleado'] ?>">
                            <input type="hidden" name="fecha" value="<?= $fecha ?>">
                            <button type="button" class="btn-cerrar-caja" onclick="confirmarCerrarCaja(<?= $datos['id_empleado'] ?>)">
                                Cerrar Caja Total
                            </button>
                        </form>
                    <?php else: ?>
                        <div style="margin-top:10px; color: green; font-weight: bold;">
                            
                        </div>
                    <?php endif; ?>


                </div>
                <button type="button" onclick="mostrarModal('<?= md5($cajero) ?>')">Ver Detalles</button>
            </div>
        </div>

        <div class="modal" id="modal-<?= md5($cajero) ?>">
            <div class="modal-contenido">
                <span class="cerrar" onclick="cerrarModal('<?= md5($cajero) ?>')">&times;</span>
                <h3><?= htmlspecialchars($cajero) ?> - Detalles</h3>

                <?php foreach ($datos['metodos'] as $metodo => $info): ?>
                    <h4><?= htmlspecialchars($metodo) ?> - Total: <span style='color:green'>COP $<?= number_format($info['total'], 0, ',', '.') ?></span></h4>
                    <table>
                        <thead><tr><th># Factura</th><th>Cliente</th><th>Monto</th></tr></thead>
                        <tbody>
                        <?php foreach ($info['facturas'] as $f): ?>
                            <?php $idUnique = 'productos-' . $f['id'] . '-' . md5($metodo . $cajero); ?>
                            <tr>
                                <td><?= $f['id'] ?></td>
                                <td><?= htmlspecialchars($f['cliente']) ?></td>
                                <td><strong style="color:green">COP $<?= number_format($f['monto'], 0, ',', '.') ?></strong></td>
                            </tr>
                            <tr>
                                <td colspan="3" style="text-align: left;">
                                    <button type="button" class="btn-ver-productos" data-target="<?= $idUnique ?>">
                                        🧾 Ver productos vendidos
                                    </button>
                                    <ul id="<?= $idUnique ?>" class="productos-lista" style="display: none; margin-top: 5px; padding-left: 20px;">
                                        <?php foreach ($f['productos'] as $p): ?>
                                            <li><?= htmlspecialchars($p['nombre']) ?> × <?= $p['cantidad'] ?> —
                                                <span style="color:gray">COP $<?= number_format($p['subtotal'], 0, ',', '.') ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endforeach; ?>

                <h4>Total del Cajero: <span style="color:#007acc">COP $<?= number_format($datos['total'], 0, ',', '.') ?></span></h4>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="tarjeta resumen">
        <h3>Cierre General del Día</h3>
        <table>
            <thead><tr><th>Método de Pago</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($totales_generales as $metodo => $total): ?>
                    <tr><td><?= htmlspecialchars($metodo) ?></td><td><strong>COP $<?= number_format($total, 0, ',', '.') ?></strong></td></tr>
                <?php endforeach; ?>
                <tr class="total"><td><strong>Total General</strong></td><td><strong style="color:green">COP $<?= number_format($total_general, 0, ',', '.') ?></strong></td></tr>
            </tbody>
        </table>
    </div>
</div>

<style>
.contenedor { max-width: 100%; margin: auto; padding: 20px; font-family: sans-serif; }
.tarjeta { background: #fff; border-radius: 8px; padding: 15px; margin-bottom: 10px; box-shadow: 0 0 5px rgba(0,0,0,0.1); }
.tarjeta-encabezado { display: flex; justify-content: space-between; font-weight: bold; align-items: center; }
.resumen { background: #e8f0fe; margin-top: 20px; }
.form-filtro { display: flex; gap: 10px; align-items: center; margin-bottom: 20px; flex-wrap: wrap; }
.form-filtro input[type="date"] { padding: 6px; border: 1px solid #ccc; border-radius: 5px; }
.form-filtro button { background: #007acc; color: white; border: none; padding: 6px 12px; border-radius: 5px; cursor: pointer; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
thead { background: #007acc; color: white; }
.total { background: #d4edda; }
.modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
.modal-contenido { background: #fff; margin: 10vh auto; padding: 20px; width: 90%; max-width: 700px; border-radius: 8px; max-height: 80vh; overflow-y: auto; }
.cerrar { float: right; font-size: 24px; cursor: pointer; }
.btn-ver-productos { background: none; border: none; color: #007acc; cursor: pointer; font-size: 14px; text-align: left; padding: 4px 0; }
.btn-ver-productos:hover { color: #005f99; text-decoration: underline; }
.btn-cerrar-caja {
    background-color: #dc3545;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
}
.btn-cerrar-caja:hover {
    background-color: #c82333;
}

</style>

<script>
function mostrarModal(id) {
    document.getElementById("modal-" + id).style.display = "block";
}
function cerrarModal(id) {
    document.getElementById("modal-" + id).style.display = "none";
}
</script>

<!-- ✅ Carga el JS para abrir/ocultar productos vendidos -->
<script src="src/static/js/cierre_caja.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmarCerrarCaja(idEmpleado) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: 'Esta acción cerrará la caja del cajero.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#aaa',
        confirmButtonText: 'Sí, cerrar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('form-cerrar-caja-' + idEmpleado).submit();
        }
    });
}
</script>

