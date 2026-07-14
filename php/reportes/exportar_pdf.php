<?php
/* Exportar PDF - genera un HTML imprimible del reporte */

session_start();
require_once '../../config/database.php';

// obtenemos los parametros
$fechaInicio = isset($_GET['fechaInicio']) ? $_GET['fechaInicio'] : date('Y-m-d', strtotime('-30 days'));
$fechaFin = isset($_GET['fechaFin']) ? $_GET['fechaFin'] : date('Y-m-d');
$tipoReporte = isset($_GET['tipo']) ? $_GET['tipo'] : 'citas';

try {
    // obtenemos primero las estadisticas generales
    $queryCitas = "SELECT COUNT(*) as totalCitas 
                   FROM controlagenda 
                   WHERE DATE(FechaCita) BETWEEN ? AND ?
                   AND EstadoCita != 'Cancelada'";
    $stmtCitas = mysqli_prepare($conexion, $queryCitas);
    mysqli_stmt_bind_param($stmtCitas, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmtCitas);
    $resultCitas = mysqli_stmt_get_result($stmtCitas);
    $totalCitas = mysqli_fetch_assoc($resultCitas)['totalCitas'];

    $queryPacientes = "SELECT COUNT(DISTINCT IdPaciente) as totalPacientes 
                       FROM controlagenda 
                       WHERE DATE(FechaCita) BETWEEN ? AND ?
                       AND EstadoCita = 'Atendida'";
    $stmtPacientes = mysqli_prepare($conexion, $queryPacientes);
    mysqli_stmt_bind_param($stmtPacientes, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmtPacientes);
    $resultPacientes = mysqli_stmt_get_result($stmtPacientes);
    $totalPacientes = mysqli_fetch_assoc($resultPacientes)['totalPacientes'];

    $queryIngresos = "SELECT COALESCE(SUM(Monto), 0) as ingresos 
                      FROM gestorpagos 
                      WHERE DATE(FechaPago) BETWEEN ? AND ?
                      AND EstatusPago = 'Pagado'";
    $stmtIngresos = mysqli_prepare($conexion, $queryIngresos);
    mysqli_stmt_bind_param($stmtIngresos, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmtIngresos);
    $resultIngresos = mysqli_stmt_get_result($stmtIngresos);
    $ingresos = mysqli_fetch_assoc($resultIngresos)['ingresos'];

    // dependiendo del tipo haremos diferentes consultas
    switch ($tipoReporte) {
        case 'citas':
            $tituloReporte = 'Reporte de Citas';
            $query = "SELECT 
                        DATE_FORMAT(ca.FechaCita, '%d/%m/%Y %H:%i') as fecha,
                        cp.NombreCompleto as paciente,
                        cm.NombreCompleto as medico,
                        e.NombreEspecialidad as especialidad,
                        cm.TarifaConsulta as monto,
                        ca.EstadoCita as estado
                      FROM controlagenda ca
                      INNER JOIN controlpacientes cp ON ca.IdPaciente = cp.IdPaciente
                      INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
                      INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
                      WHERE DATE(ca.FechaCita) BETWEEN ? AND ?
                      ORDER BY ca.FechaCita DESC";
            break;

        case 'pacientes':
            $tituloReporte = 'Reporte de Pacientes Atendidos';
            $query = "SELECT 
                        DATE_FORMAT(ca.FechaCita, '%d/%m/%Y %H:%i') as fecha,
                        cp.NombreCompleto as paciente,
                        cm.NombreCompleto as medico,
                        e.NombreEspecialidad as especialidad,
                        cm.TarifaConsulta as monto,
                        ca.EstadoCita as estado
                      FROM controlagenda ca
                      INNER JOIN controlpacientes cp ON ca.IdPaciente = cp.IdPaciente
                      INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
                      INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
                      WHERE DATE(ca.FechaCita) BETWEEN ? AND ?
                      AND ca.EstadoCita = 'Atendida'
                      ORDER BY ca.FechaCita DESC";
            break;

        case 'ingresos':
            $tituloReporte = 'Reporte de Ingresos';
            $query = "SELECT 
                        DATE_FORMAT(gp.FechaPago, '%d/%m/%Y') as fecha,
                        cp.NombreCompleto as paciente,
                        gp.Concepto as concepto,
                        gp.Monto as monto,
                        gp.MetodoPago as metodoPago,
                        gp.EstatusPago as estado
                      FROM gestorpagos gp
                      INNER JOIN controlpacientes cp ON gp.IdPaciente = cp.IdPaciente
                      WHERE DATE(gp.FechaPago) BETWEEN ? AND ?
                      ORDER BY gp.FechaPago DESC";
            break;

        case 'medicos':
            $tituloReporte = 'Reporte de Consultas por Medico';
            $query = "SELECT 
                        DATE_FORMAT(ca.FechaCita, '%d/%m/%Y %H:%i') as fecha,
                        cm.NombreCompleto as medico,
                        e.NombreEspecialidad as especialidad,
                        cp.NombreCompleto as paciente,
                        cm.TarifaConsulta as monto,
                        ca.EstadoCita as estado
                      FROM controlagenda ca
                      INNER JOIN controlpacientes cp ON ca.IdPaciente = cp.IdPaciente
                      INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
                      INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
                      WHERE DATE(ca.FechaCita) BETWEEN ? AND ?
                      AND ca.EstadoCita = 'Atendida'
                      ORDER BY cm.NombreCompleto, ca.FechaCita DESC";
            break;

        default:
            $tituloReporte = 'Reporte General';
            $query = "SELECT 
                        DATE_FORMAT(ca.FechaCita, '%d/%m/%Y %H:%i') as fecha,
                        cp.NombreCompleto as paciente,
                        cm.NombreCompleto as medico,
                        e.NombreEspecialidad as especialidad,
                        cm.TarifaConsulta as monto,
                        ca.EstadoCita as estado
                      FROM controlagenda ca
                      INNER JOIN controlpacientes cp ON ca.IdPaciente = cp.IdPaciente
                      INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
                      INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
                      WHERE DATE(ca.FechaCita) BETWEEN ? AND ?
                      ORDER BY ca.FechaCita DESC";
    }

    // ejecutaremos la consulta
    $stmt = mysqli_prepare($conexion, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // crearemos el HTML del PDF
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 20px;
                font-size: 12px;
            }
            .header {
                text-align: center;
                margin-bottom: 30px;
                border-bottom: 3px solid #00a0e3;
                padding-bottom: 15px;
            }
            .header h1 {
                color: #00a0e3;
                margin: 0;
                font-size: 24px;
            }
            .header h2 {
                color: #666;
                margin: 5px 0;
                font-size: 16px;
            }
            .info {
                margin-bottom: 20px;
                background: #f8f9fa;
                padding: 15px;
                border-radius: 5px;
            }
            .info-row {
                display: inline-block;
                margin-right: 30px;
                margin-bottom: 10px;
            }
            .info-label {
                font-weight: bold;
                color: #00a0e3;
            }
            .estadisticas {
                display: flex;
                justify-content: space-around;
                margin: 20px 0;
                text-align: center;
            }
            .estadistica {
                background: #00a0e3;
                color: white;
                padding: 15px;
                border-radius: 5px;
                min-width: 120px;
            }
            .estadistica h3 {
                margin: 0;
                font-size: 24px;
            }
            .estadistica p {
                margin: 5px 0 0 0;
                font-size: 11px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }
            th {
                background-color: #00a0e3;
                color: white;
                padding: 10px;
                text-align: left;
                font-weight: bold;
            }
            td {
                padding: 8px;
                border-bottom: 1px solid #ddd;
            }
            tr:nth-child(even) {
                background-color: #f8f9fa;
            }
            .badge {
                padding: 4px 8px;
                border-radius: 3px;
                font-size: 10px;
                font-weight: bold;
            }
            .badge-success {
                background-color: #28a745;
                color: white;
            }
            .badge-warning {
                background-color: #ffc107;
                color: #333;
            }
            .badge-danger {
                background-color: #dc3545;
                color: white;
            }
            .footer {
                margin-top: 30px;
                text-align: center;
                color: #666;
                font-size: 10px;
                border-top: 1px solid #ddd;
                padding-top: 10px;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Clinica Lo Mismo Pero Mas Barato</h1>
            <h2>' . $tituloReporte . '</h2>
        </div>
        
        <div class="info">
            <div class="info-row">
                <span class="info-label">Periodo:</span> 
                ' . date('d/m/Y', strtotime($fechaInicio)) . ' - ' . date('d/m/Y', strtotime($fechaFin)) . '
            </div>
            <div class="info-row">
                <span class="info-label">Fecha de Generacion:</span> 
                ' . date('d/m/Y H:i:s') . '
            </div>
        </div>
        
        <div class="estadisticas">
            <div class="estadistica">
                <h3>' . $totalCitas . '</h3>
                <p>Total Citas</p>
            </div>
            <div class="estadistica">
                <h3>' . $totalPacientes . '</h3>
                <p>Pacientes</p>
            </div>
            <div class="estadistica">
                <h3>$' . number_format($ingresos, 2) . '</h3>
                <p>Ingresos</p>
            </div>
        </div>
        
        <table>';

    // agregaremos los encabezados segun el tipo
    if ($tipoReporte === 'ingresos') {
        $html .= '
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Concepto</th>
                    <th>Monto</th>
                    <th>Metodo Pago</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>';
    } else {
        $html .= '
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Medico</th>
                    <th>Especialidad</th>
                    <th>Monto</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>';
    }

    // agregaremos las filas de datos
    while ($fila = mysqli_fetch_assoc($result)) {
        $badgeClass = 'badge-success';
        $estado = isset($fila['estado']) ? $fila['estado'] : '';

        if ($estado === 'Programada' || $estado === 'Pendiente') {
            $badgeClass = 'badge-warning';
        } elseif ($estado === 'Cancelada' || $estado === 'Cancelado') {
            $badgeClass = 'badge-danger';
        }

        $html .= '<tr>';
        $html .= '<td>' . $fila['fecha'] . '</td>';
        $html .= '<td>' . $fila['paciente'] . '</td>';

        if ($tipoReporte === 'ingresos') {
            $html .= '<td>' . $fila['concepto'] . '</td>';
            $html .= '<td>$' . number_format($fila['monto'], 2) . '</td>';
            $html .= '<td>' . $fila['metodoPago'] . '</td>';
        } else {
            $html .= '<td>' . $fila['medico'] . '</td>';
            $html .= '<td>' . $fila['especialidad'] . '</td>';
            $html .= '<td>$' . number_format($fila['monto'], 2) . '</td>';
        }

        $html .= '<td><span class="badge ' . $badgeClass . '">' . $estado . '</span></td>';
        $html .= '</tr>';
    }

    $html .= '
            </tbody>
        </table>
        
        <div class="footer">
            <p>Generado por el Sistema de Gestion de Clinica - ' . date('Y') . '</p>
        </div>
    </body>
    </html>';

    // mostraremos el HTML con opcion de imprimir a PDF
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    echo '<script>
        // esperaremos a que cargue todo y luego mostraremos el dialogo de impresion
        window.onload = function() {
            window.print();
        };
    </script>';
} catch (Exception $e) {
    echo "Error al generar PDF: " . $e->getMessage();
}
