<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$rol = $_SESSION['rol'] ?? '';

if ($rol !== 'administrador') {
    die("Acceso denegado.");
}

// Conexión a la base de datos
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
        /* ===== ESTILOS GENERALES ===== */
        body {
            background: linear-gradient(135deg, #f8f9fa, #e9f9ee);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        .container-center {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* ===== CARD ===== */
        .card-custom {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 6px 25px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 100%;
            overflow: hidden;
            padding: 20px;
            animation: fadeIn 0.6s ease-in-out;
        }

        /* ===== HEADER ===== */
        .card-header-custom {
            background: #28a745;
            color: white;
            text-align: center;
            padding: 18px;
            font-size: 1.6rem;
            font-weight: bold;
            letter-spacing: 1px;
            margin: -20px -20px 20px -20px; /* Se expande a todo el ancho */
        }

        /* ===== INFO FACTURA ===== */
        .highlight-box {
            background: #eaf9f0;
            border-left: 5px solid #28a745;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .highlight-box p {
            margin: 8px 0;
            font-size: 1rem;
        }
        .highlight-box strong {
            color: #155724;
        }

        /* ===== FORMULARIO ===== */
        .form-label {
            font-weight: 600;
            color: #333;
        }
        .form-control, .form-select {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            transition: all 0.2s ease-in-out;
        }
        .form-control:focus, .form-select:focus {
            border-color: #28a745;
            box-shadow: 0 0 5px rgba(40,167,69,0.5);
        }

        /* ===== BOTONES ===== */
        .btn-primary, .btn-secondary {
            width: 100%;
            padding: 12px;
            font-size: 1rem;
            font-weight: bold;
            border: none;
            transition: 0.3s;
            margin-top: 10px;
        }
        .btn-primary {
            background: #28a745;
        }
        .btn-primary:hover {
            background: #218838;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }

        /* ===== ANIMACIÓN ===== */
        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(-10px);}
            to {opacity: 1; transform: translateY(0);}
        }
    </style>
</head>
<body>
    <div class="container-center">
        <div class="card-custom">
            <div class="card-header-custom">
                Registrar Cartera
            </div>
            <div class="card-body">
                <!-- Información de la factura -->
                <div class="highlight-box">
                    <p><strong>Factura #:</strong> <?= $factura['id_factura'] ?></p>
                    <p><strong>Cliente:</strong> <?= htmlspecialchars($factura['nombre']) ?></p>
                    <p><strong>Monto:</strong> COP $<?= number_format($factura['monto'], 2, ",", ".") ?></p>
                </div>

                <!-- Formulario -->
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Tipo de Cartera</label>
                        <select name="tipo" class="form-select" required>
                            <option value="">Seleccione</option>
                            <option value="Mensual">Mensual (2% interés)</option>
                            <option value="Quincenal">Quincenal (1% interés)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Número de Cuotas</label>
                        <input type="number" name="numero_cuotas" class="form-control" required min="3" max="20">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fecha de Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Registrar</button>
                    <a href="template.php?page=listar_factura" class="btn btn-secondary">Cancelar</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
