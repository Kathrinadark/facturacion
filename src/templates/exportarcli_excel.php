<?php
$conn = new mysqli("localhost", "root", "", "facturacion");
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Configuración de cabecera para Excel con charset correcto
header("Content-Type: application/vnd.ms-excel; charset=ISO-8859-1");
header("Content-Disposition: attachment; filename=clientes_" . date('Ymd_His') . ".xls");

// Captura búsqueda
$busqueda = isset($_GET['busqueda']) ? $conn->real_escape_string($_GET['busqueda']) : "";

// Consulta SQL
$sql = "SELECT * FROM cliente";
if ($busqueda != "") {
    $sql .= " WHERE nombre LIKE '%$busqueda%' OR apellido LIKE '%$busqueda%' OR cedula LIKE '%$busqueda%' OR email LIKE '%$busqueda%'";
}
$sql .= " ORDER BY id_cliente ASC";

$resultado = $conn->query($sql);

// Encabezado de tabla
echo "<table border='1'>";
echo "<tr>
        <th>ID</th>
        <th>Cédula</th>
        <th>Nombre</th>
        <th>Apellido</th>
        <th>Dirección</th>
        <th>Fecha de Nacimiento</th>
        <th>Teléfono</th>
        <th>Email</th>
      </tr>";

// Datos
while ($row = $resultado->fetch_assoc()) {
    echo "<tr>
            <td>".mb_convert_encoding($row['id_cliente'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['cedula'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['nombre'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['apellido'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['direccion'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['fecha_nacimiento'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['telefono'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['email'], "ISO-8859-1", "UTF-8")."</td>
          </tr>";
}
echo "</table>";
$conn->close();
?>
