<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_once '../../conexion.php';

    $fecha = new DateTime("now", new DateTimeZone('America/Monterrey'));
    $fecha->modify('-1 hour'); // ajustar manualmente
    $fecha = $fecha->format('Y-m-d H:i:s');

    // Inicializar variables importantes
    $usuario = null;
    $numReporte = null;

    // Validar datos requeridos
    $telefono = $_POST["telefono"] ?? '';
    $nombre = $_POST["nombre"] ?? '';
    $tarjeta_credito = $_POST["tarjeta_credito"] ?? '';
    $banco = $_POST["banco"] ?? 0;

    // Debug: Mostrar valores recibidos
    echo "📊 Valores recibidos:<br>";
    echo "Teléfono: '$telefono'<br>";
    echo "Nombre: '$nombre'<br>";
    echo "Tarjeta: '$tarjeta_credito'<br>";
    echo "Banco: '$banco'<br><br>";

    if (empty($telefono) || empty($nombre)) {
        die("❌ Error: Teléfono y nombre son campos obligatorios");
    }

    // Escapar datos para evitar problemas con comillas
    $telefono = mysqli_real_escape_string($con, $telefono);
    $nombre = mysqli_real_escape_string($con, $nombre);
    $tarjeta_credito = mysqli_real_escape_string($con, $tarjeta_credito);
    $banco = (int) $banco; // Asegurar que sea un entero

    // Primera consulta: Insertar/actualizar usuario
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
    
    // Debug: Mostrar la consulta SQL generada
    echo "🔍 SQL generado:<br>";
    echo "<pre>" . htmlspecialchars($sql) . "</pre><br>";
    
    $res = mysqli_query($con, $sql);
    
    if ($res) {
        $usuario = mysqli_insert_id($con);
        
        // Verificar si realmente obtuvimos un ID válido
        if ($usuario <= 0) {
            // Buscar el ID basado en el teléfono (clave única)
            $sql_select = "SELECT id FROM servicioreporte_usuario WHERE telefono = '$telefono' LIMIT 1";
            $res_select = mysqli_query($con, $sql_select);
            if ($res_select && mysqli_num_rows($res_select) > 0) {
                $row = mysqli_fetch_assoc($res_select);
                $usuario = $row['id'];
            } else {
                die("❌ Error: No se pudo encontrar el usuario después de la inserción");
            }
        }
        
        echo "✅ ID del usuario obtenido: $usuario<br>";
        
    } else {
        die("❌ Error al insertar usuario: " . mysqli_error($con));
    }

    // Verificar que se obtuvo el ID del usuario
    if ($usuario === null || $usuario <= 0) {
        die("❌ Error: No se pudo obtener el ID del usuario");
    }

    // Segunda consulta: Obtener número de reporte
    $sql = "
        SELECT MAX(a.NumReporte) as numReporte
        FROM servicioreporte a
        WHERE a.serviciotiporeporte_id = 0";
    
    $res = mysqli_query($con, $sql);
    
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $numReporte = (int) $row["numReporte"] + 1;
    } else {
        die("❌ Error al obtener número de reporte: " . mysqli_error($con));
    }

    // Verificar que se obtuvo el número de reporte
    if ($numReporte === null) {
        die("❌ Error: No se pudo obtener el número de reporte");
    }

    // Obtener datos del reporte
    $ruta = $_POST["ruta"] ?? 0;
    $descripcion_reporte = $_POST["descripcion_reporte"] ?? '';
    $tipo_falla = $_POST["tipo_falla"] ?? 0;
    $prioridad = $_POST["prioridad"] ?? 0;
    $tipo_devolucion = $_POST["tipo_devolucion"] ?? 0;
    $devolucion = $_POST["devolucion"] ?? 0;
    $fecha_incidencia = $_POST["fecha_incidencia"] ?? '';
    $hora_incidencia = $_POST["hora_incidencia"] ?? '';
    $puntoVentaId = $_POST['punto_venta_id'] ?? 0;

    // Validar datos del reporte
    if (empty($descripcion_reporte) || empty($fecha_incidencia)) {
        die("❌ Error: Descripción del reporte y fecha de incidencia son obligatorios");
    }

    // Tercera consulta: Insertar reporte
    $sql = "
        INSERT INTO servicioreporte 
        (fecha, cliente_id, tiporuta_id, situacion, prioridad, hora, fechacreacion, NumReporte, usuario_id, serviciotipofalla_id, devolucionDinero, tipoDevolucion, servicioreporte_usuario_id)
        VALUES 
        ('$fecha_incidencia', $puntoVentaId, $ruta, '$descripcion_reporte', $prioridad, '$hora_incidencia', '$fecha', $numReporte, 48, $tipo_falla, $devolucion, $tipo_devolucion, $usuario)";
    
    $res = mysqli_query($con, $sql);

    if (!$res) {
        die("❌ Error al insertar reporte: " . mysqli_error($con) . "<br>SQL: " . $sql);
    } else {
        echo "✅ Reporte creado exitosamente con ID de usuario: $usuario y número de reporte: $numReporte";
        // Descomentar la siguiente línea cuando esté funcionando correctamente
        header("Location: ../../index.php");
        exit;
    }

    // Cerrar conexión
    mysqli_close($con);
}
?>