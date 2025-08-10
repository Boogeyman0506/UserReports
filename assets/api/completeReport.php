<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_once '../../conexion.php';

    $reporteId = $_POST["reporteId"] ?? '';
    $fecha = $_POST["fecha"] ?? '';
    $hora = $_POST["hora"] ?? '';
    $observaciones = $_POST["observaciones"] ?? '';

    $sql = "
        UPDATE servicioreporte 
        SET activo = 2,
            fecha_solucion = '$fecha',
            horasolucion = '$hora',
            anotaciones = '$observaciones'
        WHERE Id = $reporteId";
    
    $res = mysqli_query($con, $sql);

    if (!$res) {
        die("❌ No se pudo actualizar: " . mysqli_error($con) . "<br>SQL: " . $sql);
    } else {
        header("Location: ../../index.php");
        exit;
    }

    // Cerrar conexión
    mysqli_close($con);
}
?>