<?php
require('conexion.php');

$hoy = date('Y-m-d');

// Query
$sql = "
    SELECT 
        A.fecha, A.tiporuta_id, A.contacto, A.celular, A.situacion, A.Id, A.NumReporte, devolucionDinero,
        A.cPaterno, A.cMaterno,
        B.nombre,
        C.Zona
    FROM servicioreporte A
    INNER JOIN cliente B ON A.cliente_id = B.id
    INNER JOIN tiporuta C ON A.tiporuta_id = C.Id
    WHERE A.fecha_efectivo = '$hoy'";
$res = mysqli_query($con, $sql);

// Verificar si hay resultados
$total_registros = mysqli_num_rows($res);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Servicio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            @page {
                size: landscape;
                margin: 8mm;
            }
            
            body { 
                font-size: 8px; 
            }
            
            .no-print { 
                display: none !important; 
            }
            
            .page-break {
                page-break-before: always;
            }
            
            .card {
                border: 1px solid #000 !important;
                margin-bottom: 3px !important;
                box-shadow: none !important;
            }
        }
        
        .report-card {
            border: 1px solid #333;
            margin-bottom: 8px;
            height: 140px;
            font-size: 9px;
        }
        
        .field-row {
            border-bottom: 1px solid #ddd;
            padding: 1px 3px;
            height: 18px;
            display: flex;
            align-items: center;
            font-size: 8px;
        }
        
        .field-label {
            font-weight: bold;
            min-width: 60px;
            font-size: 8px;
        }
        
        .field-value {
            flex: 1;
            font-size: 8px;
        }
        
        .no-results {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        
        .no-results i {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 20px;
        }
        
        @media screen {
            .report-card {
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3 no-print">
            <h4>Reporte de Servicios - <?php echo date('d/m/Y', strtotime($hoy)); ?></h4>
            <div>
                <span class="badge bg-info me-2"><?php echo $total_registros; ?> registro(s)</span>
                <button class="btn btn-primary" onclick="window.print()" <?php echo ($total_registros == 0) ? 'disabled' : ''; ?>>
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </div>
        
        <?php if ($total_registros == 0) { ?>
            <!-- Mensaje cuando no hay resultados -->
            <div class="no-results">
                <i class="fas fa-inbox"></i>
                <h3>No se puede generar el PDF</h3>
                <p class="lead">No hay reportes de servicio para la fecha: <strong><?php echo date('d/m/Y', strtotime($hoy)); ?></strong></p>
                <p class="text-muted">Verifica que finanza haya hehco la entrega de las devoluciones.</p>
                <a href="javascript:history.back()" class="btn btn-danger">
                    <i class="fas fa-arrow-left"></i> Regresar
                </a>
            </div>
        <?php } else { ?>
            <!-- Mostrar reportes cuando hay resultados -->
            <?php 
            $contador = 0;
            $contador_filas = 0;
            $primera_pagina = true;
            
            while ($row = mysqli_fetch_assoc($res)) {
                // Iniciar nueva fila cada 2 reportes
                if ($contador % 2 == 0) {
                    // Salto de página cada 6 filas (12 reportes)
                    if ($contador_filas > 0 && $contador_filas % 6 == 0) {
                        echo '</div><div class="page-break"></div>';
                        $primera_pagina = false;
                    }
                    echo '<div class="row">';
                    $contador_filas++;
                }
            ?>
                <div class="col-6">
                    <div class="card report-card">
                        <div class="card-body p-1">
                            <!-- Fecha incidente y conclusión -->
                            <div class="field-row">
                                <span class="field-label">Fecha inc:</span>
                                <span class="field-value"><?php echo date('d/m/Y', strtotime($row['fecha'])); ?></span>
                                <span class="field-label">Fecha conc:</span>
                                <span class="field-value">_______</span>
                            </div>
                            
                            <!-- Máquina y Ruta -->
                            <div class="field-row">
                                <span class="field-label">Máquina:</span>
                                <span class="field-value"><?php echo substr($row['nombre'], 0, 18); ?></span>
                                <span class="field-label">Ruta:</span>
                                <span class="field-value"><?php echo substr($row['Zona'], 0, 12); ?></span>
                            </div>
                            
                            <!-- Afectado y Teléfono -->
                            <div class="field-row">
                                <span class="field-label">Afectado:</span>
                                <span class="field-value"><?php echo substr($row['contacto'] . ' ' . $row['cPaterno'], 0, 16); ?></span>
                                <span class="field-label">Tel:</span>
                                <span class="field-value"><?php echo $row['celular']; ?></span>
                            </div>
                            
                            <!-- Incidencia línea 1 -->
                            <div class="field-row">
                                <span class="field-label">Incidencia:</span>
                                <span class="field-value"><?php echo substr($row['situacion'], 0, 35); ?></span>
                            </div>
                            
                            <!-- Incidencia línea 2 -->
                            <div class="field-row">
                                <span class="field-value"><?php echo substr($row['situacion'], 35, 45); ?></span>
                            </div>
                            
                            <!-- Monto, Firma cliente y Número de reporte -->
                            <div class="field-row">
                                <span class="field-label">Monto:</span>
                                <span class="field-value">$<?php echo $row['devolucionDinero']; ?></span>
                                <span class="field-label">F.cli:</span>
                                <span class="field-value">____</span>
                                <span class="field-label">#Rep:</span>
                                <span class="field-value"><?php echo $row['NumReporte']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php 
                $contador++;
                // Cerrar fila cada 2 reportes
                if ($contador % 2 == 0) {
                    echo '</div>';
                }
            } 
            
            // Cerrar la última fila si quedó abierta
            if ($contador % 2 != 0) {
                echo '</div>';
            }
            ?>
        <?php } ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>