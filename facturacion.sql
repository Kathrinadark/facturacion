-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 09-07-2025 a las 03:16:27
-- Versión del servidor: 9.1.0
-- Versión de PHP: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `facturacion`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `caja`
--

DROP TABLE IF EXISTS `caja`;
CREATE TABLE IF NOT EXISTS `caja` (
  `id_caja` int NOT NULL AUTO_INCREMENT,
  `id_empleado` int DEFAULT NULL,
  `fecha_apertura` datetime DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `monto_inicial` decimal(10,2) DEFAULT NULL,
  `monto_cierre` decimal(10,2) DEFAULT NULL,
  `estado` enum('abierta','cerrada') DEFAULT NULL,
  PRIMARY KEY (`id_caja`),
  KEY `id_empleado` (`id_empleado`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `caja`
--

INSERT INTO `caja` (`id_caja`, `id_empleado`, `fecha_apertura`, `fecha_cierre`, `monto_inicial`, `monto_cierre`, `estado`) VALUES
(1, 2, '2025-07-05 20:24:22', '2025-07-06 01:50:31', 200000.00, 279100.00, 'cerrada'),
(2, 5, '2025-07-05 22:18:06', '2025-07-06 01:50:04', 200000.00, 267700.00, 'cerrada'),
(3, 1, '2025-07-05 22:20:49', '2025-07-06 01:50:21', 200000.00, 823900.00, 'cerrada'),
(4, 3, '2025-07-05 22:23:05', NULL, 200000.00, NULL, 'abierta'),
(5, 6, '2025-07-05 22:25:39', '2025-07-06 01:49:41', 200000.00, 430800.00, 'cerrada'),
(6, 1, '2025-07-08 20:05:01', NULL, 200000.00, NULL, 'abierta');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categoria`
--

DROP TABLE IF EXISTS `categoria`;
CREATE TABLE IF NOT EXISTS `categoria` (
  `id_categoria` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) DEFAULT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id_categoria`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `categoria`
--

INSERT INTO `categoria` (`id_categoria`, `nombre`, `descripcion`) VALUES
(1, 'Abarrotes', 'Productos de abarrotes'),
(2, 'Lácteos', 'Productos lácteos'),
(3, 'Bebidas', 'Bebidas gaseosas y jugos'),
(4, 'Aseo', 'Productos de aseo personal y limpieza'),
(8, 'ARROZ', 'ARROZ');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cierre_caja`
--

DROP TABLE IF EXISTS `cierre_caja`;
CREATE TABLE IF NOT EXISTS `cierre_caja` (
  `id_cierre` int NOT NULL AUTO_INCREMENT,
  `id_empleado` int DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `cantidad_facturas` int DEFAULT NULL,
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_cierre`),
  KEY `id_empleado` (`id_empleado`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `cierre_caja`
--

INSERT INTO `cierre_caja` (`id_cierre`, `id_empleado`, `fecha`, `total`, `cantidad_facturas`, `creado_en`) VALUES
(1, 6, '2025-07-05', 430800.00, 1, '2025-07-06 01:49:41'),
(2, 5, '2025-07-05', 267700.00, 2, '2025-07-06 01:50:04'),
(3, 1, '2025-07-05', 823900.00, 3, '2025-07-06 01:50:21'),
(4, 2, '2025-07-05', 279100.00, 1, '2025-07-06 01:50:31');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente`
--

DROP TABLE IF EXISTS `cliente`;
CREATE TABLE IF NOT EXISTS `cliente` (
  `id_cliente` int NOT NULL AUTO_INCREMENT,
  `cedula` bigint DEFAULT NULL,
  `nombre` varchar(150) DEFAULT NULL,
  `apellido` varchar(150) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id_cliente`)
) ENGINE=MyISAM AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `cedula`, `nombre`, `apellido`, `direccion`, `fecha_nacimiento`, `telefono`, `email`) VALUES
(1, 1001234567, 'Tomás', 'Mendoza', 'Cra 10 #20-30', '1995-05-15', '3190001122', 'tomas.mendoza@example.com'),
(2, 1002345678, 'Valeria', 'López', 'Cll 45 #12-34', '1990-08-25', '3112345678', 'valeria.lopez@example.com'),
(3, 1003456789, 'Carlos', 'Pérez', 'Av 7 #56-89', '1988-03-12', '3123456789', 'carlos.perez@example.com'),
(4, 1004567890, 'Laura', 'García', 'Cll 12 #23-45', '1992-07-21', '3134567890', 'laura.garcia@example.com'),
(5, 1005678901, 'Andrés', 'Ramírez', 'Cra 8 #34-56', '1993-11-30', '3145678901', 'andres.ramirez@example.com'),
(6, 1006789012, 'Diana', 'Martínez', 'Av 9 #45-67', '1991-02-18', '3156789012', 'diana.martinez@example.com'),
(7, 1007890123, 'Julián', 'Morales', 'Cra 15 #67-89', '1989-06-05', '3167890123', 'julian.morales@example.com'),
(8, 1008901234, 'Camila', 'Torres', 'Cll 20 #30-40', '1996-09-14', '3178901234', 'camila.torres@example.com'),
(9, 1009012345, 'Sofía', 'Ruiz', 'Av 10 #50-60', '1994-12-22', '3189012345', 'sofia.ruiz@example.com'),
(10, 1010123456, 'Felipe', 'Castro', 'Cra 3 #10-20', '1990-04-03', '3190123456', 'felipe.castro@example.com'),
(11, 1011234567, 'Isabella', 'Gómez', 'Cll 33 #44-55', '1992-08-19', '3201234567', 'isabella.gomez@example.com'),
(12, 1012345678, 'Mateo', 'Jiménez', 'Av 5 #25-35', '1993-01-10', '3212345678', 'mateo.jimenez@example.com'),
(13, 1013456789, 'Gabriela', 'Rojas', 'Cra 4 #44-54', '1991-10-07', '3223456789', 'gabriela.rojas@example.com'),
(14, 1014567890, 'Esteban', 'Herrera', 'Cll 18 #29-38', '1987-12-15', '3234567890', 'esteban.herrera@example.com'),
(15, 1015678901, 'Natalia', 'Muñoz', 'Av 6 #39-49', '1995-03-25', '3245678901', 'natalia.munoz@example.com'),
(16, 1016789012, 'David', 'Vargas', 'Cra 11 #66-76', '1994-07-30', '3256789012', 'david.vargas@example.com'),
(17, 1017890123, 'Mariana', 'Sánchez', 'Cll 50 #70-80', '1996-11-02', '3267890123', 'mariana.sanchez@example.com'),
(18, 1018901234, 'Santiago', 'Reyes', 'Av 8 #15-25', '1993-05-12', '3278901234', 'santiago.reyes@example.com'),
(19, 1019012345, 'Valentina', 'Ortega', 'Cra 9 #33-43', '1991-09-17', '3289012345', 'valentina.ortega@example.com'),
(20, 1020123456, 'Alejandro', 'Cano', 'Cll 22 #11-21', '1992-02-05', '3290123456', 'alejandro.cano@example.com'),
(22, 37270692, 'Ana Mercedes', 'Ibarra Sanabria', 'Cr 53 #36-10', '1981-10-25', '3003579105', 'mibebe151981@gmail.com'),
(23, 37243559, 'linda carolina', 'ibarra sanabria', 'cr52b n36-10', '1984-12-16', '3105121623', 'camlo.diaz200729@gmail.com');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle`
--

DROP TABLE IF EXISTS `detalle`;
CREATE TABLE IF NOT EXISTS `detalle` (
  `num_detalle` int NOT NULL AUTO_INCREMENT,
  `num_factura` int DEFAULT NULL,
  `id_producto` int DEFAULT NULL,
  `cantidad` int DEFAULT NULL,
  `precio` float DEFAULT NULL,
  PRIMARY KEY (`num_detalle`),
  KEY `num_factura` (`num_factura`),
  KEY `id_producto` (`id_producto`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_factura`
--

DROP TABLE IF EXISTS `detalle_factura`;
CREATE TABLE IF NOT EXISTS `detalle_factura` (
  `id_detalle` int NOT NULL AUTO_INCREMENT,
  `id_factura` int DEFAULT NULL,
  `id_producto` int DEFAULT NULL,
  `cantidad` int DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `id_factura` (`id_factura`),
  KEY `id_producto` (`id_producto`)
) ENGINE=MyISAM AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `detalle_factura`
--

INSERT INTO `detalle_factura` (`id_detalle`, `id_factura`, `id_producto`, `cantidad`, `subtotal`) VALUES
(1, 1, 1, 14, 75600.00),
(2, 1, 5, 15, 132000.00),
(3, 1, 7, 13, 71500.00),
(4, 2, 12, 14, 77000.00),
(5, 2, 11, 11, 49500.00),
(6, 2, 5, 3, 12900.00),
(7, 2, 10, 1, 1600.00),
(8, 3, 10, 11, 17600.00),
(9, 3, 15, 11, 47300.00),
(10, 3, 6, 13, 52000.00),
(11, 3, 7, 1, 9800.00),
(12, 4, 12, 18, 99000.00),
(13, 4, 13, 1, 5200.00),
(14, 4, 14, 13, 23400.00),
(15, 4, 6, 16, 64000.00),
(16, 4, 10, 14, 22400.00),
(17, 5, 7, 16, 156800.00),
(18, 5, 15, 1, 4300.00),
(19, 5, 8, 15, 34500.00),
(20, 5, 9, 12, 68400.00),
(21, 6, 13, 13, 67600.00),
(22, 6, 10, 13, 20800.00),
(23, 6, 13, 13, 67600.00),
(24, 6, 2, 12, 104400.00),
(25, 6, 1, 19, 85500.00),
(26, 7, 12, 14, 77000.00),
(27, 7, 6, 15, 60000.00),
(28, 7, 7, 14, 137200.00),
(29, 7, 11, 14, 63000.00),
(30, 7, 4, 20, 72000.00),
(31, 7, 14, 12, 21600.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empleados`
--

DROP TABLE IF EXISTS `empleados`;
CREATE TABLE IF NOT EXISTS `empleados` (
  `id_empleado` int NOT NULL AUTO_INCREMENT,
  `cedula` bigint DEFAULT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `contrasena` varchar(255) DEFAULT NULL,
  `rol` enum('administrador','cajero') DEFAULT NULL,
  `fecha_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_empleado`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `empleados`
--

INSERT INTO `empleados` (`id_empleado`, `cedula`, `nombre`, `correo`, `contrasena`, `rol`, `fecha_registro`) VALUES
(1, 1012345678, 'Juan Pérez', 'cajero1juan@gmail.com', 'cajero1', 'cajero', '2025-07-06 03:11:32'),
(2, 1023456789, 'María López', 'cajero2maria@gmail.com', 'cajero2', 'cajero', '2025-07-06 03:11:32'),
(3, 1034567890, 'Carlos Ramírez', 'cajero3carlos@gmail.com', 'cajero3', 'cajero', '2025-07-06 03:11:32'),
(4, 1045678901, 'valery martinez', 'adminvalery@gmail.com', 'admin123', 'administrador', '2025-07-06 03:11:32'),
(5, 1056789012, 'José Martínez', 'cajero4jose@gmail.com', 'cajero4', 'cajero', '2025-07-06 03:11:32'),
(6, 1067890123, 'Ana González', 'cajero5ana@gmail.com', 'cajero5', 'cajero', '2025-07-06 03:11:32'),
(7, 1078901234, 'David Fernández', 'cajero6david@gmail.com', 'cajero6', 'cajero', '2025-07-06 03:11:32'),
(8, 1089012345, 'Elena Rojas', 'cajero7elena@gmail.com', 'cajero7', 'cajero', '2025-07-06 03:11:32'),
(9, 1090123456, 'Miguel Castillo', 'cajero8miguel@gmail.com', 'cajero8', 'cajero', '2025-07-06 03:11:32'),
(10, 1101234567, 'Camila Torres', 'cajero9camila@gmail.com', 'cajero9', 'cajero', '2025-07-06 03:11:32'),
(11, 1112345678, 'Santiago Ruiz', 'cajero10santiago@gmail.com', 'cajero10', 'cajero', '2025-07-06 03:11:32');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `factura`
--

DROP TABLE IF EXISTS `factura`;
CREATE TABLE IF NOT EXISTS `factura` (
  `id_factura` int NOT NULL AUTO_INCREMENT,
  `monto` decimal(10,2) DEFAULT NULL,
  `fecha_factura` date DEFAULT NULL,
  `num_pago` int DEFAULT NULL,
  `id_cliente` int DEFAULT NULL,
  `estado` enum('anulada','valida') DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `id_usuario` int DEFAULT NULL,
  `id_empleado` int DEFAULT NULL,
  PRIMARY KEY (`id_factura`),
  KEY `num_pago` (`num_pago`),
  KEY `id_cliente` (`id_cliente`),
  KEY `id_empleado` (`id_empleado`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `factura`
--

INSERT INTO `factura` (`id_factura`, `monto`, `fecha_factura`, `num_pago`, `id_cliente`, `estado`, `total`, `id_usuario`, `id_empleado`) VALUES
(1, 279100.00, '2025-07-05', 4, 2, 'valida', NULL, NULL, 2),
(2, 141000.00, '2025-07-05', 4, 3, 'valida', NULL, NULL, 5),
(3, 126700.00, '2025-07-05', 2, 7, 'valida', NULL, NULL, 5),
(4, 214000.00, '2025-07-05', 1, 3, 'valida', NULL, NULL, 1),
(5, 264000.00, '2025-07-05', 3, 12, 'valida', NULL, NULL, 1),
(6, 345900.00, '2025-07-05', 1, 13, 'valida', NULL, NULL, 1),
(7, 430800.00, '2025-07-05', 3, 15, 'valida', NULL, NULL, 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `login_logs`
--

DROP TABLE IF EXISTS `login_logs`;
CREATE TABLE IF NOT EXISTS `login_logs` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `status` enum('success','failed') DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modo_pago`
--

DROP TABLE IF EXISTS `modo_pago`;
CREATE TABLE IF NOT EXISTS `modo_pago` (
  `num_pago` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) DEFAULT NULL,
  `otros_detalles` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`num_pago`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `modo_pago`
--

INSERT INTO `modo_pago` (`num_pago`, `nombre`, `otros_detalles`) VALUES
(1, 'Efectivo', 'Pago en efectivo'),
(2, 'Tarjeta', 'Pago con tarjeta débito/crédito'),
(3, 'Transferencia', 'Pago por transferencia'),
(4, 'Nequi', 'Pago por Nequi'),
(5, 'Transfiya', 'rapido y seguro');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `num_factura`
--

DROP TABLE IF EXISTS `num_factura`;
CREATE TABLE IF NOT EXISTS `num_factura` (
  `num_factura_id` int NOT NULL AUTO_INCREMENT,
  `id_cliente` int DEFAULT NULL,
  `num_pago` int DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  PRIMARY KEY (`num_factura_id`),
  KEY `id_cliente` (`id_cliente`),
  KEY `num_pago` (`num_pago`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `producto`
--

DROP TABLE IF EXISTS `producto`;
CREATE TABLE IF NOT EXISTS `producto` (
  `id_producto` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) DEFAULT NULL,
  `costo_unidad` decimal(10,2) NOT NULL DEFAULT '0.00',
  `precio_venta` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock` int DEFAULT NULL,
  `id_categoria` int DEFAULT NULL,
  PRIMARY KEY (`id_producto`),
  KEY `id_categoria` (`id_categoria`)
) ENGINE=MyISAM AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `producto`
--

INSERT INTO `producto` (`id_producto`, `nombre`, `costo_unidad`, `precio_venta`, `stock`, `id_categoria`) VALUES
(1, 'Arroz Roa 1kg', 1500.00, 2300.00, 200, 1),
(2, 'Aceite Gourmet 900ml', 6000.00, 8000.00, 200, 1),
(3, 'Harina de Trigo 1kg', 3500.00, 5000.00, 200, 1),
(4, 'Lentejas 500g', 2000.00, 3000.00, 60, 1),
(5, 'Frijoles Bola Roja 500g', 2500.00, 3800.00, 87, 1),
(6, 'Leche Alquería 1L', 2200.00, 3400.00, 56, 2),
(7, 'Queso Mozzarella 250g', 1000.00, 1500.00, 19, 2),
(8, 'Yogurt Alpina Natural 200ml', 1200.00, 1800.00, 95, 2),
(9, 'Mantequilla Alpina 250g', 1800.00, 2700.00, 48, 2),
(10, 'Jabón Rey Barra', 900.00, 1400.00, 261, 3),
(11, 'Detergente Fab 500g', 3000.00, 4500.00, 75, 3),
(12, 'Suavizante Ensueño 500ml', 2800.00, 4200.00, 34, 3),
(13, 'Coca-Cola 1.5L', 3500.00, 5200.00, 63, 4),
(14, 'Agua Cristal 600ml', 1000.00, 1500.00, 175, 4),
(15, 'Jugo Hit Naranja 1L', 2500.00, 3800.00, 73, 4);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reporte_diario`
--

DROP TABLE IF EXISTS `reporte_diario`;
CREATE TABLE IF NOT EXISTS `reporte_diario` (
  `id_reporte` int NOT NULL AUTO_INCREMENT,
  `fecha` date DEFAULT NULL,
  `id_empleado` int DEFAULT NULL,
  `metodo_pago` int DEFAULT NULL,
  `monto` decimal(10,2) DEFAULT NULL,
  `cantidad` int DEFAULT NULL,
  `promedio` decimal(10,2) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reporte`),
  KEY `id_empleado` (`id_empleado`),
  KEY `metodo_pago` (`metodo_pago`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `reporte_diario`
--

INSERT INTO `reporte_diario` (`id_reporte`, `fecha`, `id_empleado`, `metodo_pago`, `monto`, `cantidad`, `promedio`, `creado_en`) VALUES
(4, '2025-07-01', NULL, NULL, 1801500.00, 7, 257357.14, '2025-07-09 03:01:53');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
