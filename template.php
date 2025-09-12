<?php
session_start();

// Redirección si no hay sesión activa
if (!isset($_SESSION['rol'])) {
    header("Location: index.php");
    exit();
}

// Capturar el valor de 'page' desde GET o POST
$page = $_GET['page'] ?? ($_POST['page'] ?? 'dashboard');
$title = ucfirst($page) . " | Mi Facturación";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>

    <!-- Estilos principales -->
    <link rel="stylesheet" href="src/static/css/style.css">

    <!-- Font Awesome para íconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

      <style>
        nav ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            gap: 10px;
        }

        nav ul li {
            position: relative;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            display: block;
        }

        nav ul li a.active {
            background-color: rgb(3, 3, 3);
            border-radius: 5px;
        }

        nav ul li.dropdown:hover .submenu {
            display: block;
        }

        nav ul .submenu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            background: rgb(10, 10, 10);
            border-radius: 5px;
            min-width: 180px;
            z-index: 1000;
        }

        nav ul .submenu li a {
            padding: 10px;
            color: white;
            display: block;
        }

        nav ul .submenu li a:hover {
            background: rgba(20, 20, 20, 0.66);
        }
    </style>
</head>
<body>

<!-- ===== Navbar superior ===== -->
<nav class="navbar">
    <div class="logo">Mi Facturación</div>
    <ul>
        <?php if ($_SESSION['rol'] === 'administrador'): ?>
            <li><a href="template.php?page=dashboard" class="<?= $page == 'dashboard' ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a></li>
        <?php elseif ($_SESSION['rol'] === 'cajero'): ?>
            <li><a href="template.php?page=dashboard_cajero" class="<?= $page == 'dashboard_cajero' ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a></li>
        <?php endif; ?>

        <li><a href="template.php?page=productos" class="<?= $page == 'productos' ? 'active' : '' ?>"><i class="fas fa-box"></i> Productos</a></li>
        <li><a href="template.php?page=listar_factura" class="<?= $page == 'listar_factura' ? 'active' : '' ?>"><i class="fas fa-receipt"></i> Facturas</a></li>
        <li>
             <a href="template.php?page=listar_cartera" class="<?= $page == 'listar_cartera' ? 'active' : '' ?>">
                <i class="fas fa-wallet"></i> Cartera
             </a>
        </li>

        <li class="dropdown">
            <a href="#"><i class="fas fa-cash-register"></i> Caja <i class="fas fa-caret-down"></i></a>
            <ul class="submenu">
                <li><a href="template.php?page=apertura_caja" class="<?= $page == 'apertura_caja' ? 'active' : '' ?>">Apertura de Caja</a></li>
                <li><a href="template.php?page=cierre_caja" class="<?= $page == 'cierre_caja' ? 'active' : '' ?>">Cierre de Caja</a></li>
            </ul>
        </li>

        <?php if ($_SESSION['rol'] === 'administrador'): ?>
            <li class="dropdown">
                <a href="#"><i class="fas fa-users"></i> Personas <i class="fas fa-caret-down"></i></a>
                <ul class="submenu">
                    <li><a href="template.php?page=listar_clientes" class="<?= $page == 'listar_clientes' ? 'active' : '' ?>">Clientes</a></li>
                    <li><a href="template.php?page=listar_empleado" class="<?= $page == 'listar_empleado' ? 'active' : '' ?>">Empleados</a></li>
                </ul>
            </li>
        <?php elseif ($_SESSION['rol'] === 'cajero'): ?>
            <li><a href="template.php?page=listar_clientes" class="<?= $page == 'listar_clientes' ? 'active' : '' ?>"><i class="fas fa-users"></i> Clientes</a></li>
        <?php endif; ?>

        <?php if ($_SESSION['rol'] === 'administrador'): ?>
            <li><a href="template.php?page=reportes" class="<?= $page == 'reportes' ? 'active' : '' ?>"><i class="fas fa-chart-line"></i> Reportes</a></li>
        <?php endif; ?>

        <?php if ($_SESSION['rol'] === 'administrador'): ?>
            <li><a href="template.php?page=listar_mpago" class="<?= $page == 'registrar_pago' ?         'active' : '' ?>">
                <i class="fas fa-credit-card"></i> Pagos</a>
            </li>
        <?php endif; ?>


        <li><a href="cerrar_sesion.php"><i class="fas fa-sign-out-alt"></i></a></li>
    </ul>
</nav>

<!-- ===== Contenido principal ===== -->
<main class="main-content">
    <?php
    $ruta_includes  = "src/includes/{$page}.php";
    $ruta_templates = "src/templates/{$page}.php";

    if (file_exists($ruta_includes)) {
        include $ruta_includes;
    } elseif (file_exists($ruta_templates)) {
        include $ruta_templates;
    } else {
        echo "<div style='padding:20px;'><h2>Página no encontrada</h2></div>";
    }
    ?>
</main>

</body>
</html>
