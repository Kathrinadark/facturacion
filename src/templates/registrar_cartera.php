<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$rol = $_SESSION['rol'] ?? '';

if ($rol !== 'administrador') {
    die("Acceso denegado.");
}

$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

// Recibir ID de factura
$id_factura = isset($_GET['id_factura']) ? intval($_GET['id_factura']) : 0;
if ($id_factura <= 0) die("Factura no válida");

// Obtener datos de la factura y cliente
$sql = "SELECT factura.id_factura, factura.monto, cliente.id_cliente, cliente.nombre 
        FROM factura 
        INNER JOIN cliente ON factura.id_cliente = cliente.id_cliente 
        WHERE factura.id_factura = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_factura);
$stmt->execute();
$result = $stmt->get_result();
$factura = $result->fetch_assoc();

if (!$factura) die("Factura no encontrada.");

// Guardar cartera
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tipo = $_POST['tipo'];
    $numero_cuotas = intval($_POST['numero_cuotas']);
    $fecha_inicio = $_POST['fecha_inicio'];

    // Validaciones
    if ($tipo === 'Mensual') {
        if ($numero_cuotas < 3 || $numero_cuotas > 10) {
            die("Las cuotas mensuales deben estar entre 3 y 10.");
        }
        $interes = 0.02; // 2%
    } elseif ($tipo === 'Quincenal') {
        if ($numero_cuotas > 20) {
            die("Máximo 20 cuotas quincenales.");
        }
        $interes = 0.01; // 1%
    } else {
        die("Tipo de cartera inválido.");
    }

    // Calcular intereses totales
    $total_interes = $factura['monto'] * $interes * $numero_cuotas;
    $total_pagar = $factura['monto'] + $total_interes;
    $valor_cuota = $total_pagar / $numero_cuotas;

    // Insertar en tabla cartera
    $insertCartera = $conn->prepare("INSERT INTO cartera 
        (id_factura, id_cliente, monto_total, tipo, numero_cuotas, interes, fecha_inicio, estado) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Activa')");
    $insertCartera->bind_param(
        "iisdids",
        $factura['id_factura'],
        $factura['id_cliente'],
        $total_pagar,
        $tipo,
        $numero_cuotas,
        $interes,
        $fecha_inicio
    );

    if ($insertCartera->execute()) {
        $id_cartera = $insertCartera->insert_id;

        // Insertar cuotas automáticamente
        for ($i = 1; $i <= $numero_cuotas; $i++) {
            $fecha_vencimiento = ($tipo === 'Mensual')
                ? date("Y-m-d", strtotime("+$i month", strtotime($fecha_inicio)))
                : date("Y-m-d", strtotime("+".($i*15)." days", strtotime($fecha_inicio)));

            $insertCuota = $conn->prepare("INSERT INTO cuotas 
                (id_cartera, numero_cuota, valor_cuota, interes_cuota, fecha_vencimiento, estado) 
                VALUES (?, ?, ?, ?, ?, 'Pendiente')");
            $interes_cuota = $valor_cuota * $interes;
            $insertCuota->bind_param("iidds", $id_cartera, $i, $valor_cuota, $interes_cuota, $fecha_vencimiento);
            $insertCuota->execute();
        }

        // Crear pagaré
        $descripcion = "Pagaré generado automáticamente para la cartera #$id_cartera";
        $insertPagare = $conn->prepare("INSERT INTO pagare (id_cartera, id_cliente, fecha_emision, descripcion) 
                                        VALUES (?, ?, NOW(), ?)");
        $insertPagare->bind_param("iis", $id_cartera, $factura['id_cliente'], $descripcion);
        $insertPagare->execute();

        echo "<script>alert('Cartera registrada con éxito.'); window.location='template.php?page=listar_factura';</script>";
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Cartera</title>
    <link href="../static/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #eef1f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 1.1rem;
        }
        .card {
            border-radius: 20px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
            max-width: 700px;
            width: 100%;
            padding: 25px;
        }
        .card-header {
            background: linear-gradient(135deg, #28a745, #218838);
            color: white;
            font-size: 1.6rem;
            text-align: center;
            border-radius: 15px 15px 0 0;
            font-weight: bold;
            padding: 15px;
        }
        .form-label {
            font-weight: 500;
        }
        .btn-primary {
            background-color: #28a745;
            font-size: 1.1rem;
            padding: 10px 0;
            border: none;
            transition: 0.3s ease-in-out;
        }
        .btn-primary:hover {
            background-color: #1e7e34;
        }
        .btn-secondary {
            font-size: 1.1rem;
            padding: 10px 0;
        }
        .highlight-box {
            background: #eafbea;
            border-left: 6px solid #28a745;
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 10px;
        }
        .highlight-box strong {
            color: #155724;
            font-size: 1.2rem;
        }
        .container-center {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
    </style>
</head>
<body>
    <div class="container-center">
        <div class="card">
            <div class="card-header">
                Registrar Cartera
            </div>
            <div class="card-body">
                <div class="highlight-box">
                    <p><strong>Factura #:</strong> <?= $factura['id_factura'] ?></p>
                    <p><strong>Cliente:</strong> <?= htmlspecialchars($factura['nombre']) ?></p>
                    <p><strong>Monto:</strong> COP $<?= number_format($factura['monto'], 2, ",", ".") ?></p>
                </div>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Tipo de Cartera</label>
                        <select name="tipo" class="form-select form-select-lg" required>
                            <option value="">Seleccione</option>
                            <option value="Mensual">Mensual (2% interés)</option>
                            <option value="Quincenal">Quincenal (1% interés)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Número de Cuotas</label>
                        <input type="number" name="numero_cuotas" class="form-control form-control-lg" required min="3" max="20">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fecha de Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control form-control-lg" required>
                    </div>

                    <div class="d-grid gap-3">
                        <button type="submit" class="btn btn-primary">Registrar Cartera</button>
                        <a href="template.php?page=listar_factura" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
