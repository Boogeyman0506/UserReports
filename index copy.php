<?php
require_once 'conexion.php';

$i = 0;
$fecha_creacion = $fecha_efectivo = $fecha_solucion = '<i class="fa-regular fa-calendar-xmark"></i>';
$where = "WHERE A.serviciotiporeporte_id = 0 AND A.activo = 1";

function CalculateDays($date) {
    $startDate = new DateTime($date);
    $now = new DateTime();

    $diff = $startDate->diff($now);
    return $diff->days;
}

function TransformDate($date) {
    setlocale(LC_TIME, 'spanish');   

    $fechaOriginal = $date;
    $fecha = new DateTime($fechaOriginal);

    $dia = $fecha->format('d');
    $mes = strftime('%b', $fecha->getTimestamp());
    $anio = $fecha->format('Y');

    $mesFormateado = ucfirst($mes);

    return "$dia/$mesFormateado/$anio";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $where = "WHERE A.serviciotiporeporte_id = 0";
    
    // Filtro por tipo de fecha y rango de fechas
    $tipo_fecha = $_POST['tipo_fecha'] ?? '';
    $fecha1 = $_POST['fecha1'] ?? '';
    $fecha2 = $_POST['fecha2'] ?? '';
    
    if (!empty($tipo_fecha) && !empty($fecha1) && !empty($fecha2)) {
        $campo_fecha = '';
        switch ($tipo_fecha) {
            case '1':
                $campo_fecha = 'A.fechacreacion';
                break;
            case '3':
                $campo_fecha = 'A.fecha_efectivo';
                break;
            case '4':
                $campo_fecha = 'A.fecha_solucion';
                break;
        }
        
        if (!empty($campo_fecha)) {
            $where .= " AND $campo_fecha BETWEEN '$fecha1' AND '$fecha2'";
        }
    }
    
    // Filtro por cliente
    $cliente = $_POST['cliente'] ?? '';
    if (!empty($cliente)) {
        $cliente = mysqli_real_escape_string($con, $cliente);
        $where .= " AND E.Nombre LIKE '%$cliente%'";
    }
    
    // Filtro por máquina
    $maquina = $_POST['maquina'] ?? '';
    if (!empty($maquina)) {
        $maquina = mysqli_real_escape_string($con, $maquina);
        $where .= " AND B.nombre LIKE '%$maquina%'";
    }
    
    // Filtro por status
    $status = $_POST['status'] ?? '';
    if ($status !== '' && is_numeric($status)) {
        $where .= " AND A.activo = " . (int)$status;
    }
    
    // Filtro por prioridad
    $prioridad = $_POST['prioridad'] ?? '';
    if ($prioridad !== '' && is_numeric($prioridad)) {
        $where .= " AND A.prioridad = " . (int)$prioridad;
    }
    
    // Filtro por ruta
    $ruta = $_POST['ruta'] ?? '';
    if (!empty($ruta)) {
        $ruta = mysqli_real_escape_string($con, $ruta);
        $where .= " AND C.Zona LIKE '%$ruta%'";
    }
}

$sql = "
    SELECT 
        A.Id, A.fecha, A.celular, concat(A.contacto, ' ', A.cPaterno) as contacto, A.situacion, A.fecha_solucion, A.prioridad, A.hora, A.horasolucion, A.fechacreacion, A.NumReporte, 
        A.devolucionDinero, A.tipoDevolucion, A.activo, A.fecha_efectivo, A.fecha_peticionefectivo,
        B.nombre,
        C.Zona,
        D.descripcion,
        E.Nombre as cliente
    FROM servicioreporte A
    LEFT JOIN cliente B ON B.id = A.cliente_id
    LEFT JOIN tiporuta C ON C.Id = A.tiporuta_id
    LEFT JOIN serviciotipofalla D ON D.Id = A.serviciotipofalla_id
    LEFT JOIN clientes E ON E.Id  = B.clientes_id
    $where
    ORDER BY A.Id DESC";
$res = mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de servicio al cliente para gestión de reportes técnicos">
    <title>Servicio al Cliente</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.3.2/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .badge-custom {
            background-color: pink;
            color: black;
        }

        .vibrar {
            animation: pulse 1s infinite !important;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
    </style>
</head>

<body class="bg-light">
    <div class="container-fluid p-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center p-2 bg-white rounded shadow-sm mb-2">
            <h2 class="mb-0 text-primary">
                <i class="fas fa-headset me-2"></i>
                Servicio al cliente
            </h2>
            <a href="http://masven.com.mx/admin7_1/desarrollos/servicio_Tecnco/Reportes/reportesR.php" class="btn btn-outline-success">
                <i class="fa-solid fa-plus"></i>
            </a>
        </div>

        <!-- Filtros -->
        <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
            <div class="container-fluid mb-2 input-group">
                <div class="row g-2 align-items-end">
                    <div class="col-auto">
                        <div class="form-floating">
                            <input 
                                type="text" 
                                class="form-control" 
                                id="cliente" 
                                name="cliente" 
                                placeholder="Cliente"
                                value="<?php echo isset($_POST['cliente']) ? htmlspecialchars($_POST['cliente']) : ''; ?>"
                            >
                            <label for="cliente">Cliente</label>
                        </div>
                    </div>
                    
                    <div class="col-auto">
                        <div class="form-floating">
                            <input 
                                type="text" 
                                class="form-control" 
                                id="maquina" 
                                name="maquina" 
                                placeholder="Punto de venta"
                                value="<?php echo isset($_POST['maquina']) ? htmlspecialchars($_POST['maquina']) : ''; ?>"
                            >
                            <label for="maquina">Punto de venta</label>
                        </div>
                    </div>
                    
                    <div class="col-auto">
                        <div class="form-floating">
                            <select class="form-select" id="status" name="status">
                                <option value="" <?php echo (!isset($_POST['status']) || $_POST['status'] === '') ? 'selected' : ''; ?>>Todos</option>
                                <option value="1" <?php echo (isset($_POST['status']) && $_POST['status'] === '1') ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="2" <?php echo (isset($_POST['status']) && $_POST['status'] === '2') ? 'selected' : ''; ?>>Concluido</option>
                                <option value="3" <?php echo (isset($_POST['status']) && $_POST['status'] === '3') ? 'selected' : ''; ?>>Inconcluso</option>
                                <option value="4" <?php echo (isset($_POST['status']) && $_POST['status'] === '4') ? 'selected' : ''; ?>>Anulado</option>
                                <option value="5" <?php echo (isset($_POST['status']) && $_POST['status'] === '5') ? 'selected' : ''; ?>>En proceso</option>
                            </select>
                            <label for="status">Estado</label>
                        </div>
                    </div>
                    
                    <div class="col-auto">
                        <div class="form-floating">
                            <select class="form-select" id="prioridad" name="prioridad">
                                <option value="" <?php echo (!isset($_POST['prioridad']) || $_POST['prioridad'] === '') ? 'selected' : ''; ?>>Todas</option>
                                <option value="1" <?php echo (isset($_POST['prioridad']) && $_POST['prioridad'] === '1') ? 'selected' : ''; ?>>Urgente</option>
                                <option value="2" <?php echo (isset($_POST['prioridad']) && $_POST['prioridad'] === '2') ? 'selected' : ''; ?>>Alta</option>
                                <option value="3" <?php echo (isset($_POST['prioridad']) && $_POST['prioridad'] === '3') ? 'selected' : ''; ?>>Media</option>
                                <option value="4" <?php echo (isset($_POST['prioridad']) && $_POST['prioridad'] === '4') ? 'selected' : ''; ?>>Baja</option>
                            </select>
                            <label for="prioridad">Prioridad</label>
                        </div>
                    </div>
                    
                    <div class="col-auto">
                        <div class="form-floating">
                            <input 
                                type="text" 
                                class="form-control" 
                                id="ruta" 
                                name="ruta" 
                                placeholder="Ruta"
                                value="<?php echo isset($_POST['ruta']) ? htmlspecialchars($_POST['ruta']) : ''; ?>"
                            >
                            <label for="ruta">Ruta</label>
                        </div>
                    </div>
                    
                    <div class="col-auto">
                        <div class="form-floating">
                            <select class="form-select" id="tipo_fecha" name="tipo_fecha" required>
                                <option value="" <?php echo (!isset($_POST['tipo_fecha']) || $_POST['tipo_fecha'] === '') ? 'selected' : ''; ?>>Seleccionar fecha</option>
                                <option value="1" <?php echo (isset($_POST['tipo_fecha']) && $_POST['tipo_fecha'] === '1') ? 'selected' : ''; ?>>Fecha de creación</option>
                                <option value="3" <?php echo (isset($_POST['tipo_fecha']) && $_POST['tipo_fecha'] === '3') ? 'selected' : ''; ?>>Fecha entrega efectivo</option>
                                <option value="4" <?php echo (isset($_POST['tipo_fecha']) && $_POST['tipo_fecha'] === '4') ? 'selected' : ''; ?>>Fecha solución</option>
                            </select>
                            <label for="tipo_fecha">Tipo Fecha</label>
                        </div>
                    </div>
                    
                    <div class="col-auto">
                        <div class="form-floating">
                            <input 
                                type="date" 
                                class="form-control" 
                                id="fecha1" 
                                name="fecha1"
                                value="<?php echo isset($_POST['fecha1']) ? $_POST['fecha1'] : ''; ?>" 
                                required>
                            <label for="fecha1">Desde</label>
                        </div>
                    </div>

                    <div class="col-auto d-flex flex-column justify-content-center" style="min-height: 58px;">
                        <i class="fa-solid fa-arrow-right text-primary mb-1" style="cursor: pointer;" onclick="CopiarFecha1()" title="Copiar fecha desde"></i>
                        <i class="fa-solid fa-arrow-left text-danger" style="cursor: pointer;" onclick="CopiarFecha2()" title="Copiar fecha hasta"></i>
                    </div>
                    
                    <div class="col-auto">
                        <div class="form-floating">
                            <input 
                                type="date" 
                                class="form-control" 
                                id="fecha2" 
                                name="fecha2"
                                value="<?php echo isset($_POST['fecha2']) ? $_POST['fecha2'] : ''; ?>"  
                                required
                            >
                            <label for="fecha2">Hasta</label>
                        </div>
                    </div>
                    
                    <div class="col-auto d-flex align-items-center">
                        <button type="submit" class="btn btn-outline-primary d-flex align-items-center justify-content-center" style="height: 58px;">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <!-- Tabla -->
        <form method="POST" action="procesar_datos.php">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="example" class="table table-striped table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th class="text-center"><i class="fa-regular fa-square-check"></i></th>
                                    <th class="text-center">Reporte</th>
                                    <th class="text-center" 
                                        data-bs-toggle="popover"
                                        data-bs-trigger="hover"
                                        data-bs-title="Prioridad"
                                        data-bs-html="true"
                                        data-bs-content="<ul class='list-unstyled mb-0'><li><i class='fa-solid fa-bolt text-danger'></i> Urgente</li><li><i class='fa-solid fa-exclamation text-warning'></i> Alta</li><li><i class='fa-solid fa-hourglass-half text-info'></i> Media</li><li><i class='fa-solid fa-minus text-secondary'></i> Baja</li></ul>">
                                        P
                                    </th>
                                    <th class="text-center">Punto venta</th>
                                    <th class="text-center">Falla</th>
                                    <th class="text-center">Ruta</th>
                                    <th class="text-center"><i class="fa-regular fa-hourglass-half"></i></th>
                                    <th class="text-center"><i class="fa-regular fa-address-card"></i></th>
                                    <th class="text-center">Devolucion</th>
                                    <th class="text-center">Fechas</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="tbody">
                                <?php
                                while ($row = mysqli_fetch_assoc($res)) {
                                    $badge_bg = ($row['activo'] == 2) ? 'bg-success' : 'badge-custom';
                                    $vibrar = ($row['prioridad'] == 1) ? 'vibrar' : '';
                                    $i++;

                                    if ($row['fechacreacion'] > '0000-00-00') {
                                        $fecha_creacion = TransformDate($row['fechacreacion']);
                                    }
                                    if ($row['fecha_solucion'] > '0000-00-00') {
                                        $fecha_solucion = TransformDate($row['fecha_solucion']);
                                    }
                                    if ($row['fecha_efectivo'] > '0000-00-00') {
                                        $fecha_efectivo = TransformDate($row['fecha_efectivo']);
                                    }
                                ?>
                                    <tr>
                                        <td class="text-end"><?php echo $i; ?></td>
                                        <td class="text-center">
                                            <?php if ($row['fecha_solucion'] <= '0000-00-00' && $row['tipoDevolucion'] != 2 && $row['fecha_efectivo'] <= '0000-00-00' && $row['fecha_peticionefectivo'] <= '0000-00-00') { ?>
                                                <input type="checkbox" class="form-check-input" name="registros[]" value="<?php echo $row['Id']; ?>">
                                            <?php } ?>
                                        </td>
                                        <td class="text-center <?php echo $vibrar; ?>">
                                            <span class="badge <?php echo $badge_bg; ?>"><?php echo $row['NumReporte']; ?></span>
                                        </td>
                                        <td class="text-center <?php echo $vibrar; ?>" data-order="<?php echo $row['prioridad']; ?>">
                                            <?php
                                            switch ($row['prioridad']) {
                                                case 1:
                                                    echo '<i class="fa-solid fa-bolt-lightning"></i>';
                                                    break;
                                                case 2:
                                                    echo '<i class="fa-solid fa-triangle-exclamation"></i>';
                                                    break;
                                                case 3:
                                                    echo '<i class="fa-solid fa-hourglass-start"></i>';
                                                    break;
                                                case 4:
                                                    echo '<i class="fa-solid fa-minus"></i>';
                                                    break;
                                            }
                                            ?>
                                        </td>
                                        <td
                                            data-bs-toggle="popover"
                                            data-bs-trigger="hover"
                                            data-bs-title="Cliente"
                                            data-bs-html="true"
                                            data-bs-content="<?php echo $row['cliente']; ?>"
                                        >
                                            <?php echo $row['nombre']; ?>
                                        </td>
                                        <td
                                            data-bs-toggle="popover"
                                            data-bs-trigger="hover"
                                            data-bs-title="Descripcion del reporte"
                                            data-bs-html="true"
                                            data-bs-content="<?php echo $row['situacion']; ?>"
                                        >
                                            <?php
                                            echo $row['descripcion'];
                                            ?>
                                        </td>
                                        <td class="text-center"><?php echo $row['Zona']; ?></td>
                                        <td class="text-center">
                                            <?php
                                            $array = explode(" ", $row['fechacreacion']);
                                            echo CalculateDays($array[0]);
                                            ?>
                                        </td>
                                        <td 
                                            data-bs-toggle="popover"
                                            data-bs-trigger="hover"
                                            data-bs-html="true"
                                            data-bs-title="Contacto"
                                            data-bs-content="<?php echo htmlspecialchars("
                                                <ul class='list-unstyled mb-0'>
                                                    <li><i class='fa-solid fa-user me-2'></i>" . $row['contacto'] . "</li>
                                                    <li><i class='fa-brands fa-whatsapp text-success me-2'></i>" . $row['celular'] . "</li>
                                                </ul>
                                            "); ?>">
                                            <?php
                                            $telefono = "52" . $row['celular'];
                                            $mensaje = "Hola, me comunico de Operadora Vending respecto a tu reporte con Folio #" . $row['NumReporte'] . " me gustaria ";

                                            $mensajeCodificado = urlencode($mensaje);
                                            $linkWhatsapp = "https://wa.me/$telefono?text=$mensajeCodificado";
                                            
                                            echo "<a href='$linkWhatsapp' target='_blank'>" . $row['contacto'] . "</a>";
                                            ?>
                                        </td>
                                        <td class="text-end">
                                            <?php
                                            if ($row['devolucionDinero'] > 0) {
                                                echo '$' . number_format($row['devolucionDinero']);
                                            }
                                            ?>
                                        </td>
                                        <td 
                                            class="text-center"
                                            data-bs-toggle="popover"
                                            data-bs-trigger="hover"
                                            data-bs-html="true"
                                            data-bs-title="Fecha:"
                                            data-bs-content="<?php echo htmlspecialchars("
                                                <ul class='list-unstyled mb-0'>
                                                    <li>Creacion: " . $fecha_creacion . "</li>
                                                    <li>Efectivo: " . $fecha_efectivo . "</li>
                                                    <li>Solucion: " . $fecha_solucion . "</li>
                                                </ul>
                                            "); ?>"
                                        >
                                            <i class="fa-regular fa-calendar-days"></i>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($row['activo'] == 1) { ?>
                                                <a href="http://masven.com.mx/admin7_1/desarrollos/servicio_Tecnco/Reportes/reportesR.php?action=concluirR&id=<?php echo $row['Id']; ?>" class="btn btn-outline-primary btn-sm">
                                                    <i class="fa-solid fa-pencil"></i>
                                                </a>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php
                                }
                                mysqli_close($con);
                                ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3">Reportes: <?php echo $i; ?></th>
                                    <th colspan="4" class="text-end fw-bold">Total:</th>
                                    <th class="text-end fw-bold text-success">$<span id="resultado"></span></th>
                                    <th colspan="4"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Botones de acción -->
            <div class="d-flex gap-3 mt-2">
                <button type="submit" class="btn btn-outline-success btn-lg">
                    <i class="fa-solid fa-money-bill"></i>
                </button>
                <a href="pdf.php" class="btn btn-outline-danger btn-lg">
                    <i class="fa-solid fa-file-pdf"></i>
                </a>
            </div>

            <div id="mensaje" class="five"></div>
        </form>
    </div>

    <!-- Scripts en el orden correcto -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.2/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.2/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            // Inicializar Bootstrap tooltips y popovers
            initializeBootstrapComponents();
            
            // Inicializar DataTable
            $('#example').DataTable({
                order: [[2, 'desc']],
                language: {
                    "decimal": "",
                    "emptyTable": "No hay información",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Entradas",
                    "infoEmpty": "Mostrando 0 to 0 of 0 Entradas",
                    "infoFiltered": "(Filtrado de _MAX_ total entradas)",
                    "lengthMenu": "Mostrar _MENU_ Entradas",
                    "loadingRecords": "Cargando...",
                    "processing": "Procesando...",
                    "search": "Buscar:",
                    "zeroRecords": "Sin resultados encontrados",
                    "paginate": {
                        "first": "Primero",
                        "last": "Ultimo",
                        "next": "Siguiente",
                        "previous": "Anterior"
                    }
                },
                responsive: true,
                paging: false,        
                scrollY: '60vh', 
                scrollCollapse: true,
                info: false,
                lengthChange: false,
                autoWidth: false,
                columnDefs: [
                    { orderable: false, targets: [0] },
                    { orderable: false, targets: [1] },
                    { orderable: false, targets: [10] },
                    { orderable: false, targets: [11] }
                ],
            });
            
            // Calcular suma inicial
            sumarColumna();
            fechas();
        });

        // Función para inicializar componentes Bootstrap
        function initializeBootstrapComponents() {
            // Inicializar tooltips
            const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
            [...tooltipTriggerList].forEach(tooltipTriggerEl => {
                new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Inicializar popovers
            const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
            [...popoverTriggerList].forEach(popoverTriggerEl => {
                new bootstrap.Popover(popoverTriggerEl, {
                    html: true,
                    trigger: 'hover focus'
                });
            });
        }

        function sumarColumna() {
            const tabla = document.getElementById('tbody');
            let suma = 0;
            const filas = tabla.getElementsByTagName('tr');
            for (let i = 0; i < filas.length; i++) {
                const celdas = filas[i].getElementsByTagName('td');
                if (celdas.length > 9) {
                    const valorTexto = celdas[9].innerText.replace(/[$,]/g, '');
                    const valor = parseFloat(valorTexto);
                    if (!isNaN(valor)) {
                        suma += valor;
                    }
                }
            }
            document.getElementById('resultado').innerText = suma.toLocaleString('es-MX');
        }

        // Función auxiliar fuera
function formatDate(date) {
    let year = date.getFullYear();
    let month = ("0" + (date.getMonth() + 1)).slice(-2);
    let day = ("0" + date.getDate()).slice(-2);
    return year + "-" + month + "-" + day;
}

function fechas() {
    // Solo establecer fechas por defecto si no hay valores
    const fecha1Input = document.getElementById("fecha1");
    const fecha2Input = document.getElementById("fecha2");
    
    if (!fecha1Input.value) {
        let fechaAnterior = new Date();
        fechaAnterior.setDate(fechaAnterior.getDate() - 30);
        fecha1Input.value = formatDate(fechaAnterior);
    }
    
    if (!fecha2Input.value) {
        let fechaActual = new Date();
        fecha2Input.value = formatDate(fechaActual);
    }
}

        // Copiar fechas
        function CopiarFecha1() {
            document.getElementById('fecha2').value = document.getElementById('fecha1').value;
        }

        function CopiarFecha2() {
            document.getElementById('fecha1').value = document.getElementById('fecha2').value;
        }
    </script>
</body>

</html>