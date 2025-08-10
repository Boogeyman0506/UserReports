<?php
require_once '../../conexion.php';

header('Content-Type: application/json');

$phone = mysqli_real_escape_string($con, $_GET['q']);

$sql = "
    SELECT id, telefono, nombre, tarjeta, servicioreporte_banco_id
    FROM servicioreporte_usuario
    WHERE telefono LIKE '%$phone%'
    LIMIT 10";

$res = mysqli_query($con, $sql);
$resultados = [];

while ($row = mysqli_fetch_assoc($res)) {
    $resultados[] = [
        'telefono' => $row['telefono'],
        'nombre' => $row['nombre'],
        'tarjeta' => $row['tarjeta'],
        'banco' => $row['servicioreporte_banco_id'],
        'usuario_id' => $row['id']
    ];
}

mysqli_close($con);
echo json_encode($resultados);