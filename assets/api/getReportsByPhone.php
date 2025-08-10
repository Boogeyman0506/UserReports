<?php
require_once '../../conexion.php';

header('Content-Type: application/json');

// Validar entrada
if (!isset($_GET['q']) || empty($_GET['q'])) {
    echo json_encode([]);
    exit;
}

$phone = mysqli_real_escape_string($con, $_GET['q']);

$sql = "
    SELECT 
        a.activo as statusReport, 
        a.situacion, 
        a.NumReporte,
        b.nombre, 
        b.activo,
        IF(a.servicioreporte_usuario_id > 0, c.nombre, a.contacto) as user,
        e.descripcion
    FROM servicioreporte a
    LEFT JOIN cliente b ON b.id = a.cliente_id
    LEFT JOIN servicioreporte_usuario c ON c.id = a.servicioreporte_usuario_id
    LEFT JOIN serviciotipofalla e ON e.Id = a.serviciotipofalla_id
    WHERE a.telefono LIKE '%$phone%' OR c.telefono LIKE '%$phone%'
    ORDER BY a.Id DESC
    LIMIT 10";

$res = mysqli_query($con, $sql);

// Verificar si la consulta fue exitosa
if (!$res) {
    // En producción, no mostrar el error SQL por seguridad
    echo json_encode([
        'error' => true,
        'mensaje' => 'Error al ejecutar la consulta'
    ]);
    exit;
}

$resultados = [];

while ($row = mysqli_fetch_assoc($res)) {
    $resultados[] = [
        'statusReport' => $row['statusReport'],
        'situacion' => $row['situacion'],
        'NumReporte' => $row['NumReporte'],
        'nombre' => $row['nombre'],
        'activo' => $row['activo'],
        'user' => $row['user'],
        'descripcion' => $row['descripcion']
    ];
}

mysqli_close($con);

// Siempre devolver un array, incluso si está vacío
echo json_encode($resultados);
?>