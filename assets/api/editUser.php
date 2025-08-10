<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_once '../../conexion.php';

    $usuario = $_POST["usuario"] ?? '';
    $contacto = $_POST["contacto"] ?? '';
    $celular = $_POST["celular"] ?? '';
    $tarjeta = $_POST["tarjeta"] ?? '';

    $sql = "
        UPDATE servicioreporte_usuario 
        SET nombre = '$contacto',
            tarjeta = '$tarjeta',
            telefono = '$celular'
        WHERE id = $usuario";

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