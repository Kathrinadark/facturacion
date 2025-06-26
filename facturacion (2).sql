-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 24-06-2025 a las 12:30:07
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
-- Estructura de tabla para la tabla `categoria`
--

DROP TABLE IF EXISTS `categoria`;
CREATE TABLE IF NOT EXISTS `categoria` (
  `id_categoria` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id_categoria`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `categoria`
--

INSERT INTO `categoria` (`id_categoria`, `nombre`, `descripcion`) VALUES
(1, 'FRUTAS', 'FRUTAS'),
(2, 'VERDURAS', 'VERDURAS');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente`
--

DROP TABLE IF EXISTS `cliente`;
CREATE TABLE IF NOT EXISTS `cliente` (
  `id_cliente` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `apellido` varchar(150) NOT NULL,
  `direccion` varchar(200) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `email` varchar(200) NOT NULL,
  PRIMARY KEY (`id_cliente`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `nombre`, `apellido`, `direccion`, `fecha_nacimiento`, `telefono`, `email`) VALUES
(4, 'ANA MERCEDES', 'IBARRA', 'cra 52b 36 10', '1992-07-09', '3112415736', 'mibebe151981@gmail.com'),
(5, 'karen', 'martinez', 'cra 52b 36 10', '2001-01-22', '3112415736', 'mibebe151981@gmail.com'),
(6, 'VALERY', 'IBARRA', 'Carrera 52 #3610', '2003-07-18', '3123696490', 'valerym04072007@gmail.com'),
(7, 'dula', 'ortiz', 'Carrera 52 #3610', '2002-06-05', '3123696235', 'valer7@gmail.com'),
(8, 'daniela', 'villalba', 'cr52b n36-10', '2000-06-07', '3105121634', 'mibebe151981@gmail.com');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle`
--

DROP TABLE IF EXISTS `detalle`;
CREATE TABLE IF NOT EXISTS `detalle` (
  `num_detalle` int NOT NULL AUTO_INCREMENT,
  `num_factura` int NOT NULL,
  `id_producto` int NOT NULL,
  `cantidad` int NOT NULL,
  `precio` float NOT NULL,
  PRIMARY KEY (`num_detalle`),
  KEY `fk_detalle_numfactura` (`num_factura`),
  KEY `fk_detalle_producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_factura`
--

DROP TABLE IF EXISTS `detalle_factura`;
CREATE TABLE IF NOT EXISTS `detalle_factura` (
  `id_detalle` int NOT NULL AUTO_INCREMENT,
  `id_factura` int NOT NULL,
  `id_producto` int NOT NULL,
  `cantidad` int NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `id_factura` (`id_factura`),
  KEY `id_producto` (`id_producto`)
) ENGINE=MyISAM AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `detalle_factura`
--

INSERT INTO `detalle_factura` (`id_detalle`, `id_factura`, `id_producto`, `cantidad`, `subtotal`) VALUES
(58, 55, 2, 1, 300.00),
(57, 54, 3, 12, 30000.00),
(56, 54, 2, 6, 1800.00),
(55, 53, 3, 12, 30000.00),
(54, 53, 4, 4, 4800.00),
(53, 53, 2, 12, 3600.00),
(52, 52, 4, 12, 14400.00),
(51, 52, 2, 12, 3600.00),
(50, 51, 4, 15, 18000.00),
(49, 51, 2, 12, 3600.00),
(48, 50, 4, 15, 18000.00),
(47, 50, 2, 12, 3600.00),
(46, 50, 3, 12, 30000.00),
(45, 49, 3, 11, 27500.00),
(44, 49, 2, 12, 3600.00),
(43, 48, 3, 14, 35000.00),
(42, 48, 4, 12, 14400.00),
(41, 48, 2, 13, 3900.00),
(40, 47, 2, 13, 3900.00),
(39, 47, 3, 13, 32500.00),
(38, 46, 4, 13, 15600.00),
(37, 46, 2, 12, 3600.00),
(36, 45, 3, 12, 30000.00),
(34, 44, 2, 7, 2100.00),
(35, 45, 2, 12, 3600.00),
(33, 44, 3, 8, 20000.00),
(59, 55, 3, 144, 360000.00),
(60, 56, 4, 1, 1200.00),
(61, 56, 3, 1, 2500.00),
(62, 56, 5, 1, 1.50),
(63, 57, 3, 6, 15000.00),
(64, 57, 5, 5, 7.50),
(65, 58, 3, 2, 5000.00),
(66, 58, 5, 112, 168.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empleados`
--

DROP TABLE IF EXISTS `empleados`;
CREATE TABLE IF NOT EXISTS `empleados` (
  `id_empleado` int NOT NULL AUTO_INCREMENT,
  `cedula` bigint NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `rol` enum('administrador','cajero') NOT NULL,
  `fecha_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_empleado`),
  UNIQUE KEY `uq_cedula` (`cedula`),
  UNIQUE KEY `uq_correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `empleados`
--

INSERT INTO `empleados` (`id_empleado`, `cedula`, `nombre`, `correo`, `contrasena`, `rol`, `fecha_registro`) VALUES
(11, 1021674849, 'valery martinez', 'root@gmail.com', '1234567', 'administrador', '2025-06-05 14:36:20'),
(18, 1021674847, 'Linda', 'admin@correo.com', '1234', 'cajero', '2025-06-21 21:18:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `factura`
--

DROP TABLE IF EXISTS `factura`;
CREATE TABLE IF NOT EXISTS `factura` (
  `id_factura` int NOT NULL AUTO_INCREMENT,
  `monto` decimal(10,2) NOT NULL,
  `fecha_factura` date NOT NULL,
  `num_pago` int NOT NULL,
  `id_cliente` int NOT NULL,
  `estado` enum('anulada','valida') NOT NULL DEFAULT 'valida',
  `total` decimal(10,0) NOT NULL,
  `id_usuario` int DEFAULT NULL,
  `id_empleado` int DEFAULT NULL,
  PRIMARY KEY (`id_factura`),
  KEY `num_pago` (`num_pago`),
  KEY `id_cliente` (`id_cliente`)
) ENGINE=MyISAM AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `factura`
--

INSERT INTO `factura` (`id_factura`, `monto`, `fecha_factura`, `num_pago`, `id_cliente`, `estado`, `total`, `id_usuario`, `id_empleado`) VALUES
(53, 38400.00, '2025-06-12', 4, 6, 'valida', 0, NULL, NULL),
(54, 31800.00, '2025-06-12', 2, 6, 'valida', 0, NULL, NULL),
(55, 360300.00, '2025-06-12', 1, 6, 'valida', 0, NULL, NULL),
(56, 3701.50, '2025-06-20', 1, 6, 'valida', 0, NULL, NULL),
(57, 15007.50, '2025-06-21', 3, 6, 'valida', 0, NULL, NULL),
(58, 5168.00, '2025-06-21', 1, 4, 'valida', 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `login_logs`
--

DROP TABLE IF EXISTS `login_logs`;
CREATE TABLE IF NOT EXISTS `login_logs` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('success','failed') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modo_pago`
--

DROP TABLE IF EXISTS `modo_pago`;
CREATE TABLE IF NOT EXISTS `modo_pago` (
  `num_pago` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `otros_detalles` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`num_pago`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `modo_pago`
--

INSERT INTO `modo_pago` (`num_pago`, `nombre`, `otros_detalles`) VALUES
(1, 'Débito', NULL),
(2, 'Crédito', NULL),
(3, 'Transferencia Bancaria', NULL),
(4, 'Efectivo', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `num_factura`
--

DROP TABLE IF EXISTS `num_factura`;
CREATE TABLE IF NOT EXISTS `num_factura` (
  `num_factura_id` int NOT NULL AUTO_INCREMENT,
  `id_cliente` int NOT NULL,
  `num_pago` int NOT NULL,
  `fecha` date NOT NULL,
  PRIMARY KEY (`num_factura_id`),
  KEY `fk_numfactura_modopago` (`num_pago`),
  KEY `fk_numfactura_cliente` (`id_cliente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `producto`
--

DROP TABLE IF EXISTS `producto`;
CREATE TABLE IF NOT EXISTS `producto` (
  `id_producto` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `precio` float NOT NULL,
  `stock` int NOT NULL,
  `id_categoria` int NOT NULL,
  PRIMARY KEY (`id_producto`),
  KEY `fk_producto_categoria` (`id_categoria`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `producto`
--

INSERT INTO `producto` (`id_producto`, `nombre`, `precio`, `stock`, `id_categoria`) VALUES
(2, 'banano', 300, 0, 1),
(3, 'MANZANA', 2500, 153, 1),
(4, 'PAPA', 1200, 0, 2),
(5, 'CEBOLLA', 1.5, 1116, 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `detalle`
--
ALTER TABLE `detalle`
  ADD CONSTRAINT `detalle_ibfk_1` FOREIGN KEY (`num_factura`) REFERENCES `num_factura` (`num_factura_id`),
  ADD CONSTRAINT `detalle_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  ADD CONSTRAINT `fk_detalle_numfactura` FOREIGN KEY (`num_factura`) REFERENCES `num_factura` (`num_factura_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detalle_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `login_logs`
--
ALTER TABLE `login_logs`
  ADD CONSTRAINT `login_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `num_factura`
--
ALTER TABLE `num_factura`
  ADD CONSTRAINT `fk_numfactura_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_numfactura_modopago` FOREIGN KEY (`num_pago`) REFERENCES `modo_pago` (`num_pago`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `num_factura_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `num_factura_ibfk_2` FOREIGN KEY (`num_pago`) REFERENCES `modo_pago` (`num_pago`);

--
-- Filtros para la tabla `producto`
--
ALTER TABLE `producto`
  ADD CONSTRAINT `fk_producto_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `producto_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
