<?php
require_once '../../conexion.php';

if (!isset($_GET['id'])) {
  echo json_encode(['error' => 'Falta ID']);
  exit;
}

$id = (int) $_GET['id'];

$sql = "
SELECT
  fechas.fecha,
  COUNT(DISTINCT fc.Id) AS cantidad_creacion,
  COUNT(DISTINCT fs.Id) AS cantidad_solucion
FROM (
  SELECT CURDATE() - INTERVAL n DAY AS fecha
  FROM (
    SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
    UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14
  ) AS dias
) AS fechas
LEFT JOIN servicioreporte fc 
  ON DATE(fc.fechacreacion) = fechas.fecha AND fc.cliente_id = $id
LEFT JOIN servicioreporte fs 
  ON DATE(fs.fecha_solucion) = fechas.fecha AND fs.cliente_id = $id
GROUP BY fechas.fecha
ORDER BY fechas.fecha ASC;
";

$res = mysqli_query($con, $sql);

if (!$res) {
  echo json_encode(['error' => 'Error en consulta: ' . mysqli_error($con)]);
  exit;
}

$data = [];

while ($row = mysqli_fetch_assoc($res)) {
  $data[] = [
    'fecha' => $row['fecha'],
    'creacion' => (int) $row['cantidad_creacion'],
    'solucion' => (int) $row['cantidad_solucion']
  ];
}

header('Content-Type: application/json');
echo json_encode($data);
?>