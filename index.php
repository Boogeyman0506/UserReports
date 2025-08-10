<?php
require_once 'conexion.php';
require_once './assets/cookie.php';

$i = 0;
$fecha_creacion = $fecha_efectivo = $fecha_solucion = '<i class="fa-regular fa-calendar-xmark"></i>';
$where = "WHERE A.serviciotiporeporte_id = 0 AND A.activo = 1";

function CalculateDays($date)
{
    $startDate = new DateTime($date);
    $now = new DateTime();

    $diff = $startDate->diff($now);
    return $diff->days;
}

function TransformDate($date)
{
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
        $where .= " AND A.activo = " . (int) $status;
    }

    // Filtro por prioridad
    $prioridad = $_POST['prioridad'] ?? '';
    if ($prioridad !== '' && is_numeric($prioridad)) {
        $where .= " AND A.prioridad = " . (int) $prioridad;
    }

    // Filtro por ruta
    $ruta = $_POST['ruta'] ?? '';
    if (!empty($ruta)) {
        $ruta = mysqli_real_escape_string($con, $ruta);
        $where .= " AND C.Zona LIKE '%$ruta%'";
    }
}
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .badge-custom {
            background-color: pink;
            color: black;
        }

        .vibrar {
            animation: pulse 1s infinite !important;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }

            100% {
                transform: scale(1);
            }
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
            <!--<a href="http://masven.com.mx/admin7_1/desarrollos/servicio_Tecnco/Reportes/reportesR.php"
                class="btn btn-outline-success">
                <i class="fa-solid fa-plus"></i>
            </a>-->

            <!-- Botón para abrir modal -->
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalCrearReporte">
                <i class="fa-solid fa-plus me-2"></i>Crear Reporte
            </button>
        </div>

        <!-- Filtros -->
        <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
            <div class="container-fluid mb-2 input-group">
                <div class="row g-2 align-items-end">
                    <div class="col-auto">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="cliente" name="cliente" placeholder="Cliente"
                                value="<?php echo isset($_POST['cliente']) ? htmlspecialchars($_POST['cliente']) : ''; ?>">
                            <label for="cliente">Cliente</label>
                        </div>
                    </div>

                    <div class="col-auto">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="maquina" name="maquina"
                                placeholder="Punto de venta"
                                value="<?php echo isset($_POST['maquina']) ? htmlspecialchars($_POST['maquina']) : ''; ?>">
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
                            <input type="text" class="form-control" id="ruta" name="ruta" placeholder="Ruta"
                                value="<?php echo isset($_POST['ruta']) ? htmlspecialchars($_POST['ruta']) : ''; ?>">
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
                            <input type="date" class="form-control" id="fecha1" name="fecha1"
                                value="<?php echo isset($_POST['fecha1']) ? $_POST['fecha1'] : ''; ?>" required>
                            <label for="fecha1">Desde</label>
                        </div>
                    </div>

                    <div class="col-auto d-flex flex-column justify-content-center" style="min-height: 58px;">
                        <i class="fa-solid fa-arrow-right text-primary mb-1" style="cursor: pointer;"
                            onclick="CopiarFecha1()" title="Copiar fecha desde"></i>
                        <i class="fa-solid fa-arrow-left text-danger" style="cursor: pointer;" onclick="CopiarFecha2()"
                            title="Copiar fecha hasta"></i>
                    </div>

                    <div class="col-auto">
                        <div class="form-floating">
                            <input type="date" class="form-control" id="fecha2" name="fecha2"
                                value="<?php echo isset($_POST['fecha2']) ? $_POST['fecha2'] : ''; ?>" required>
                            <label for="fecha2">Hasta</label>
                        </div>
                    </div>

                    <div class="col-auto d-flex align-items-center">
                        <button type="submit"
                            class="btn btn-outline-primary d-flex align-items-center justify-content-center"
                            style="height: 58px;">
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
                                    <th class="text-center" data-bs-toggle="popover" data-bs-trigger="hover"
                                        data-bs-title="Prioridad" data-bs-html="true"
                                        data-bs-content="<ul class='list-unstyled mb-0'><li><i class='fa-solid fa-bolt-lightning'></i> Urgente</li><li><i class='fa-solid fa-exclamation text-warning'></i> Alta</li><li><i class='fa-solid fa-hourglass-half text-info'></i> Media</li><li><i class='fa-solid fa-minus text-secondary'></i> Baja</li></ul>">
                                        P
                                    </th>
                                    <th class="text-center">Punto venta</th>
                                    <th class="text-center">Falla</th>
                                    <th class="text-center">Ruta</th>
                                    <th class="text-center"><i class="fa-regular fa-hourglass-half"></i></th>
                                    <th class="text-center"><i class="fa-regular fa-address-card"></i></th>
                                    <th class="text-center" data-bs-toggle="popover" data-bs-trigger="hover"
                                        data-bs-title="Devolucion" data-bs-html="true"
                                        data-bs-content="<ul class='list-unstyled mb-0'><li><i class='fa-solid fa-money-bill-wave text-success'></i> Efectivo</li><li><i class='fa-solid fa-mobile-screen-button text-primary'></i> Transferencia</li><li><i class='fa-solid fa-handshake'></i> Entrega en persona</li><li><i class='fa-solid fa-building-columns text-secondary'></i> Deposito bancario</li></ul>">
                                        Devolucion
                                    </th>
                                    <th class="text-center">Fechas</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="tbody">
                                <?php
                                $sql = "
                                    SELECT 
                                        A.Id, A.fecha, concat(A.contacto, ' ', A.cPaterno) as contacto, A.situacion, A.fecha_solucion, A.prioridad, A.hora, A.horasolucion, A.fechacreacion, A.NumReporte, 
                                        A.devolucionDinero, A.tipoDevolucion, A.activo, A.fecha_efectivo, A.fecha_peticionefectivo, A.tipoDevolucion, A.servicioreporte_usuario_id,
                                        B.nombre,
                                        C.Zona,
                                        D.descripcion,
                                        E.Nombre as cliente,
                                        IF(a.servicioreporte_usuario_id > 0, F.nombre, concat(A.contacto, ' ', A.cPaterno)) as contacto,
                                        IF(a.servicioreporte_usuario_id > 0, F.telefono, A.celular) as celular,
                                        F.tarjeta,
                                        G.banco
                                    FROM servicioreporte A
                                    LEFT JOIN cliente B ON B.id = A.cliente_id
                                    LEFT JOIN tiporuta C ON C.Id = A.tiporuta_id
                                    LEFT JOIN serviciotipofalla D ON D.Id = A.serviciotipofalla_id
                                    LEFT JOIN clientes E ON E.Id  = B.clientes_id
                                    LEFT JOIN servicioreporte_usuario F on F.id = A.servicioreporte_usuario_id
                                    LEFT JOIN servicioreporte_banco G ON G.id = F.servicioreporte_banco_id
                                    $where
                                    ORDER BY A.Id DESC";
                                $res = mysqli_query($con, $sql);
                                while ($row = mysqli_fetch_assoc($res)) {
                                    $badge_bg = ($row['activo'] == 2) ? 'bg-success' : 'badge-custom';
                                    $vibrar = ($row['prioridad'] == 1) ? 'vibrar' : '';

                                    switch ($row['tipoDevolucion']) {
                                        case 1:
                                            $icono_devolucion = '<i class="fa-solid fa-money-bill-wave text-success"></i>';
                                            break;
                                        case 2:
                                            $icono_devolucion = '<i class="fa-solid fa-mobile-screen-button text-primary"></i>';
                                            break;
                                        case 3:
                                            $icono_devolucion = '<i class="fa-solid fa-handshake"></i>';
                                            break;
                                        case 4:
                                            $icono_devolucion = '<i class="fa-solid fa-building-columns text-secondary"></i>';
                                            break;
                                    }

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
                                            <?php if ($row['fecha_solucion'] <= '0000-00-00' /*&& $row['tipoDevolucion'] != 2 */ && $row['fecha_efectivo'] <= '0000-00-00' && $row['fecha_peticionefectivo'] <= '0000-00-00') { ?>
                                                <input type="checkbox" class="form-check-input" name="registros[]"
                                                    value="<?php echo $row['Id']; ?>">
                                            <?php } ?>
                                        </td>
                                        <td class="text-center <?php echo $vibrar; ?>">
                                            <span
                                                class="badge <?php echo $badge_bg; ?>"><?php echo $row['NumReporte']; ?></span>
                                        </td>
                                        <td class="text-center <?php echo $vibrar; ?>"
                                            data-order="<?php echo $row['prioridad']; ?>">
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
                                        <td data-bs-toggle="popover" data-bs-trigger="hover" data-bs-title="Cliente"
                                            data-bs-html="true" data-bs-content="<?php echo $row['cliente']; ?>">
                                            <?php echo $row['nombre']; ?>
                                        </td>
                                        <td data-bs-toggle="popover" data-bs-trigger="hover"
                                            data-bs-title="Descripcion del reporte" data-bs-html="true"
                                            data-bs-content="<?php echo $row['situacion']; ?>">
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
                                        <td data-bs-toggle="popover" data-bs-trigger="hover" data-bs-html="true"
                                            data-bs-title="Contacto" data-bs-content="<?php echo htmlspecialchars("
                                                <ul class='list-unstyled mb-0'>
                                                    <li><i class='fa-solid fa-user me-2'></i>" . $row['contacto'] . "</li>
                                                    <li><i class='fa-brands fa-whatsapp text-success me-2'></i>" . $row['celular'] . "</li>
                                                    <li><i class='fa-solid fa-credit-card text-primary me-2'></i>" . $row['tarjeta'] . "</li>
                                                    <li><i class='fa-solid fa-building-columns text-info me-2'></i>" . $row['banco'] . "</li>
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
                                                echo '$' . number_format($row['devolucionDinero']) . ' ' . $icono_devolucion;
                                            }
                                            ?>
                                        </td>
                                        <td class="text-center" data-bs-toggle="popover" data-bs-trigger="hover"
                                            data-bs-html="true" data-bs-title="Fecha:" data-bs-content="<?php echo htmlspecialchars("
                                                <ul class='list-unstyled mb-0'>
                                                    <li>Creacion: " . $fecha_creacion . "</li>
                                                    <li>Efectivo: " . $fecha_efectivo . "</li>
                                                    <li>Solucion: " . $fecha_solucion . "</li>
                                                </ul>
                                            "); ?>">
                                            <i class="fa-regular fa-calendar-days"></i>
                                        </td>
                                        <td class="text-center">
                                            <?php /*if ($row['activo'] == 1) { ?>
                                      <a href="http://masven.com.mx/admin7_1/desarrollos/servicio_Tecnco/Reportes/reportesR.php?action=concluirR&id=<?php echo $row['Id']; ?>"
                                          class="btn btn-outline-primary btn-sm">
                                          <i class="fa-solid fa-pencil"></i>
                                      </a>
                                  <?php } */ ?>

                                            <div class="dropdown">
                                                <button class="btn btn-outline-primary dropdown-toggle btn-sm" type="button"
                                                    id="dropdownMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fa-solid fa-gear"></i>
                                                </button>
                                                <ul class="dropdown-menu p-2" aria-labelledby="dropdownMenu">
                                                    <li>
                                                        <span class="btn btn-outline-success btn-sm w-100 mb-1"
                                                            onclick="abrirModalConcluir(this)"
                                                            data-id="<?php echo $row['Id']; ?>"
                                                            data-numreporte="<?php echo $row['NumReporte']; ?>"
                                                            data-cliente="<?php echo htmlspecialchars($row['contacto']); ?>"
                                                            data-maquina="<?php echo htmlspecialchars($row['nombre']); ?>"
                                                            data-falla="<?php echo htmlspecialchars($row['descripcion']); ?>"
                                                            data-tarjeta="<?php echo htmlspecialchars($row['tarjeta']); ?>"
                                                            data-devolucionDinero="<?php echo htmlspecialchars($row['devolucionDinero']); ?>"
                                                            data-tipoDevolucion="<?php echo htmlspecialchars($row['tipoDevolucion']); ?>">
                                                            <i class="fa-solid fa-file-circle-check"></i> Concluir reporte
                                                        </span>
                                                    </li>
                                                    <li>
                                                        <span class="btn btn-outline-primary btn-sm w-100 mb-1"
                                                            onclick="abrirModalUsuario(this)"
                                                            data-usuario="<?php echo $row['servicioreporte_usuario_id']; ?>"
                                                            data-contacto="<?php echo $row['contacto']; ?>"
                                                            data-celular="<?php echo $row['celular']; ?>"
                                                            data-tarjeta="<?php echo $row['tarjeta']; ?>"
                                                            data-banco="<?php echo $row['banco']; ?>">
                                                            <i class="fa-solid fa-user-pen"></i> Editar cliente
                                                        </span>
                                                    </li>
                                                    <li>
                                                        <hr class="dropdown-divider">
                                                    </li>
                                                    <li>
                                                        <button class="btn btn-danger btn-sm w-100" disabled>
                                                            <i class="fa-solid fa-trash-can"></i> Eliminar
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                }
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

    <!-- Modal -->
    <div class="modal fade" id="modalCrearReporte" tabindex="-1" aria-labelledby="modalCrearReporteLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCrearReporteLabel">
                        <i class="fas fa-headset me-2"></i>Crear reporte
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Cerrar"></button>
                </div>

                <form id="formCrearReporte" action="./assets/api/crear_reporte.php" method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-8">
                                <div class="row g-3">
                                    <!-- Datos del Usuario -->
                                    <div class="col-12">
                                        <h6 class="text-primary border-bottom pb-2 mb-3">
                                            <i class="fas fa-user me-2"></i>Datos del Usuario
                                        </h6>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-floating position-relative">
                                            <input type="tel" class="form-control" id="telefono" name="telefono"
                                                placeholder="Teléfono" required maxlength="10" pattern="[0-9]{10}"
                                                autocomplete="off" list="telefonosList">
                                            <label for="telefono">
                                                <i class="fas fa-phone me-2"></i>Teléfono *
                                            </label>
                                            <datalist id="telefonosList">
                                                <!-- Se llenará dinámicamente con AJAX -->
                                            </datalist>
                                        </div>
                                    </div>

                                    <!-- Nombre -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="text" class="form-control" id="nombre" name="nombre"
                                                placeholder="Nombre completo" required>
                                            <label for="nombre">
                                                <i class="fas fa-user me-2"></i>Nombre Completo *
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Tarjeta de Crédito -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="text" class="form-control" id="tarjeta_credito"
                                                name="tarjeta_credito" placeholder="Tarjeta de crédito" maxlength="16"
                                                pattern="[0-9]{16}">
                                            <label for="tarjeta_credito">
                                                <i class="fas fa-credit-card me-2"></i>Tarjeta de Crédito
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Banco -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select class="form-select" id="banco" name="banco">
                                                <option value="">Seleccionar banco</option>
                                                <?php
                                                $sql = "SELECT a.id, a.banco FROM servicioreporte_banco a";
                                                $res = mysqli_query($con, $sql);
                                                while ($row = mysqli_fetch_assoc($res)) {
                                                    ?>
                                                    <option value="<?php echo $row['id']; ?>"><?php echo $row['banco']; ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                            <label for="banco">
                                                <i class="fas fa-university me-2"></i> Banco
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Datos del Reporte -->
                                    <div class="col-12 mt-4">
                                        <h6 class="text-primary border-bottom pb-2 mb-3">
                                            <i class="fas fa-clipboard-list me-2"></i> Datos del Reporte
                                        </h6>
                                    </div>

                                    <!-- Punto de Venta -->
                                    <div class="col-md-6">
                                        <div class="form-floating position-relative">
                                            <input type="text" class="form-control" id="punto_venta" name="punto_venta"
                                                placeholder="Punto de venta" required autocomplete="off"
                                                list="puntoVentaList">
                                            <label for="punto_venta">
                                                <i class="fas fa-store me-2"></i>Punto de Venta *
                                            </label>
                                            <datalist id="puntoVentaList">
                                                <!-- Se llenará dinámicamente con AJAX -->
                                            </datalist>
                                            <input type="hidden" id="punto_venta_id" name="punto_venta_id" value="">
                                        </div>
                                    </div>

                                    <!-- Tipo de Falla -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select class="form-select" id="ruta_modal" name="ruta" required>
                                                <option value="">Seleccionar ruta</option>
                                                <?php
                                                $sql = "select Id, Zona from tiporuta where activo = 1 order by Zona asc";
                                                $res = mysqli_query($con, $sql);
                                                while ($row = mysqli_fetch_assoc($res)) {
                                                    ?>
                                                    <option value="<?php echo $row['Id']; ?>"><?php echo $row['Zona']; ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                            <label for="ruta_modal">
                                                <i class="fas fa-route me-2"></i> Ruta *
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Descripción del Reporte -->
                                    <div class="col-12">
                                        <div class="form-floating">
                                            <textarea class="form-control" id="descripcion_reporte"
                                                name="descripcion_reporte"
                                                placeholder="Descripción detallada del reporte" style="height: 100px"
                                                required></textarea>
                                            <label for="descripcion_reporte">
                                                <i class="fas fa-file-alt me-2"></i> Descripción del Reporte *
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Tipo de Falla -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select class="form-select" id="tipo_falla" name="tipo_falla" required>
                                                <option value="">Seleccionar tipo de falla</option>
                                                <?php
                                                $sql = "select a.Id, a.descripcion from serviciotipofalla a where a.status = 1 order by a.descripcion asc";
                                                $res = mysqli_query($con, $sql);
                                                while ($row = mysqli_fetch_assoc($res)) {
                                                    ?>
                                                    <option value="<?php echo $row['Id']; ?>">
                                                        <?php echo utf8_encode($row['descripcion']); ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                            <label for="tipo_falla">
                                                <i class="fas fa-exclamation-triangle me-2"></i> Tipo de Falla *
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Prioridad -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select class="form-select" id="prioridad" name="prioridad" required>
                                                <option value="">Seleccionar prioridad</option>
                                                <option value="1">Urgente</option>
                                                <option value="2">Alta</option>
                                                <option value="3">Media</option>
                                                <option value="4">Baja</option>
                                            </select>
                                            <label for="prioridad">
                                                <i class="fas fa-flag me-2"></i> Prioridad *
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Tipo de Devolución -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select class="form-select" id="tipo_devolucion" name="tipo_devolucion">
                                                <option value="">Sin devolución</option>
                                                <?php
                                                $sql = "select a.id, a.devolucion from servicioreporte_tipodevolucion a where a.estado = 1";
                                                $res = mysqli_query($con, $sql);
                                                while ($row = mysqli_fetch_assoc($res)) {
                                                    ?>
                                                    <option value="<?php echo $row['id']; ?>">
                                                        <?php echo utf8_encode($row['devolucion']); ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                            <label for="tipo_devolucion">
                                                <i class="fas fa-exchange-alt me-2"></i> Tipo de Devolución
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Devolución -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="number" class="form-control" id="devolucion" name="devolucion"
                                                placeholder="0.00" min="0" step="0.01">
                                            <label for="devolucion">
                                                <i class="fas fa-dollar-sign me-2"></i> Devolución
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Fecha de Incidencia -->
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="date" class="form-control" id="fecha_incidencia"
                                                name="fecha_incidencia" required>
                                            <label for="fecha_incidencia">
                                                <i class="fas fa-calendar me-2"></i> Fecha de Incidencia *
                                            </label>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input type="time" class="form-control" id="hora_incidencia"
                                                name="hora_incidencia" required>
                                            <label for="hora_incidencia">
                                                <i class="fa-solid fa-clock"></i> Hora de Incidencia *
                                            </label>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <div class="col-4">
                                <h6 class="text-primary border-bottom pb-2 mb-3">
                                    <i class="fas fa-history me-2"></i>Historial de Reportes
                                </h6>
                                <div class="lista-reportes-container" style="max-height: 500px; overflow-y: auto;">
                                    <ul class="list-group list-group-flush" id="listaReportesModal">
                                        <!-- Los reportes se cargarán aquí -->
                                    </ul>
                                </div>

                                <canvas id="chartHistorial" height="200"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancelar
                        </button>
                        <button type="submit" id="createReport" class="btn btn-primary" disabled>
                            <i class="fas fa-save me-2"></i>Crear Reporte
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para concluir reporte -->
    <div class="modal fade" id="modalConcluirReporte" tabindex="-1" aria-labelledby="modalConcluirReporteLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalConcluirReporteLabel">Concluir Reporte #<span
                            id="NumReporte"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formConcluirReporte" action="./assets/api/completeReport.php" method="POST">
                        <input type="hidden" id="reporteId" name="reporteId">
                        <div class="row">
                            <div class="col-6">
                                Cliente <br>
                                <strong><span id="Cliente"></span></strong><br><br>

                                Punto de venta: <br>
                                <strong><span id="Maquina"></span></strong><br><br>

                                Falla: <br>
                                <strong><span id="Falla"></span></strong><br><br>

                                Devolucion: <br>
                                <strong>$<span id="devolucionDinero"></span> <span
                                        id="tipoDevolucion"></span></strong><br><br>

                                <div id="contenedorTarjeta">
                                    <object id="svgTarjeta" type="image/svg+xml" data="./assets/img/ov_card.svg"
                                        width="400" height="250"></object>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label for="fecha" class="form-label">Fecha:</label>
                                        <input type="date" class="form-control" id="fecha" name="fecha" required>
                                    </div>

                                    <div class="col-6">
                                        <label for="hora" class="form-label">Hora:</label>
                                        <input type="time" class="form-control" id="hora" name="hora"
                                            required></textarea>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="observaciones" class="form-label">Observaciones:</label>
                                    <textarea class="form-control" id="observaciones" name="observaciones"
                                        rows="3"></textarea>
                                </div>

                                <button type="submit" class="btn btn-success">Guardar cambios</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para usuario -->
    <div class="modal fade" id="modalUsuario" tabindex="-1" aria-labelledby="modalUsuarioLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalUsuarioLabel">Edicion de usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarUsuario" action="./assets/api/editUser.php" method="POST">
                        <input type="hidden" id="usuario" name="usuario">

                        <div class="col-6">
                            <div class="row mb-3">
                                <label for="usuario" class="form-label">Usuario:</label>
                                <input type="text" class="form-control" id="contacto" name="contacto" required>
                            </div>

                            <div class="row mb-3">
                                <label for="usuario" class="form-label">Celular:</label>
                                <input type="text" class="form-control" id="celular" name="celular" required>
                            </div>

                            <div class="row mb-3">
                                <label for="usuario" class="form-label">Tarjeta:</label>
                                <input type="text" class="form-control" id="tarjeta" name="tarjeta">
                            </div>

                            <div class="row mb-3">
                                <label for="usuario" class="form-label">Banco:</label>
                                <input type="text" class="form-control" id="banco" name="banco" disabled>
                            </div>

                            <button type="submit" class="btn btn-success">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Scripts en el orden correcto -->
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.datatables.net/2.3.2/js/dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/2.3.2/js/dataTables.bootstrap5.min.js"></script>

        <script>
            console.log(document.cookie);
            $(document).ready(function () {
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

                // Btn para guardar
                const form = document.getElementById('formCrearReporte');
                const submitButton = document.getElementById('createReport');

                // Validar campos y habilitar/deshabilitar botón
                function verificarFormulario() {
                    submitButton.disabled = !form.checkValidity();
                }

                // Escuchar eventos en campos del formulario
                const campos = form.querySelectorAll('input, select, textarea');
                campos.forEach(campo => {
                    campo.addEventListener('input', verificarFormulario);
                    campo.addEventListener('change', verificarFormulario);
                });

                // Validación inicial al cargar
                verificarFormulario();

                // Al enviar el formulario, deshabilitar el botón para evitar reenvíos
                form.addEventListener('submit', function () {
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Enviando...';
                });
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

            // ==================== Buscar por telefono ====================
            document.getElementById('telefono').addEventListener('input', function () {
                const query = this.value;
                if (query.length >= 3) {
                    buscarTelefonos(query);
                    buscarReportesPorTelefonos(query);
                } else {
                    // Limpiar la lista de reportes si hay menos de 3 caracteres
                    document.getElementById('listaReportesModal').innerHTML = '';
                }
            });

            document.getElementById('telefono').addEventListener('change', function () {
                const telefono = this.value;
                if (telefono.length === 10) {
                    buscarUsuarioCompleto(telefono);
                }
            });

            function buscarTelefonos(query) {
                fetch(`./assets/api/autocompletePhone.php?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        const datalist = document.getElementById('telefonosList');
                        datalist.innerHTML = '';
                        data.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.telefono;
                            option.textContent = `${item.telefono} - ${item.nombre}`;
                            datalist.appendChild(option);
                        });
                    })
                    .catch(error => console.error('Error:', error));
            }

            // Función actualizada con mejor manejo de errores
            function buscarReportesPorTelefonos(query) {
                fetch(`./assets/api/getReportsByPhone.php?q=${encodeURIComponent(query)}`)
                    .then(response => {
                        // Verificar si la respuesta es exitosa
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        const listaReportes = document.getElementById('listaReportesModal');
                        listaReportes.innerHTML = '';

                        // Verificar si data es un array
                        if (!Array.isArray(data)) {
                            console.error('La respuesta no es un array:', data);

                            // Si hay un error en la respuesta
                            if (data && data.error) {
                                listaReportes.innerHTML = `
                                <li class="list-group-item text-danger text-center small">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    ${data.mensaje || 'Error al cargar los reportes'}
                                </li>
                            `;
                                return;
                            }

                            // Si no es un array y no es un error conocido
                            listaReportes.innerHTML = `
                            <li class="list-group-item text-warning text-center small">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                Formato de respuesta inesperado
                            </li>`;
                            return;
                        }

                        // Si el array está vacío
                        if (data.length === 0) {
                            listaReportes.innerHTML = `
                            <li class="list-group-item text-center text-muted small">
                                <i class="fas fa-info-circle me-2"></i>
                                No se encontraron reportes previos
                            </li>
                        `;
                            return;
                        }

                        // Título con contador
                        const titulo = document.createElement('li');
                        titulo.className = 'list-group-item bg-light';
                        titulo.innerHTML = `<small class="text-muted">Encontramos ${data.length} reporte(s) por teléfono que coinciden.</small>`;
                        listaReportes.appendChild(titulo);

                        // Procesar cada reporte
                        data.forEach(item => {
                            const li = document.createElement('li');
                            li.className = 'list-group-item list-group-item-action p-2';

                            // Determinar el estado y clase CSS con validación
                            const badge_bg = (item.statusReport == 2) ? 'bg-success' : 'badge-custom';
                            const statusMachine = (item.activo == 1) ? 'text-dark' : 'text-secondary';

                            const statusIcon = (item.statusReport == 1) ? 'fa-check-circle' : 'fa-times-circle';

                            // Construir el contenido del li con valores por defecto
                            li.innerHTML = `
                            <div class="d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge ${badge_bg} badge-sm">
                                    ${item.NumReporte || 'N/A'}
                                    </span>

                                    <span class="${item.nombre}">
                                    ${item.nombre || 'Sin cliente'}
                                    </span>
                                </div>
                                <small class="text-muted d-block">
                                    <i class="fas fa-user me-1"></i>${item.user || 'Sin usuario'}
                                </small>
                                <small class="text-primary d-block">
                                    <i class="fas fa-tools me-1"></i>${item.descripcion || 'Sin descripción'}
                                </small>
                                <small class="text-info d-block mt-1">
                                    <i class="fas fa-comment me-1"></i>${item.situacion || 'Sin detalles'}
                                </small>
                            </div>
                        `;

                            // Agregar efecto hover
                            li.addEventListener('mouseenter', function () {
                                this.classList.add('shadow-sm');
                            });
                            li.addEventListener('mouseleave', function () {
                                this.classList.remove('shadow-sm');
                            });

                            listaReportes.appendChild(li);
                        });
                    })
                    .catch(error => {
                        console.error('Error al buscar reportes:', error);
                        const listaReportes = document.getElementById('listaReportesModal');
                        listaReportes.innerHTML = `
                <li class="list-group-item text-danger text-center small">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Error al cargar los reportes
                    <br>
                    <small>${error.message}</small>
                </li>`;
                    });
            }

            function buscarUsuarioCompleto(telefono) {
                fetch(`./assets/api/autocompletePhone.php?q=${encodeURIComponent(telefono)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.length > 0) {
                            const usuario = data[0]; // Tomar el primer resultado
                            document.getElementById('nombre').value = usuario.nombre || '';
                            document.getElementById('tarjeta_credito').value = usuario.tarjeta || '';
                            document.getElementById('banco').value = usuario.banco || '';
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }

            // =================== Buscar punto de venta ===================
            let maquinasData = [];

            document.getElementById('punto_venta').addEventListener('input', function () {
                const query = this.value;

                // Limpiar el ID cuando el usuario está escribiendo
                document.getElementById('punto_venta_id').value = '';

                if (query.length >= 3) {
                    buscarPuntoVenta(query);
                }
            });

            // Evento cuando selecciona un punto de venta del datalist
            document.getElementById('punto_venta').addEventListener('change', function () {
                const puntoVentaNombre = this.value;

                // Buscar el ID correspondiente al nombre seleccionado
                const maquinaSeleccionada = maquinasData.find(item => item.machineName === puntoVentaNombre);

                if (maquinaSeleccionada) {
                    // Guardar el ID en el campo oculto
                    document.getElementById('punto_venta_id').value = maquinaSeleccionada.machineId;

                    // Si necesitas buscar la ruta
                    if (puntoVentaNombre.length >= 2) {
                        buscarRutaPorPuntoVenta(puntoVentaNombre);
                    }

                    cargarGraficoHistorial(maquinaSeleccionada.machineId);
                    console.log(maquinaSeleccionada.machineId);

                }
            });

            function buscarPuntoVenta(query) {
                fetch(`./assets/api/autocompleteMachine.php?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        maquinasData = data;
                        const datalist = document.getElementById('puntoVentaList');
                        datalist.innerHTML = '';
                        data.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.machineName;
                            // No necesitas mostrar el ID en el texto del option
                            datalist.appendChild(option);
                        });
                    })
                    .catch(error => console.error('Error:', error));
            }

            function buscarRutaPorPuntoVenta(puntoVenta) {
                const maquina = maquinasData.find(item => item.machineName === puntoVenta);

                if (maquina && maquina.typeRoute) {
                    const selectRuta = document.getElementById('ruta_modal');

                    if (selectRuta) {
                        selectRuta.value = maquina.typeRoute;
                    }
                }
            }

            let chartHistorial = null;

            function cargarGraficoHistorial(cliente_id) {
                fetch(`./assets/api/getReportsChart.php?id=${cliente_id}`)
                    .then(res => res.json())
                    .then(data => {
                        if (!Array.isArray(data)) return;

                        const labels = data.map(item => item.fecha);
                        const dataCreacion = data.map(item => item.creacion);
                        const dataSolucion = data.map(item => item.solucion);

                        const chartData = {
                            labels: labels,
                            datasets: [
                                {
                                    label: 'Reportes creados',
                                    data: dataCreacion,
                                    borderColor: 'rgba(75, 192, 192, 1)',
                                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                                    tension: 0.4
                                },
                                {
                                    label: 'Reportes solucionados',
                                    data: dataSolucion,
                                    borderColor: 'rgba(153, 102, 255, 1)',
                                    backgroundColor: 'rgba(153, 102, 255, 0.2)',
                                    tension: 0.4
                                }
                            ]
                        };

                        const config = {
                            type: 'line',
                            data: chartData,
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: {
                                        position: 'top',
                                    },
                                    title: {
                                        display: true,
                                        text: 'Historial de reportes (15 días)'
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: {
                                            precision: 0
                                        }
                                    }
                                }
                            }
                        };

                        const ctx = document.getElementById('chartHistorial').getContext('2d');

                        if (chartHistorial !== null) {
                            chartHistorial.destroy();
                        }

                        chartHistorial = new Chart(ctx, config);
                    })
                    .catch(error => console.error('Error al cargar el gráfico:', error));
            }


            // Habilitar/deshabilitar tipo de devolución según el monto
            document.getElementById('devolucion').addEventListener('input', function () {
                const tipoDevolucion = document.getElementById('tipo_devolucion');
                if (this.value && parseFloat(this.value) > 0) {
                    tipoDevolucion.required = true;
                    tipoDevolucion.parentElement.classList.add('was-validated');
                } else {
                    tipoDevolucion.required = false;
                    tipoDevolucion.value = '';
                }
            });

            function abrirModalConcluir(button) {
                document.getElementById('reporteId').value = button.getAttribute('data-id');
                document.getElementById('NumReporte').innerText = button.getAttribute('data-numreporte');
                document.getElementById('Cliente').innerText = button.getAttribute('data-cliente');
                document.getElementById('Maquina').innerText = button.getAttribute('data-maquina');
                document.getElementById('Falla').innerText = button.getAttribute('data-falla');
                document.getElementById('devolucionDinero').innerText = button.getAttribute('data-devolucionDinero');

                // Seleccionar y mostrar icono según tipo de devolución
                const tipoDevolucion = button.getAttribute('data-tipoDevolucion');
                let icono_devolucion = '';

                switch (tipoDevolucion) {
                    case '1':
                        icono_devolucion = '<i class="fa-solid fa-money-bill-wave text-success"></i>';
                        break;
                    case '2':
                        icono_devolucion = '<i class="fa-solid fa-mobile-screen-button text-primary"></i>';
                        break;
                    case '3':
                        icono_devolucion = '<i class="fa-solid fa-handshake"></i>';
                        break;
                    case '4':
                        icono_devolucion = '<i class="fa-solid fa-building-columns text-secondary"></i>';
                        break;
                    default:
                        icono_devolucion = '<i class="fa-solid fa-question-circle text-muted"></i>';
                        break;
                }

                document.getElementById('tipoDevolucion').innerHTML = icono_devolucion;

                const tarjetaRaw = button.getAttribute('data-tarjeta')?.trim();
                let tarjeta;

                if (tarjetaRaw && tarjetaRaw.length === 16) {
                    tarjeta = formatearTarjeta(tarjetaRaw);
                } else {
                    tarjeta = tarjetaRaw;
                }

                const contenedor = document.getElementById('contenedorTarjeta');
                const obj = document.getElementById('svgTarjeta');

                if (!tarjetaRaw) {
                    contenedor.style.display = 'none';
                } else {
                    contenedor.style.display = 'block';

                    if (obj.contentDocument && obj.contentDocument.readyState === "complete") {
                        const svgDoc = obj.contentDocument;
                        const numero = svgDoc.getElementById("numeroTarjeta");
                        if (numero) numero.textContent = tarjeta;
                    } else {
                        obj.addEventListener("load", function handler() {
                            const svgDoc = obj.contentDocument;
                            const numero = svgDoc.getElementById("numeroTarjeta");
                            if (numero) numero.textContent = tarjeta;
                            obj.removeEventListener("load", handler);
                        });
                    }
                }

                const modal = new bootstrap.Modal(document.getElementById('modalConcluirReporte'));
                modal.show();
            }

            function formatearTarjeta(numero) {
                return numero.replace(/\s+/g, '').replace(/(.{4})/g, '$1 ').trim();
            }

            // Usariuo
            function abrirModalUsuario(button) {
                document.getElementById('usuario').value = button.getAttribute('data-usuario');
                document.getElementById('contacto').value = button.getAttribute('data-contacto');
                document.getElementById('celular').value = button.getAttribute('data-celular');
                document.getElementById('tarjeta').value = button.getAttribute('data-tarjeta');
                document.getElementById('banco').value = button.getAttribute('data-banco');

                const modal = new bootstrap.Modal(document.getElementById('modalUsuario'));
                modal.show();
            }

        </script>
</body>

</html>