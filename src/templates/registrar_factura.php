<?php  
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_empleado'])) {
    echo "<script>alert('Debes iniciar sesión para registrar facturas.'); window.location='login.php';</script>";
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$cliente = null;
$clientes = [];
$busqueda_realizada = false;

// Buscar cliente
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['busqueda_cliente']) && isset($_POST['busqueda'])) {
    $busqueda = $conn->real_escape_string($_POST['busqueda']);
    $sql = "SELECT * FROM cliente 
            WHERE nombre LIKE '%$busqueda%' 
               OR apellido LIKE '%$busqueda%' 
               OR email LIKE '%$busqueda%'";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $clientes[] = $row;
        }
    }
    $busqueda_realizada = true;
}

// Cliente seleccionado
if (isset($_GET['id_cliente'])) {
    $id_cliente = (int)$_GET['id_cliente'];
    $res = $conn->query("SELECT * FROM cliente WHERE id_cliente = $id_cliente");
    if ($res && $res->num_rows > 0) {
        $cliente = $res->fetch_assoc();
    }
}

// Guardar factura
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['crear_factura'])) {
    $id_cliente = $_POST['id_cliente'];
    $productos = $_POST['producto_id'];
    $cantidades = $_POST['cantidad'];
    $precios = $_POST['precio_unitario'];
    $monto_total = $_POST['monto_total'];
    $modo_pago_nombre = $_POST['modo_pago'];
    $fecha = date('Y-m-d');
    $id_empleado = $_SESSION['id_empleado']; // ✅ Cajero que hace la factura

    // Obtener num_pago
    $stmt_pago = $conn->prepare("SELECT num_pago FROM modo_pago WHERE nombre = ?");
    $stmt_pago->bind_param("s", $modo_pago_nombre);
    $stmt_pago->execute();
    $stmt_pago->bind_result($num_pago);
    $stmt_pago->fetch();
    $stmt_pago->close();

    // Guardar factura
    $stmt_factura = $conn->prepare("INSERT INTO factura (monto, fecha_factura, num_pago, id_cliente, id_empleado) VALUES (?, ?, ?, ?, ?)");
    $stmt_factura->bind_param("dsiii", $monto_total, $fecha, $num_pago, $id_cliente, $id_empleado);
    $stmt_factura->execute();
    $id_factura = $stmt_factura->insert_id;
    $stmt_factura->close();

    // Guardar detalle de productos
    for ($i = 0; $i < count($productos); $i++) {
        $producto_id = $productos[$i];
        $cantidad = $cantidades[$i];
        $precio_unitario = $precios[$i];
        $subtotal = $precio_unitario * $cantidad;

        $stmt_detalle = $conn->prepare("INSERT INTO detalle_factura (id_factura, id_producto, cantidad, subtotal) VALUES (?, ?, ?, ?)");
        $stmt_detalle->bind_param("iiid", $id_factura, $producto_id, $cantidad, $subtotal);
        $stmt_detalle->execute();
        $stmt_detalle->close();

        $conn->query("UPDATE producto SET stock = stock - $cantidad WHERE id_producto = $producto_id");
    }

    echo "<script>alert('Factura guardada con éxito'); window.location.href='template.php?page=listar_factura';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema de Facturación</title>
    <link rel="stylesheet" href="src/static/css/factura.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body> <br>

<h1>Sistema de Facturación</h1>

<!-- Buscador de Cliente -->
<?php if (!$cliente): ?> <br>
    <h3>Buscar Cliente</h3> <br>
    <form method="POST" action="template.php?page=registrar_factura" class="barra-busqueda">
         <input type="text" name="busqueda" placeholder="Nombre, apellido o email" required>
         <button type="submit" name="busqueda_cliente">Buscar</button>
    </form>

<?php endif; ?>

<?php if ($busqueda_realizada): ?>
    <h3>Resultados de la Búsqueda</h3>
    <?php if (count($clientes) > 0): ?>
        <table>
            <tr>
                <th>ID</th><th>Nombre</th><th>Apellido</th><th>Email</th><th>Teléfono</th><th>Acción</th>
            </tr>
            <?php foreach ($clientes as $c): ?>
                <tr>
                    <td><?= $c['id_cliente'] ?></td>
                    <td><?= $c['nombre'] ?></td>
                    <td><?= $c['apellido'] ?></td>
                    <td><?= $c['email'] ?></td>
                    <td><?= $c['telefono'] ?></td>
                    <td>
                        <form method="GET" action="template.php">
                            <input type="hidden" name="page" value="registrar_factura">
                            <input type="hidden" name="id_cliente" value="<?= $c['id_cliente'] ?>">
                            <button type="submit">Seleccionar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No se encontraron clientes.</p>
    <?php endif; ?>
<?php endif; ?>

<?php if ($cliente): ?>
    <div class="container-factura">
        

        <div class="cliente-info-horizontal">
            <div><strong>Nombre:</strong> <?= $cliente['nombre'] . ' ' . $cliente['apellido'] ?></div>
            <div><strong>Email:</strong> <?= $cliente['email'] ?></div>
            <div><strong>Teléfono:</strong> <?= $cliente['telefono'] ?></div>
            <form method="GET" action="template.php">
                <input type="hidden" name="page" value="registrar_factura">
                <button type="submit">Cambiar Cliente</button>
            </form>
        </div>

        <div class="factura-box">
            <h2>Crear Factura</h2> <br>
            <form method="POST" id="invoice-form">
                <input type="hidden" name="id_cliente" value="<?= $cliente['id_cliente'] ?>">
                <input type="hidden" name="crear_factura" value="1">

                <div id="productos-container">
                    <div class="producto-row">
                        <select class="producto-select" name="producto_id[]" required>
                            <option value="">Seleccione un producto</option>
                            <?php
                            $res = $conn->query("SELECT id_producto, nombre, precio, stock FROM producto");
                            while ($row = $res->fetch_assoc()) {
                                echo "<option value='{$row['id_producto']}' data-precio='{$row['precio']}' data-stock='{$row['stock']}'>
                                        {$row['nombre']} - Precio: {$row['precio']} - Stock: {$row['stock']}
                                      </option>";
                            }
                            ?>
                        </select>
                        <input type="number" class="cantidad-input" name="cantidad[]" value="1" min="1" required>
                        <span class="precio-unitario">$0.00</span>
                        <input type="hidden" class="precio-unitario-input" name="precio_unitario[]" value="0">
                        <span class="subtotal">$0.00</span>
                        <button type="button" class="eliminar-producto">X</button>
                    </div>
                </div>

                <button type="button" id="agregar-producto">Agregar Producto</button><br><br>

                <label for="modo_pago">Método de Pago:</label>
                <select id="modo_pago" name="modo_pago" required>
                    <option value="">Seleccione</option>
                    <?php
                    $res = $conn->query("SELECT nombre FROM modo_pago");
                    while ($row = $res->fetch_assoc()) {
                        echo "<option value='{$row['nombre']}'>{$row['nombre']}</option>";
                    }
                    ?>
                </select><br><br>

                <strong>Total:</strong> <span id="total-factura">$0.00</span>
                <input type="hidden" name="monto_total" id="monto-total-input" value="0"><br><br>

                <button type="submit">Guardar Factura</button>
            </form>
        </div>
    </div>
<?php endif; ?>


<script>
$(document).ready(function() {
    $(document).on('change', '.producto-select', function() {
        const row = $(this).closest('.producto-row');
        const option = $(this).find('option:selected');
        const precio = parseFloat(option.data('precio')) || 0;
        row.find('.precio-unitario').text('$' + precio.toFixed(2));
        row.find('.precio-unitario-input').val(precio);
        calcularSubtotal(row);
        calcularTotal();
    });

    $(document).on('change', '.cantidad-input', function() {
        const row = $(this).closest('.producto-row');
        calcularSubtotal(row);
        calcularTotal();
    });

    function calcularSubtotal(row) {
        const precio = parseFloat(row.find('.producto-select option:selected').data('precio')) || 0;
        const cantidad = parseInt(row.find('.cantidad-input').val()) || 0;
        const subtotal = precio * cantidad;
        row.find('.subtotal').text('$' + subtotal.toFixed(2));
    }

    function calcularTotal() {
        let total = 0;
        $('.subtotal').each(function() {
            const subtotal = parseFloat($(this).text().replace('$', '')) || 0;
            total += subtotal;
        });
        $('#total-factura').text('$' + total.toFixed(2));
        $('#monto-total-input').val(total);
    }

    $('#agregar-producto').click(function() {
        const newRow = $('.producto-row').first().clone();
        newRow.find('select').val('');
        newRow.find('input').val(1);
        newRow.find('.precio-unitario').text('$0.00');
        newRow.find('.precio-unitario-input').val(0);
        newRow.find('.subtotal').text('$0.00');
        $('#productos-container').append(newRow);
        calcularTotal();
    });

    $(document).on('click', '.eliminar-producto', function() {
        if ($('.producto-row').length > 1) {
            $(this).closest('.producto-row').remove();
            calcularTotal();
        } else {
            alert('Debe haber al menos un producto');
        }
    });

    $('#invoice-form').submit(function(e) {
        let stockExcedido = false;
        let mensajeError = '';

        $('.producto-row').each(function() {
            const select = $(this).find('.producto-select');
            if (select.val()) {
                const cantidad = parseInt($(this).find('.cantidad-input').val()) || 0;
                const stock = parseInt(select.find('option:selected').data('stock')) || 0;
                const nombre = select.find('option:selected').text();
                if (cantidad > stock) {
                    stockExcedido = true;
                    mensajeError += `La cantidad de "${nombre}" excede el stock disponible.\n`;
                }
            }
        });

        if (stockExcedido) {
            e.preventDefault();
            alert(mensajeError);
        }
    });
});
</script>

</body>
</html>
