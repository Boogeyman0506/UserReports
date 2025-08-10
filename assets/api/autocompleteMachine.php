<?php
require_once '../../conexion.php';

header('Content-Type: application/json');

$machine = mysqli_real_escape_string($con, $_GET['q']);

$sql = "
    select 
      c.id, c.nombre,
      (select a.TipoRuta_Id from ruta a inner join rutacliente b on b.Ruta_Id = a.Id where b.Cliente_Id = c.id order by a.Id desc limit 1) as tipo_ruta
    from cliente c
    WHERE c.nombre LIKE '%$machine%' AND c.activo = 1
    LIMIT 10";

$res = mysqli_query($con, $sql);
$resultados = [];

while ($row = mysqli_fetch_assoc($res)) {
  $resultados[] = [
    'machineId' => $row['id'],
    'machineName' => $row['nombre'],
    'typeRoute' => $row['tipo_ruta'],
  ];
}

mysqli_close($con);
echo json_encode($resultados);