<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'cajero') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cajero | Mi Facturación</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<header>
    <div class="logo">MI FACTURACIÓN</div>
    <nav>
        <ul>
            <li><a href="template_cajero.php?page=dashboard_cajero"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="template_cajero.php?page=facturas"><i class="fas fa-file-invoice"></i> Facturas</a></li>
            <li><a href="template_cajero.php?page=productos"><i class="fas fa-box"></i> Productos</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
        </ul>
    </nav>
</header>
<main>
    <?php
    if (isset($_GET['page'])) {
        $page = $_GET['page'];
        if ($page === 'dashboard_cajero') {
            include 'paginas/dashboard_cajero.php';
        } elseif ($page === 'facturas') {
            include 'paginas/listar_factura.php';
        } elseif ($page === 'productos') {
            include 'paginas/listar_p.php';
        } else {
            echo "<p>Página no encontrada</p>";
        }
    } else {
        include 'paginas/dashboard_cajero.php';
    }
    ?>
</main>
</body>
</html>
