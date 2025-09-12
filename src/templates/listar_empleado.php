<?php
require 'conexion.php';

$busqueda = isset($_GET['busqueda']) ? $mysqli->real_escape_string($_GET['busqueda']) : "";
$registros_por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_actual < 1) $pagina_actual = 1;

$inicio = ($pagina_actual - 1) * $registros_por_pagina;

$sql_total = ($busqueda != "")
    ? "SELECT COUNT(*) AS total FROM empleados WHERE nombre LIKE '%$busqueda%' OR correo LIKE '%$busqueda%' OR cedula LIKE '%$busqueda%' OR rol LIKE '%$busqueda%'"
    : "SELECT COUNT(*) AS total FROM empleados";
$result_total = $mysqli->query($sql_total);
$total_registros = $result_total->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

$sql = ($busqueda != "")
    ? "SELECT * FROM empleados WHERE nombre LIKE '%$busqueda%' OR correo LIKE '%$busqueda%' OR cedula LIKE '%$busqueda%' OR rol LIKE '%$busqueda%' ORDER BY id_empleado ASC LIMIT $inicio, $registros_por_pagina"
    : "SELECT * FROM empleados ORDER BY id_empleado ASC LIMIT $inicio, $registros_por_pagina";
$resultado = $mysqli->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Empleados</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f9fafb;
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
            margin-bottom: 20px;
            font-weight: bold;
        }
        .boton-registro {
            background-color: #000;
            color: white;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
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
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .table thead {
            background-color: #000;
            color: white;
        }
        .table th, .table td {
            padding: 10px;
            text-align: center;
            font-size: 14px;
        }
        .table tbody tr:nth-child(even) {
            background: #f2f2f2;
        }
        .paginacion {
            text-align: center;
            margin-top: 20px;
        }
        .paginacion a {
            display: inline-block;
            padding: 6px 12px;
            margin: 0 3px;
            background: #e4e4e4;
            border-radius: 5px;
            text-decoration: none;
            color: #000;
        }
        .paginacion a.activa {
            background: #000;
            color: white;
        }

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
                top: 0;
                left: 0;
                width: 100%;
                font-family: 'Segoe UI', sans-serif;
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
            .busqueda-form, .paginacion, .boton-registro, .btn {
                display: none !important;
            }
        }
    </style>
</head>
<body>
<div class="container no-print">
    <h2>Lista de Empleados</h2>

    <div style="text-align: right; margin-bottom: 10px;">
        <a href="template.php?page=reg_empleado" class="boton-registro">+ Nuevo Empleado</a>
    </div>

    <div class="busqueda-form">
        <form method="GET" action="template.php">
            <input type="hidden" name="page" value="listar_empleado">
            <input type="text" name="busqueda" placeholder="🔍 Buscar por nombre, correo, cedula o rol..." value="<?= htmlspecialchars($busqueda) ?>">
            <button type="submit">Buscar</button>
        </form>
    </div>

    <div style="margin: 15px 0; text-align: center;">
        <a href="src/templates/exportar_emp_excel.php?busqueda=<?= urlencode($busqueda) ?>"
           style="background-color: #007bff; color: white; padding: 8px 12px; border-radius: 6px; text-decoration: none; margin-right: 10px;">
           📥 Exportar a Excel
        </a>
        <button onclick="imprimirTabla()"
           style="background-color: #28a745; color: white; padding: 8px 12px; border-radius: 6px; border: none; cursor: pointer;">
           🖨 Imprimir
        </button>
    </div>

    <!-- Tabla en pantalla normal -->
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Cédula</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($resultado->num_rows > 0): ?>
            <?php while ($row = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['cedula']) ?></td>
                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                    <td><?= htmlspecialchars($row['correo']) ?></td>
                    <td><?= htmlspecialchars($row['rol']) ?></td>
                    <td>
                        <a href="template.php?page=editar_empleado&cedula=<?= urlencode($row['cedula']) ?>" 
                           title="Editar" style="color: #007bff; font-size: 18px; margin-right: 10px;">
                            <i class="fas fa-pen-to-square"></i>
                        </a>
                        <a href="template.php?page=eliminar_empleado&cedula=<?= urlencode($row['cedula']) ?>" 
                           title="Eliminar" onclick="return confirm('¿Estás seguro de eliminar este empleado?');"
                           style="color: #dc3545; font-size: 18px;">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    </td>


                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="5">No hay empleados registrados.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="paginacion">
        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
            <a class="<?= ($i == $pagina_actual) ? 'activa' : '' ?>" href="template.php?page=listar_empleado&pagina=<?= $i ?>&busqueda=<?= urlencode($busqueda) ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
</div>

<!-- Vista para impresión -->
<div id="printable" class="solo-impresion">
    <div style="display: flex; align-items: center; justify-content: center; gap: 20px; margin-bottom: 20px;">
        <img src="src/static/img/logo_factora_nova.jpg" alt="Logo Factoranova" style="height: 80px;">
        <div style="text-align: left;">
            <h1>FACTORANOVA</h1>
            <p>Sistema de Facturación</p>
            <p>Fecha de impresión: <?= date('d/m/Y') ?> | Hora: <?= date('H:i') ?></p>
            <p>Reporte de Empleados</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Cédula</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $resultado->data_seek(0); // Reiniciar para imprimir de nuevo
        while ($row = $resultado->fetch_assoc()):
        ?>
            <tr>
                <td><?= htmlspecialchars($row['cedula']) ?></td>
                <td><?= htmlspecialchars($row['nombre']) ?></td>
                <td><?= htmlspecialchars($row['correo']) ?></td>
                <td><?= htmlspecialchars($row['rol']) ?></td>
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
<?php $mysqli->close(); ?>