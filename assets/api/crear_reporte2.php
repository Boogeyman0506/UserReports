<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_once '../../conexion.php';

    $fecha = new DateTime("now", new DateTimeZone('America/Monterrey'));
    $fecha->modify('-1 hour'); // ajustar manualmente
    $fecha = $fecha->format('Y-m-d H:i:s');

    $telefono = $_POST["telefono"] ?? 0;
    $nombre = $_POST["nombre"] ?? 0;
    $tarjeta_credito = $_POST["tarjeta_credito"] ?? 0;
    $banco = $_POST["banco"] ?? 0;

    $sql = "
        INSERT INTO servicioreporte_usuario 
            (telefono, nombre, tarjeta, servicioreporte_banco_id)
        VALUES 
            ('$telefono', '$nombre', '$tarjeta_credito', $banco)
        ON DUPLICATE KEY UPDATE
            id = LAST_INSERT_ID(id),
            nombre = VALUES(nombre),
            tarjeta = VALUES(tarjeta),
            servicioreporte_banco_id = VALUES(servicioreporte_banco_id)";
    $res = mysqli_query($con, $sql);
    if ($res) {
        $usuario = mysqli_insert_id($con);
    }

    $sql = "
        SELECT MAX(a.NumReporte) as numReporte
        FROM servicioreporte a
        WHERE a.serviciotiporeporte_id = 0";
    $res = mysqli_query($con, $sql);
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $numReporte = (int) $row["numReporte"] + 1;
    }

    $ruta = $_POST["ruta"] ?? 0;
    $descripcion_reporte = $_POST["descripcion_reporte"] ?? 0;
    $tipo_falla = $_POST["tipo_falla"] ?? 0;
    $prioridad = $_POST["prioridad"] ?? 0;
    $tipo_devolucion = $_POST["tipo_devolucion"] ?? 0;
    $devolucion = $_POST["devolucion"] ?? 0;
    $fecha_incidencia = $_POST["fecha_incidencia"] ?? 0;
    $hora_incidencia = $_POST["hora_incidencia"] ?? 0;
    $puntoVentaId = $_POST['punto_venta_id'] ?? 0;

    $sql = "
        INSERT INTO servicioreporte (fecha, cliente_id, tiporuta_id, situacion, prioridad, hora, fechacreacion, NumReporte, usuario_id, serviciotipofalla_id, devolucionDinero, tipoDevolucion, servicioreporte_usuario_id)
        VALUES ('$fecha_incidencia', $puntoVentaId, $ruta, '$descripcion_reporte', $prioridad, '$hora_incidencia', '$fecha', $numReporte, 48, $tipo_falla, $devolucion, $tipo_devolucion, $usuario)";
    $res = mysqli_query($con, $sql);

    if (!$res) {
        die("❌ Error al insertar: " . mysqli_error($con) . "<br>SQL: " . $sql);
    } else {
        header("Location: ../../index.php");
        exit;
    }
}