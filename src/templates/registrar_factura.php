<?php
// Configuración de la base de datos
$host = 'localhost';
$dbname = 'facturacion';
$username = 'root';
$password = '';

date_default_timezone_set('America/Bogota'); // O tu zona horaria real
$fecha_hoy = date('Y-m-d');
echo $fecha_hoy;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Variables para mensajes
$mensaje = '';
$error = '';
$factura_creada = false;
$id_factura_nueva = 0;

// Procesar formulario si se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Datos de la factura
        $id_cliente = $_POST['id_cliente'];
        $metodo_pago = $_POST['metodo_pago'];
        $id_empleado = $_POST['id_empleado'];
        $productos = json_decode($_POST['productos'], true);
        $total = $_POST['total'];
        
        // Crear factura
        $stmt = $pdo->prepare("INSERT INTO factura (monto, fecha_factura, num_pago, id_cliente, estado, id_empleado) VALUES (?, ?, ?, ?, 'valida', ?)");
        $stmt->execute([$total, date('Y-m-d'), $metodo_pago, $id_cliente, $id_empleado]);
        $id_factura_nueva = $pdo->lastInsertId();
        
        // Crear detalles de factura y actualizar stock
        foreach ($productos as $producto) {
            // Insertar detalle
            $stmt = $pdo->prepare("INSERT INTO detalle_factura (id_factura, id_producto, cantidad, subtotal) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_factura_nueva, $producto['id_producto'], $producto['cantidad'], $producto['subtotal']]);
            
            // Actualizar stock
            $stmt = $pdo->prepare("UPDATE producto SET stock = stock - ? WHERE id_producto = ?");
            $stmt->execute([$producto['cantidad'], $producto['id_producto']]);
        }
        
        $pdo->commit();
        $factura_creada = true;
        $mensaje = "Factura #$id_factura_nueva creada exitosamente!";
        
    } catch (Exception $e) {
        $pdo->rollback();
        $error = "Error al crear la factura: " . $e->getMessage();
    }
}

// Obtener datos para el formulario
$clientes = $pdo->query("SELECT * FROM cliente ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$productos = $pdo->query("SELECT p.*, c.nombre as categoria_nombre FROM producto p LEFT JOIN categoria c ON p.id_categoria = c.id_categoria WHERE p.stock > 0 ORDER BY p.nombre")->fetchAll(PDO::FETCH_ASSOC);
$modos_pago = $pdo->query("SELECT * FROM modo_pago ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

// Si se creó la factura, obtener los datos para mostrarla
$factura_detalle = null;
if ($factura_creada) {
    $stmt = $pdo->prepare("
        SELECT f.*, c.nombre as cliente_nombre, c.apellido as cliente_apellido, 
               c.cedula as cliente_cedula, mp.nombre as metodo_pago,
               e.nombre as empleado_nombre
        FROM factura f
        LEFT JOIN cliente c ON f.id_cliente = c.id_cliente
        LEFT JOIN modo_pago mp ON f.num_pago = mp.num_pago
        LEFT JOIN empleados e ON f.id_empleado = e.id_empleado
        WHERE f.id_factura = ?
    ");
    $stmt->execute([$id_factura_nueva]);
    $factura_detalle = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        SELECT df.*, p.nombre as producto_nombre, p.precio_venta
        FROM detalle_factura df
        LEFT JOIN producto p ON df.id_producto = p.id_producto
        WHERE df.id_factura = ?
    ");
    $stmt->execute([$id_factura_nueva]);
    $detalles_factura = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Factura - Sistema de Facturación</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            color: black;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .content {
            padding: 40px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.1em;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* Estilos para autocompletado */
        .autocomplete-container {
            position: relative;
        }

        .autocomplete-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 2px solid #e1e8ed;
            border-top: none;
            border-radius: 0 0 8px 8px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }

        .autocomplete-suggestion {
            padding: 12px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f1f1f1;
            transition: background-color 0.2s ease;
        }

        .autocomplete-suggestion:hover,
        .autocomplete-suggestion.selected {
            background-color: #667eea;
            color: white;
        }

        .autocomplete-suggestion:last-child {
            border-bottom: none;
        }

        .autocomplete-no-results {
            padding: 12px 15px;
            color: #666;
            font-style: italic;
        }

        .productos-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 12px;
            margin: 30px 0;
        }

        .productos-section h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.5em;
        }

        .producto-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 100px;
            gap: 15px;
            align-items: center;
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #56ab2f, #a8e6cf);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff416c, #ff4b2b);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .total-display {
            background: linear-gradient(135deg, #56ab2f, #a8e6cf);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin: 20px 0;
        }

        .total-display h3 {
            font-size: 2em;
            margin-bottom: 10px;
        }

        .actions {
            text-align: center;
            margin-top: 30px;
        }

        .factura-resultado {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 12px;
            margin-top: 30px;
        }

        .factura-header {
            text-align: center;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .factura-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .info-box h4 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.2em;
        }

        .detalle-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .detalle-table th,
        .detalle-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e1e8ed;
        }

        .detalle-table th {
            background: #2c3e50;
            color: white;
            font-weight: 600;
        }

        .detalle-table tr:hover {
            background: #f8f9fa;
        }

        @media (max-width: 768px) {
            .producto-item {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .factura-info {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            body {
                background: white;
            }
            .container {
                box-shadow: none;
            }
            .btn, .productos-section {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🧾 Sistema de Facturación</h1>
            <p>Crear Nueva Factura</p>
        </div>

        <div class="content">
            <?php if ($mensaje): ?>
                <div class="alert alert-success">
                    ✅ <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    ❌ <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!$factura_creada): ?>
            <!-- FORMULARIO DE CREACIÓN -->
            <form method="POST" id="facturaForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="cliente_search">👤 Cliente</label>
                        <div class="autocomplete-container">
                            <input type="text" id="cliente_search" class="form-control" placeholder="Buscar cliente por nombre, apellido o cédula..." required>
                            <div class="autocomplete-suggestions" id="cliente_suggestions"></div>
                            <input type="hidden" name="id_cliente" id="id_cliente" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="metodo_pago">💳 Método de Pago</label>
                        <select name="metodo_pago" id="metodo_pago" class="form-control" required>
                            <option value="">Seleccionar método</option>
                            <?php foreach ($modos_pago as $modo): ?>
                                <option value="<?= $modo['num_pago'] ?>">
                                    <?= htmlspecialchars($modo['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="id_empleado">👨‍💼 ID Empleado</label>
                        <input type="number" name="id_empleado" id="id_empleado" class="form-control" required min="1">
                    </div>
                </div>

                <div class="productos-section">
                    <h3>🛍️ Productos</h3>
                    <div id="productos-container">
                        <div class="producto-item">
                            <div class="autocomplete-container">
                                <input type="text" class="producto-search form-control" placeholder="Buscar producto por nombre..." required>
                                <div class="autocomplete-suggestions producto-suggestions"></div>
                                <input type="hidden" class="producto-id" name="producto[]" required>
                            </div>
                            <input type="number" name="cantidad[]" class="cantidad-input form-control" placeholder="Cantidad" min="1" required>
                            <input type="text" class="subtotal-display form-control" readonly placeholder="Subtotal">
                            <button type="button" class="btn btn-danger" onclick="eliminarProducto(this)">🗑️</button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-primary" onclick="agregarProducto()">➕ Agregar Producto</button>
                </div>

                <div class="total-display">
                    <h3>💰 Total: $<span id="total-display">0</span></h3>
                </div>

                <input type="hidden" name="total" id="total-input">
                <input type="hidden" name="productos" id="productos-input">

                <div class="actions">
                    <button type="submit" class="btn btn-success">✅ Crear Factura</button>
                </div>
            </form>

            <?php else: ?>
            <!-- MOSTRAR FACTURA CREADA -->
            <div class="factura-resultado">
                <div class="factura-header">
                    <h2>🧾 FACTURA DE VENTA</h2>
                    <h3>Factura #<?= $id_factura_nueva ?></h3>
                </div>

                <div class="factura-info">
                    <div class="info-box">
                        <h4>👤 Información del Cliente</h4>
                        <p><strong>Nombre:</strong> <?= htmlspecialchars($factura_detalle['cliente_nombre'] . ' ' . $factura_detalle['cliente_apellido']) ?></p>
                        <p><strong>Cédula:</strong> <?= htmlspecialchars($factura_detalle['cliente_cedula']) ?></p>
                    </div>

                    <div class="info-box">
                        <h4>📋 Información de la Factura</h4>
                        <p><strong>Fecha:</strong> <?= date('d/m/Y', strtotime($factura_detalle['fecha_factura'])) ?></p>
                        <p><strong>Método de Pago:</strong> <?= htmlspecialchars($factura_detalle['metodo_pago']) ?></p>
                        <p><strong>Empleado:</strong> <?= htmlspecialchars($factura_detalle['empleado_nombre']) ?></p>
                        <p><strong>Estado:</strong> ✅ <?= ucfirst($factura_detalle['estado']) ?></p>
                    </div>
                </div>

                <h4>🛍️ Detalle de Productos</h4>
                <table class="detalle-table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio Unitario</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detalles_factura as $detalle): ?>
                            <tr>
                                <td><?= htmlspecialchars($detalle['producto_nombre']) ?></td>
                                <td><?= $detalle['cantidad'] ?></td>
                                <td>$<?= number_format($detalle['precio_venta'], 0, ',', '.') ?></td>
                                <td>$<?= number_format($detalle['subtotal'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="total-display">
                    <h3>💰 TOTAL: $<?= number_format($factura_detalle['monto'], 0, ',', '.') ?></h3>
                </div>

                <div class="actions">
                    <button onclick="window.print()" class="btn btn-primary">🖨️ Imprimir</button>
                    <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-success">➕ Nueva Factura</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Datos de clientes y productos
        let clientesData = <?= json_encode($clientes) ?>;
        let productosData = <?= json_encode($productos) ?>;
        
        // Clase para manejar autocompletado
        class Autocomplete {
            constructor(inputElement, suggestionsElement, data, displayCallback, selectTextCallback, selectCallback) {
                this.input = inputElement;
                this.suggestions = suggestionsElement;
                this.data = data;
                this.displayCallback = displayCallback;
                this.selectTextCallback = selectTextCallback;
                this.selectCallback = selectCallback;
                this.selectedIndex = -1;
                this.filteredData = [];
                
                this.init();
            }
            
            init() {
                this.input.addEventListener('input', (e) => this.handleInput(e));
                this.input.addEventListener('keydown', (e) => this.handleKeydown(e));
                this.input.addEventListener('blur', (e) => this.handleBlur(e));
                this.input.addEventListener('focus', (e) => this.handleFocus(e));
            }
            
            handleInput(e) {
                const query = e.target.value.toLowerCase().trim();
                
                if (query.length === 0) {
                    this.hideSuggestions();
                    return;
                }
                
                this.filteredData = this.data.filter(item => 
                    this.selectTextCallback(item).toLowerCase().includes(query)
                );
                
                this.showSuggestions();
            }
            
            handleKeydown(e) {
                if (!this.suggestions.style.display || this.suggestions.style.display === 'none') {
                    return;
                }
                
                switch(e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        this.selectedIndex = Math.min(this.selectedIndex + 1, this.filteredData.length - 1);
                        this.updateSelection();
                        break;
                    case 'ArrowUp':
                        e.preventDefault();
                        this.selectedIndex = Math.max(this.selectedIndex - 1, -1);
                        this.updateSelection();
                        break;
                    case 'Enter':
                        e.preventDefault();
                        if (this.selectedIndex >= 0) {
                            this.selectItem(this.filteredData[this.selectedIndex]);
                        }
                        break;
                    case 'Escape':
                        this.hideSuggestions();
                        break;
                }
            }
            
            handleBlur(e) {
                // Delay para permitir clicks en sugerencias
                setTimeout(() => {
                    this.hideSuggestions();
                }, 200);
            }
            
            handleFocus(e) {
                if (e.target.value.trim().length > 0) {
                    this.handleInput(e);
                }
            }
            
            showSuggestions() {
                this.suggestions.innerHTML = '';
                this.selectedIndex = -1;
                
                if (this.filteredData.length === 0) {
                    const noResults = document.createElement('div');
                    noResults.className = 'autocomplete-no-results';
                    noResults.textContent = 'No se encontraron resultados';
                    this.suggestions.appendChild(noResults);
                } else {
                    this.filteredData.forEach((item, index) => {
                        const suggestion = document.createElement('div');
                        suggestion.className = 'autocomplete-suggestion';
                        suggestion.innerHTML = this.displayCallback(item);
                        suggestion.addEventListener('click', () => this.selectItem(item));
                        this.suggestions.appendChild(suggestion);
                    });
                }
                
                this.suggestions.style.display = 'block';
            }
            
            hideSuggestions() {
                this.suggestions.style.display = 'none';
                this.selectedIndex = -1;
            }
            
            updateSelection() {
                const suggestions = this.suggestions.querySelectorAll('.autocomplete-suggestion');
                suggestions.forEach((suggestion, index) => {
                    suggestion.classList.toggle('selected', index === this.selectedIndex);
                });
            }
            
            selectItem(item) {
                // Usar el texto limpio para el input
                this.input.value = this.selectTextCallback(item);
                this.hideSuggestions();
                this.selectCallback(item);
            }
        }
        
        // Inicializar autocompletado de clientes
        function initClienteAutocomplete() {
            const clienteInput = document.getElementById('cliente_search');
            const clienteSuggestions = document.getElementById('cliente_suggestions');
            const clienteIdInput = document.getElementById('id_cliente');
            
            new Autocomplete(
                clienteInput,
                clienteSuggestions,
                clientesData,
                // HTML para mostrar en sugerencias
                (cliente) => `<strong>${cliente.nombre} ${cliente.apellido}</strong><br><small>Cédula: ${cliente.cedula}</small>`,
                // Texto limpio para el input
                (cliente) => `${cliente.nombre} ${cliente.apellido} - ${cliente.cedula}`,
                // Callback de selección
                (cliente) => {
                    clienteIdInput.value = cliente.id_cliente;
                }
            );
        }
        
        // Inicializar autocompletado de productos
        function initProductoAutocomplete(container) {
            const productoInput = container.querySelector('.producto-search');
            const productoSuggestions = container.querySelector('.producto-suggestions');
            const productoIdInput = container.querySelector('.producto-id');
            
            new Autocomplete(
                productoInput,
                productoSuggestions,
                productosData,
                // HTML para mostrar en sugerencias
                (producto) => `<strong>${producto.nombre}</strong><br><small>$${parseInt(producto.precio_venta).toLocaleString('es-CO')} - Stock: ${producto.stock}</small>`,
                // Texto limpio para el input
                (producto) => `${producto.nombre}`,
                // Callback de selección
                (producto) => {
                    productoIdInput.value = producto.id_producto;
                    productoIdInput.dataset.precio = producto.precio_venta;
                    productoIdInput.dataset.stock = producto.stock;
                    calcularTotal();
                }
            );
        }
        
        function agregarProducto() {
            const container = document.getElementById('productos-container');
            const nuevoProducto = document.createElement('div');
            nuevoProducto.className = 'producto-item';
            nuevoProducto.innerHTML = `
                <div class="autocomplete-container">
                    <input type="text" class="producto-search form-control" placeholder="Buscar producto por nombre..." required>
                    <div class="autocomplete-suggestions producto-suggestions"></div>
                    <input type="hidden" class="producto-id" name="producto[]" required>
                </div>
                <input type="number" name="cantidad[]" class="cantidad-input form-control" placeholder="Cantidad" min="1" required>
                <input type="text" class="subtotal-display form-control" readonly placeholder="Subtotal">
                <button type="button" class="btn btn-danger" onclick="eliminarProducto(this)">🗑️</button>
            `;
            container.appendChild(nuevoProducto);
            
            // Inicializar autocompletado para el nuevo producto
            initProductoAutocomplete(nuevoProducto);
            
            // Agregar event listener para cantidad
            const cantidadInput = nuevoProducto.querySelector('.cantidad-input');
            cantidadInput.addEventListener('input', calcularTotal);
        }

        function eliminarProducto(button) {
            if (document.querySelectorAll('.producto-item').length > 1) {
                button.parentElement.remove();
                calcularTotal();
            } else {
                alert('Debe mantener al menos un producto');
            }
        }

        function calcularTotal() {
            let total = 0;
            const productos = [];
            
            document.querySelectorAll('.producto-item').forEach(item => {
                const productoIdInput = item.querySelector('.producto-id');
                const cantidadInput = item.querySelector('.cantidad-input');
                const subtotalDisplay = item.querySelector('.subtotal-display');
                
                if (productoIdInput.value && cantidadInput.value) {
                    const precio = parseFloat(productoIdInput.dataset.precio);
                    const cantidad = parseInt(cantidadInput.value);
                    const stock = parseInt(productoIdInput.dataset.stock);
                    
                    // Validar stock
                    if (cantidad > stock) {
                        alert(`Stock insuficiente. Disponible: ${stock}`);
                        cantidadInput.value = stock;
                        return;
                    }
                    
                    const subtotal = precio * cantidad;
                    
                    subtotalDisplay.value = '$' + subtotal.toLocaleString('es-CO');
                    total += subtotal;
                    
                    productos.push({
                        id_producto: productoIdInput.value,
                        cantidad: cantidad,
                        subtotal: subtotal
                    });
                } else {
                    subtotalDisplay.value = '';
                }
            });
            
            document.getElementById('total-display').textContent = total.toLocaleString('es-CO');
            document.getElementById('total-input').value = total;
            document.getElementById('productos-input').value = JSON.stringify(productos);
        }

        // Inicialización cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar autocompletado de cliente
            initClienteAutocomplete();
            
            // Inicializar autocompletado del primer producto
            const primerProducto = document.querySelector('.producto-item');
            initProductoAutocomplete(primerProducto);
            
            // Event listener para cantidad del primer producto
            document.querySelector('.cantidad-input').addEventListener('input', calcularTotal);

            // Validación del formulario
            document.getElementById('facturaForm').addEventListener('submit', function(e) {
                const productos = JSON.parse(document.getElementById('productos-input').value || '[]');
                if (productos.length === 0) {
                    e.preventDefault();
                    alert('Debe agregar al menos un producto');
                    return false;
                }
                
                const total = parseFloat(document.getElementById('total-input').value);
                if (total <= 0) {
                    e.preventDefault();
                    alert('El total debe ser mayor a 0');
                    return false;
                }
                
                const clienteId = document.getElementById('id_cliente').value;
                if (!clienteId) {
                    e.preventDefault();
                    alert('Debe seleccionar un cliente');
                    return false;
                }
            });
        });

        // Cerrar sugerencias al hacer click fuera
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.autocomplete-container')) {
                document.querySelectorAll('.autocomplete-suggestions').forEach(suggestions => {
                    suggestions.style.display = 'none';
                });
            }
        });

        // Animaciones para botones
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });
            
            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
</script>
</body>
</html>
