<?php
session_start();

// Redirección si no hay sesión activa
if (!isset($_SESSION['rol'])) {
    header("Location: index.php");
    exit();
}

// ✅ Capturar el valor de page desde GET o POST
$page = $_GET['page'] ?? ($_POST['page'] ?? 'dashboard');
$title = ucfirst($page) . " | Mi Facturación";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $title ?></title>

    <!-- Estilos principales -->
    <link rel="stylesheet" href="src/static/css/style.css">

    <!-- Font Awesome para íconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- ===== Navbar superior ===== -->
<nav class="navbar">
    <div class="logo">Mi Facturación</div>
    <ul>
        <li><a href="template.php?page=dashboard" class="<?= $page == 'dashboard' ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a></li>

        <?php if ($_SESSION['rol'] === 'administrador'): ?>
            <li><a href="template.php?page=listar_empleado" class="<?= $page == 'listar_empleado' ? 'active' : '' ?>"><i class="fas fa-users"></i> Empleados</a></li>
        <?php endif; ?>

        <li><a href="template.php?page=productos" class="<?= $page == 'productos' ? 'active' : '' ?>"><i class="fas fa-box"></i> Productos</a></li>
        <li><a href="template.php?page=listar_factura" class="<?= $page == 'listar_factura' ? 'active' : '' ?>"><i class="fas fa-receipt"></i> Facturas</a></li>

        <?php if ($_SESSION['rol'] === 'administrador'): ?>
            <li><a href="template.php?page=cierre_caja" class="<?= $page == 'cierre_caja' ? 'active' : '' ?>"><i class="fas fa-cash-register"></i> Cierre de Caja</a></li>
        <?php endif; ?>

        <?php if ($_SESSION['rol'] === 'administrador'): ?>
            <li><a href="template.php?page=reportes" class="<?= $page == 'reportes' ? 'active' : '' ?>"><i class="fas fa-chart-line"></i> Reportes</a></li>
        <?php endif; ?>

        <li><a href="cerrar_sesion.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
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
