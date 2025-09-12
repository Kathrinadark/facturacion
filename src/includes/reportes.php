<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    echo "<script>alert('Acceso denegado'); location.href='template.php?page=dashboard';</script>";
    exit;
}
date_default_timezone_set('America/Bogota');
$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) die("Error DB: " . $conn->connect_error);

$mensaje = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_reporte'])) {
    $id = (int)$_POST['eliminar_reporte'];

    $stmt_delete = $conn->prepare("DELETE FROM reporte_diario WHERE id_reporte = ?");
    $stmt_delete->bind_param("i", $id);

    if ($stmt_delete->execute()) {
        $mensaje = "✅ Reporte eliminado correctamente.";
    } else {
        $mensaje = "❌ Error al eliminar el reporte.";
    }

    $stmt_delete->close();
}


// Guardar solo si es POST y guardar_reporte viene explícitamente
// Guardar solo si es POST y guardar_reporte viene explícitamente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_reporte']) && $_POST['guardar_reporte'] === "1") {
    $fecha = $_POST['fecha'];
    $id_empleado = $_POST['id_empleado'] !== '' ? (int)$_POST['id_empleado'] : null;
    $num_pago = $_POST['num_pago'] !== '' ? (int)$_POST['num_pago'] : null;
    $total = (float)$_POST['total'];
    $cantidad = (int)$_POST['cantidad'];
    $promedio = (float)$_POST['promedio'];

    $sql_check = "SELECT id_reporte FROM reporte_diario 
                  WHERE fecha = ? AND 
                  ((id_empleado = ?) OR (id_empleado IS NULL AND ? IS NULL)) AND 
                  ((metodo_pago = ?) OR (metodo_pago IS NULL AND ? IS NULL))";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("siiii", $fecha, $id_empleado, $id_empleado, $num_pago, $num_pago);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        // Ya existe, hacer UPDATE
        $row = $result_check->fetch_assoc();
        $id_reporte = $row['id_reporte'];

        $sql_update = "UPDATE reporte_diario 
                       SET monto = ?, cantidad = ?, promedio = ?, creado_en = NOW()
                       WHERE id_reporte = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("dddi", $total, $cantidad, $promedio, $id_reporte);
        $stmt_update->execute();

        $mensaje = "✅ Reporte actualizado correctamente.";
    } else {
        // Insertar uno nuevo
        $sql_insert = "INSERT INTO reporte_diario (fecha, id_empleado, metodo_pago, monto, cantidad, promedio, creado_en)
                       VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("siiidd", $fecha, $id_empleado, $num_pago, $total, $cantidad, $promedio);
        $stmt_insert->execute();

        $mensaje = "✅ Reporte guardado correctamente.";
    }

    $stmt_check->close();
}


// Capturar filtros por GET
$modo_reporte = $_GET['modo_reporte'] ?? 'dia';
$fecha = $_GET['fecha'] ?? date('Y-m-d');
$mes = $_GET['mes'] ?? date('Y-m');
$id_empleado = $_GET['id_empleado'] ?? '';
$num_pago = $_GET['num_pago'] ?? '';

$empleados = $conn->query("SELECT id_empleado, nombre FROM empleados ORDER BY nombre");
$pagos = $conn->query("SELECT num_pago, nombre FROM modo_pago");

$params = [];
$types = "";
$sql = "SELECT f.id_factura, f.fecha_factura, f.monto, c.nombre AS cliente, e.nombre AS cajero, mp.nombre AS metodo
        FROM factura f
        JOIN cliente c ON f.id_cliente = c.id_cliente
        JOIN empleados e ON f.id_empleado = e.id_empleado
        JOIN modo_pago mp ON f.num_pago = mp.num_pago
        WHERE ";

if ($modo_reporte === 'dia') {
    $sql .= "DATE(f.fecha_factura) = ?";
    $params[] = $fecha;
    $types .= "s";
} else {
    $sql .= "DATE_FORMAT(f.fecha_factura, '%Y-%m') = ?";
    $params[] = $mes;
    $types .= "s";
}

if (!empty($id_empleado)) {
    $sql .= " AND f.id_empleado = ?";
    $params[] = $id_empleado;
    $types .= "i";
}
if (!empty($num_pago)) {
    $sql .= " AND f.num_pago = ?";
    $params[] = $num_pago;
    $types .= "i";
}

$sql .= " ORDER BY f.fecha_factura DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$facturas = [];
$total = 0;
while ($row = $res->fetch_assoc()) {
    $facturas[] = $row;
    $total += $row['monto'];
}
$cantidad = count($facturas);
$promedio = $cantidad > 0 ? $total / $cantidad : 0;
// Obtener ventas por cajero
$ventas_por_cajero = [];
$queryCajeros = "
    SELECT e.nombre AS cajero, SUM(f.monto) AS total
    FROM factura f
    JOIN empleados e ON f.id_empleado = e.id_empleado
    WHERE ";
$params_cajero = [];
$types_cajero = "";

if ($modo_reporte === 'dia') {
    $queryCajeros .= "DATE(f.fecha_factura) = ?";
    $params_cajero[] = $fecha;
    $types_cajero .= "s";
} else {
    $queryCajeros .= "DATE_FORMAT(f.fecha_factura, '%Y-%m') = ?";
    $params_cajero[] = $mes;
    $types_cajero .= "s";
}

if (!empty($num_pago)) {
    $queryCajeros .= " AND f.num_pago = ?";
    $params_cajero[] = $num_pago;
    $types_cajero .= "i";
}

$queryCajeros .= " GROUP BY e.id_empleado";

$stmtCajeros = $conn->prepare($queryCajeros);
$stmtCajeros->bind_param($types_cajero, ...$params_cajero);
$stmtCajeros->execute();
$resCajeros = $stmtCajeros->get_result();

$ventas_por_cajero = [];
while ($row = $resCajeros->fetch_assoc()) {
    $ventas_por_cajero[] = $row;
}


$reporte_guardado = $conn->query("
    SELECT r.*, e.nombre AS cajero, m.nombre AS metodo 
    FROM reporte_diario r
    LEFT JOIN empleados e ON r.id_empleado = e.id_empleado
    LEFT JOIN modo_pago m ON r.metodo_pago = m.num_pago
    ORDER BY r.fecha DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Diario</title>
    <link rel="stylesheet" href="src/static/css/bootstrap.min.css">
    <style>
         h2 {
            text-align: center;
            margin-bottom: 30px;
            color:rgb(0, 0, 0);
        }

        .container { background: #fff; padding: 20px; border-radius: 10px; max-width: 1100px; margin: auto; }
        .filtros, .acciones { margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
        thead { background: #343a40; color: #fff; }
        .resumen { margin-top: 20px; font-weight: bold; }
        .acciones button { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; }
        .btn-guardar { background: #28a745; color: white; }
        .btn-imprimir { background: #007bff; color: white; }
        .mensaje { text-align: center; margin-bottom: 15px; font-weight: bold; }

    .solo-impresion {
    display: none;
}

@media print {
    * {
        visibility: hidden;
    }

    #reporte, #reporte * {
        visibility: visible;
    }

    .solo-impresion {
        display: block;
    }

    #reporte {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        padding: 30px;
        border: 2px solid #4CAF50;
        border-radius: 10px;
        box-shadow: 0 0 10px #ccc;
    }

    #reporte-header {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    margin-bottom: 20px;
}

#reporte-header img {
    height: 80px;
}

#reporte-header .info-empresa {
    text-align: left;
}

#reporte-header .info-empresa h1 {
    font-size: 24px;
    margin: 0;
    color: #003366;
}

#reporte-header .info-empresa p {
    margin: 0;
    font-size: 14px;
    color: #333;
}


    #reporte p {
        font-size: 13px;
        margin: 0;
        color: #333;
    }

    /* ... el resto de tu CSS */


    #reporte h1 {
        font-size: 24px;
        color: #4CAF50;
        margin-bottom: 5px;
        text-align:center;
    }

    #reporte p {
        font-size: 13px;
        margin: 0;
        color: #333;
    }

    #reporte table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 25px;
        border-radius: 5px;
        overflow: hidden;
    }

    #reporte th {
        background-color: #4CAF50;
        color: white;
        font-weight: bold;
        padding: 8px;
    }

    #reporte td {
        padding: 8px;
        border: 1px solid #ddd;
    }

    .resumen p {
        font-size: 14px;
        color: #333;
        margin-top: 10px;
    }

    .filtros, .acciones, .mensaje {
        display: none !important;
    }

    @page {
        margin: 20mm;
    }
}
/* .metricas {
  display: flex;
  gap: 20px;
  justify-content: center;
  margin-bottom: 20px;
  flex-wrap: wrap;
} */
.card-metrica {
  background: #f0fff4;
  border: 1px solid #28a745;
  border-radius: 10px;
  padding: 15px 25px;
  font-weight: bold;
  color: #155724;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
/* @media print {
  .metricas {
    display: none;
  }
} */



    </style>
</head>
<body>
<!-- <div class="container">
    <div class="metricas">
  <div class="card-metrica">💰 Total: 59.700 COP</div>
  <div class="card-metrica">📄 Facturas: 3</div>
  <div class="card-metrica">📊 Promedio: 19.900 COP</div>
</div> -->
    <h2>📅 Reporte <?= $modo_reporte === 'mes' ? 'Mensual' : 'Diario' ?> de Facturación</h2>
    <?php if ($mensaje): ?>
        <div class="alert alert-info mensaje"><?= $mensaje ?></div>
    <?php endif; ?>
    <form method="GET" class="filtros">
        <input type="hidden" name="page" value="reportes">

        <select name="modo_reporte" onchange="toggleFecha(this.value)">
            <option value="dia" <?= ($modo_reporte == 'dia') ? 'selected' : '' ?>>Por Día</option>
            <option value="mes" <?= ($modo_reporte == 'mes') ? 'selected' : '' ?>>Por Mes</option>
        </select>

        <input type="date" name="fecha" id="fecha_dia" value="<?= $fecha ?>" style="<?= ($modo_reporte == 'mes') ? 'display:none;' : '' ?>">

        <input type="month" name="mes" id="fecha_mes" value="<?= $mes ?>" style="<?= ($modo_reporte == 'mes') ? '' : 'display:none;' ?>">

        <select name="id_empleado">
            <option value="">Todos los cajeros</option>
            <?php $empleados->data_seek(0); while ($e = $empleados->fetch_assoc()): ?>
                <option value="<?= $e['id_empleado'] ?>" <?= ($e['id_empleado'] == $id_empleado) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($e['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="num_pago">
            <option value="">Todos los métodos</option>
            <?php $pagos->data_seek(0); while ($m = $pagos->fetch_assoc()): ?>
                <option value="<?= $m['num_pago'] ?>" <?= ($m['num_pago'] == $num_pago) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit">Filtrar</button>
    </form>
    <?php if ($facturas): ?>
    <div id="reporte">
            <div class="solo-impresion" id="reporte-header">
    <img src="src/static/img/logo_factora_nova.jpg" alt="Logo Factoranova">
    <div class="info-empresa">
        <h1>FACTORANOVA</h1>
        <p>Billing System</p>
        <p>Fecha de impresión: <?= date('d/m/Y') ?> | Hora: <?= date('H:i') ?></p>
        <p>Reporte <?= ucfirst($modo_reporte) ?> de Ventas</p>
    </div>
</div>

        

        <table>
            <thead>
                <tr><th>ID</th><th>Fecha</th><th>Cliente</th><th>Cajero</th><th>Método</th><th>Monto</th></tr>
            </thead>
            <tbody>
                <?php foreach ($facturas as $f): ?>
                <tr>
                    <td><?= $f['id_factura'] ?></td>
                    <td><?= $f['fecha_factura'] ?></td>
                    <td><?= htmlspecialchars($f['cliente']) ?></td>
                    <td><?= htmlspecialchars($f['cajero']) ?></td>
                    <td><?= htmlspecialchars($f['metodo']) ?></td>
                    <td><?= number_format($f['monto'], 0, ",", ".") ?> COP</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="resumen">
            <p>Total <?= $modo_reporte === 'mes' ? 'Mensual' : 'Diario' ?>: <?= number_format($total, 0, ",", ".") ?> COP</p>
            <p>Facturas: <?= $cantidad ?></p>
            <p>Promedio por factura: <?= number_format($promedio, 0, ",", ".") ?> COP</p>
        </div>
        


    </div>
    <form method="POST" class="acciones">
        <input type="hidden" name="guardar_reporte" value="1">
        <input type="hidden" name="fecha" value="<?= $modo_reporte === 'mes' ? $mes . '-01' : $fecha ?>">
        <input type="hidden" name="id_empleado" value="<?= $id_empleado ?>">
        <input type="hidden" name="num_pago" value="<?= $num_pago ?>">
        <input type="hidden" name="total" value="<?= $total ?>">
        <input type="hidden" name="cantidad" value="<?= $cantidad ?>">
        <input type="hidden" name="promedio" value="<?= $promedio ?>">
        <button type="submit" class="btn-guardar">💾 Guardar Reporte</button>
        <button type="button" class="btn-imprimir" onclick="window.print()">🖨 Imprimir</button>
    </form>
    <?php else: ?>
        <p style="color:red;">No hay facturas para esta fecha o mes.</p>
    <?php endif; ?>
    <h3 class="mt-4">📄 Reportes Guardados</h3>
    <table>
        <thead>
            <tr>
                <th>Fecha</th><th>Cajero</th><th>Método</th><th>Total</th><th>Cantidad</th><th>Promedio</th><th>Guardado</th><th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($r = $reporte_guardado->fetch_assoc()): ?>
            <tr>
    <td><?= $r['fecha'] ?></td>
    <td><?= $r['cajero'] ?? 'Todos' ?></td>
    <td><?= $r['metodo'] ?? 'Todos' ?></td>
    <td><?= isset($r['monto']) ? number_format($r['monto'], 0, ",", ".") . ' COP' : '—' ?></td>
    <td><?= $r['cantidad'] ?></td>
    <td><?= number_format($r['promedio'], 0, ",", ".") ?> COP</td>
    <td><?= $r['creado_en'] ?? '—' ?></td>
    <td>
        <form method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este reporte?');" style="margin:0;">
            <input type="hidden" name="eliminar_reporte" value="<?= $r['id_reporte'] ?>">
            <button type="submit" class="btn-danger">🗑</button>
        </form>
    </td>
</tr>

            <?php endwhile; ?>
        </tbody>
    </table>
    <!-- <div style="text-align: center; margin-top: 20px;">
            <button id="btnEstadisticas" class="btn btn-info">📈 Ver estadísticas</button>
        </div>
        <div id="contenedorGrafica" style="display: none; margin-top: 30px;">
            <h4 style="text-align: center;">📊 Ventas por Cajero</h4>
            <canvas id="graficaVentas" height="100"></canvas>
        </div> -->
</div>

<script>
function toggleFecha(modo) {
    document.getElementById('fecha_dia').style.display = (modo === 'dia') ? '' : 'none';
    document.getElementById('fecha_mes').style.display = (modo === 'mes') ? '' : 'none';
}
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="src/static/js/graficas.js"></script>

<script>
  const ventasPorCajero = <?= json_encode($ventas_por_cajero) ?>;

  const labels = ventasPorCajero.map(item => item.cajero);
  const data = ventasPorCajero.map(item => parseFloat(item.total));

  document.getElementById('btnEstadisticas').addEventListener('click', function () {
    const contenedor = document.getElementById('contenedorGrafica');
    contenedor.style.display = contenedor.style.display === 'none' ? 'block' : 'none';

    if (!contenedor.dataset.graficaCreada) {
      const ctx = document.getElementById('graficaVentas').getContext('2d');
      new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Ventas por Cajero',
            data: data,
            backgroundColor: '#4CAF50'
          }]
        },
        options: {
          responsive: true,
          plugins: { legend: { display: false } },
          scales: {
            y: {
              beginAtZero: true,
              title: { display: true, text: 'COP' }
            }
          }
        }
      });
      contenedor.dataset.graficaCreada = "true";
    }
  });
</script>

</body>
</html>