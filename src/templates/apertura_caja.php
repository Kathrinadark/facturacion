<?php

$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$mensaje = "";

// Procesar apertura
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_cajero = $_POST["id_cajero"];
    $monto_inicial = floatval(str_replace(',', '.', $_POST["monto_inicial"]));


    $verifica = $conn->prepare("SELECT * FROM caja WHERE id_empleado = ? AND estado = 'abierta'");
    $verifica->bind_param("i", $id_cajero);
    $verifica->execute();
    $resultado = $verifica->get_result();

    if ($resultado->num_rows > 0) {
        $mensaje = "<div class='alert alert-warning text-center'>❌ Ese cajero ya tiene una caja abierta.</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO caja (id_empleado, fecha_apertura, monto_inicial, estado) VALUES (?, NOW(), ?, 'abierta')");
        $stmt->bind_param("id", $id_cajero, $monto_inicial);
        if ($stmt->execute()) {
            $mensaje = "<div class='alert alert-success text-center'>✅ Apertura de caja registrada correctamente.</div>";
        } else {
            $mensaje = "<div class='alert alert-danger text-center'>❌ Error al registrar apertura.</div>";
        }
    }
}

// Obtener cajeros
$cajeros = $conn->query("SELECT id_empleado, nombre FROM empleados WHERE rol = 'cajero'");
?>

<!-- ESTILOS SOLO PARA EL CONTENIDO -->
<style>
    .contenedor-caja {
        max-width: 700px;
        margin: 30px auto;
        padding: 30px;
        background: #ffffff;
        border-radius: 15px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .contenedor-caja h3 {
        font-weight: bold;
        color:rgb(3, 3, 3);
        text-align: center;
        margin-bottom: 30px;
    }

    .form-label {
        font-weight: bold;
        color: #333;
    }

    .form-control,
    .form-select {
        border-radius: 10px;
        border: 1px solid #ced4da;
        padding: 10px;
        width: 100%;
        box-sizing: border-box;
    }

    .btn-verde {
        background-color:rgb(3, 3, 3);
        color: white;
        border: none;
        border-radius: 10px;
        padding: 10px 30px;
        font-weight: bold;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    .btn-verde:hover {
        background-color:rgba(26, 26, 26, 0.74);
    }

    .alert {
        padding: 12px 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-weight: bold;
        text-align: center;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
    }

    .alert-warning {
        background-color: #fff3cd;
        color: #856404;
    }

    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
    }

    .row-caja {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
    }

    .col-50 {
        flex: 1 1 48%;
    }

    @media (max-width: 600px) {
        .col-50 {
            flex: 1 1 100%;
        }
    }
</style>

<div class="contenedor-caja">
    <h3>Apertura de Caja</h3>

    <?= $mensaje ?>

    <form method="POST">
        <div class="row-caja">
            <div class="col-50">
                <label for="id_cajero" class="form-label">Seleccionar Cajero:</label>
                <select name="id_cajero" class="form-select" required>
                    <option value="">-- Seleccione --</option>
                    <?php while ($row = $cajeros->fetch_assoc()): ?>
                        <option value="<?= $row['id_empleado'] ?>"><?= htmlspecialchars($row['nombre']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-50">
                <label for="monto_inicial" class="form-label">Monto Inicial:</label>
                <input type="number" step="any" name="monto_inicial" class="form-control" required>

            </div>
        </div>

        <div class="text-center" style="margin-top: 30px;">
            <button type="submit" class="btn-verde">💼 Abrir Caja</button>
        </div>
    </form>
</div>
