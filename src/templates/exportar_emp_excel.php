<?php
$mysqli = new mysqli("localhost", "root", "", "facturacion");
if ($mysqli->connect_error) {
    die("Error de conexión: " . $mysqli->connect_error);
}

// Configurar cabeceras para Excel
header("Content-Type: application/vnd.ms-excel; charset=ISO-8859-1");
header("Content-Disposition: attachment; filename=empleados_" . date('Ymd_His') . ".xls");

// Capturar búsqueda si existe
$busqueda = isset($_GET['busqueda']) ? $mysqli->real_escape_string($_GET['busqueda']) : "";

// Consulta con filtro si aplica
$sql = "SELECT * FROM empleados";
if ($busqueda != "") {
    $sql .= " WHERE nombre LIKE '%$busqueda%' OR correo LIKE '%$busqueda%' OR cedula LIKE '%$busqueda%' OR rol LIKE '%$busqueda%'";
}
$sql .= " ORDER BY id_empleado ASC";

$resultado = $mysqli->query($sql);

// Iniciar tabla
echo "<table border='1'>";
echo "<tr>
        <th>ID</th>
        <th>Cédula</th>
        <th>Nombre</th>
        <th>Correo</th>
        <th>Rol</th>
        <th>Fecha de Registro</th>
      </tr>";

// Rellenar tabla con datos
while ($row = $resultado->fetch_assoc()) {
    echo "<tr>
            <td>".mb_convert_encoding($row['id_empleado'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['cedula'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['nombre'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['correo'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['rol'], "ISO-8859-1", "UTF-8")."</td>
            <td>".mb_convert_encoding($row['fecha_registro'], "ISO-8859-1", "UTF-8")."</td>
          </tr>";
}
echo "</table>";

$mysqli->close();
?>
