<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_once 'conexion.php';
    
    if (isset($_POST["registros"]) && is_array($_POST["registros"])) {
        $hoy = date('Y-m-d');
        $registrosSeleccionados = $_POST["registros"];
        $contador = count($registrosSeleccionados);
        
        foreach ($registrosSeleccionados as $registroId) {
            $registroId = (int) $registroId;
            $query = "UPDATE servicioreporte SET fecha_peticionefectivo = '$hoy' WHERE Id = $registroId";
            mysqli_query($con, $query);
        }
        
        $mensaje = "El efectivo se ha solicitado con éxito para $contador registro(s).";
        $tipo = "success";
        
    } else {
        $mensaje = "No se recibieron registros seleccionados.";
        $tipo = "error";
    }
    
    // Obtener la URL de referencia o usar una página por defecto
    $url_destino = $_SERVER['HTTP_REFERER'] ?? 'index.php';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Procesando...</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="alert alert-<?php echo ($tipo == 'success') ? 'success' : 'danger'; ?> text-center">
            <h4><?php echo $mensaje; ?></h4>
            <p>Redirigiendo en <span id="countdown">3</span> segundos...</p>
        </div>
    </div>
    
    <script>
        let segundos = 3;
        const countdown = document.getElementById('countdown');
        
        const timer = setInterval(() => {
            segundos--;
            countdown.textContent = segundos;
            
            if (segundos <= 0) {
                clearInterval(timer);
                // Redirigir directamente a la URL
                window.location.href = '<?php echo $url_destino; ?>';
            }
        }, 1000);
    </script>
</body>
</html>
<?php
}
?>