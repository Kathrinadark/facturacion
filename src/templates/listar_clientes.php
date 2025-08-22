<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Conexión
date_default_timezone_set('America/Bogota');
$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Búsqueda
$busqueda = isset($_GET['busqueda']) ? $conn->real_escape_string($_GET['busqueda']) : "";
$limite = 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$inicio = ($pagina > 1) ? ($pagina * $limite) - $limite : 0;

$sql_total = $busqueda !== ""
    ? "SELECT COUNT(*) AS total FROM cliente WHERE 
        nombre LIKE '%$busqueda%' OR
        apellido LIKE '%$busqueda%' OR
        cedula LIKE '%$busqueda%' OR
        email LIKE '%$busqueda%'"
    : "SELECT COUNT(*) AS total FROM cliente";
$total_clientes = $conn->query($sql_total)->fetch_assoc()['total'];
$paginas = ceil($total_clientes / $limite);

$sql = $busqueda !== ""
    ? "SELECT * FROM cliente WHERE 
        nombre LIKE '%$busqueda%' OR
        apellido LIKE '%$busqueda%' OR
        cedula LIKE '%$busqueda%' OR
        email LIKE '%$busqueda%'
        ORDER BY id_cliente ASC LIMIT $inicio, $limite"
    : "SELECT * FROM cliente ORDER BY id_cliente ASC LIMIT $inicio, $limite";
$resultado = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Clientes</title>
    <link rel="stylesheet" href="src/static/css/bootstrap.min.css">
    <style>
        body {
            background: #e9f2f9;
            font-family: 'Segoe UI', sans-serif;
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            color: #0a0a0a;
            margin-bottom: 20px;
        }
        .busqueda-form {
            text-align: center;
            margin-bottom: 15px;
        }
        .busqueda-form input[type="text"] {
            padding: 8px;
            width: 250px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 14px;
        }
        .busqueda-form button {
            padding: 8px 12px;
            background-color: #000;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
        }
        .nuevo-cliente {
            float: right;
            margin-bottom: 10px;
        }
        .nuevo-cliente a {
            background-color: #000;
            color: white;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table thead {
            background-color: #000;
            color: white;
        }
        table th, table td {
            padding: 10px;
            text-align: center;
            font-size: 14px;
        }
        table tbody tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .paginacion {
            margin-top: 20px;
            text-align: center;
        }
        .paginacion a {
            display: inline-block;
            margin: 0 4px;
            text-decoration: none;
            color: #007acc;
            padding: 6px 12px;
            border: 1px solid #007acc;
            border-radius: 5px;
            font-size: 14px;
        }
        .paginacion a.activa {
            background-color: #007acc;
            color: white;
        }

        /* IMPRESIÓN */
        .solo-impresion {
    display: none;
}

        @media print {
    body * {
        visibility: hidden !important;
    }

    #printable, #printable * {
        visibility: visible !important;
    }

    .solo-impresion {
        display: block;
    }

    #printable {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    padding: 0;
    margin: 0;
    border: none;
    border-radius: 0;
    box-shadow: none;
}

    #printable table {
        border-collapse: collapse;
        width: 100%;
        margin-top: 25px;
        font-size: 12px;
    }

    #printable thead {
        background-color: #007bff;
        color: white;
    }

    #printable th, #printable td {
        border: 1px solid #ccc;
        padding: 6px;
        text-align: center;
    }

    #printable h1 {
        font-size: 24px;
        margin: 10px 0 5px;
        color: #003366;
        text-align: center;
    }

    #printable p {
        font-size: 13px;
        text-align: center;
        margin: 0;
        color: #333;
    }

    .busqueda-form, .paginacion, .nuevo-cliente, .no-print {
        display: none !important;
    }

    @page {
        margin: 20mm;
    }
}


    </style>
</head>
<body>

<!-- VISTA NORMAL EN PANTALLA -->
<div class="container no-print">
    <h2>Lista de Clientes</h2>

    <div class="nuevo-cliente">
        <a href="template.php?page=registrar">+ Nuevo Cliente</a>
    </div>

    <div class="busqueda-form">
        <form method="GET" action="template.php">
            <input type="hidden" name="page" value="listar_clientes">
            <input type="text" name="busqueda" placeholder="🔍 Buscar por nombre, apellido, cédula o email..." value="<?= htmlspecialchars($busqueda) ?>">
            <button type="submit">Buscar</button>
        </form>
    </div>

    <div style="margin: 15px 0; text-align: center;">
        <a href="src/templates/exportarcli_excel.php?busqueda=<?= urlencode($busqueda) ?>" style="background-color: #007bff; color: white; padding: 8px 12px; border-radius: 6px; text-decoration: none; margin-right: 10px;">
            📥 Exportar a Excel
        </a>
        <button onclick="imprimirTabla()" style="background-color: #28a745; color: white; padding: 8px 12px; border-radius: 6px; border: none; cursor: pointer;">
            🖨 Imprimir
        </button>
    </div>

    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Cédula</th>
            <th>Nombre</th>
            <th>Apellido</th>
            <th>Dirección</th>
            <th>Fecha de Nacimiento</th>
            <th>Teléfono</th>
            <th>Email</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($resultado && $resultado->num_rows > 0): ?>
            <?php while ($c = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?= $c['id_cliente'] ?></td>
                    <td><?= $c['cedula'] ?></td>
                    <td><?= htmlspecialchars($c['nombre']) ?></td>
                    <td><?= htmlspecialchars($c['apellido']) ?></td>
                    <td><?= htmlspecialchars($c['direccion']) ?></td>
                    <td><?= $c['fecha_nacimiento'] ?></td>
                    <td><?= $c['telefono'] ?></td>
                    <td><?= htmlspecialchars($c['email']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="8">No se encontraron clientes.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="paginacion">
        <?php for ($i = 1; $i <= $paginas; $i++): ?>
            <a class="<?= ($i == $pagina) ? 'activa' : '' ?>" href="template.php?page=listar_clientes&pagina=<?= $i ?>&busqueda=<?= urlencode($busqueda) ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
</div>

<!-- CONTENIDO PARA IMPRESIÓN -->
<div id="printable" class="solo-impresion">
    <div class="solo-impresion" id="reporte-header" style="display: flex; align-items: center; justify-content: center; gap: 20px; margin-bottom: 20px;">
        <img src="src/static/img/logo_factora_nova.jpg" alt="Logo Factoranova" style="height: 80px;">
        <div class="info-empresa" style="text-align: left;">
            <h1>FACTORANOVA</h1>
            <p>Sistema de Facturación</p>
            <p>Fecha de impresión: <?= date('d/m/Y') ?> | Hora: <?= date('H:i') ?></p>
            <p>Reporte de Clientes</p>
        </div>
    </div>

    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Cédula</th>
            <th>Nombre</th>
            <th>Apellido</th>
            <th>Dirección</th>
            <th>Fecha de Nacimiento</th>
            <th>Teléfono</th>
            <th>Email</th>
        </tr>
        </thead>
        <tbody>
        <?php
        $sql_print = "SELECT * FROM cliente ORDER BY id_cliente ASC";
        $res_print = $conn->query($sql_print);
        while ($c = $res_print->fetch_assoc()):
        ?>
            <tr>
                <td><?= $c['id_cliente'] ?></td>
                <td><?= $c['cedula'] ?></td>
                <td><?= htmlspecialchars($c['nombre']) ?></td>
                <td><?= htmlspecialchars($c['apellido']) ?></td>
                <td><?= htmlspecialchars($c['direccion']) ?></td>
                <td><?= $c['fecha_nacimiento'] ?></td>
                <td><?= $c['telefono'] ?></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
function imprimirTabla() {
    window.print();
}
</script>

</body>
</html>