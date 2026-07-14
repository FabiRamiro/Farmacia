<?php
/* Obtener Estadisticas Reportes - estadisticas generales para el modulo de reportes */

session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';

try {
    // obtenemos los parametros de fecha
    $fechaInicio = isset($_GET['fechaInicio']) ? $_GET['fechaInicio'] : date('Y-m-d', strtotime('-30 days'));
    $fechaFin = isset($_GET['fechaFin']) ? $_GET['fechaFin'] : date('Y-m-d');

    // calculamos el total de citas en el rango de fechas
    $queryCitas = "SELECT COUNT(*) as totalCitas 
                   FROM controlagenda 
                   WHERE DATE(FechaCita) BETWEEN ? AND ?
                   AND EstadoCita != 'Cancelada'";
    $stmtCitas = mysqli_prepare($conexion, $queryCitas);
    mysqli_stmt_bind_param($stmtCitas, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmtCitas);
    $resultCitas = mysqli_stmt_get_result($stmtCitas);
    $totalCitas = mysqli_fetch_assoc($resultCitas)['totalCitas'];

    // contamos los pacientes atendidos unicos
    $queryPacientes = "SELECT COUNT(DISTINCT IdPaciente) as totalPacientes 
                       FROM controlagenda 
                       WHERE DATE(FechaCita) BETWEEN ? AND ?
                       AND EstadoCita = 'Atendida'";
    $stmtPacientes = mysqli_prepare($conexion, $queryPacientes);
    mysqli_stmt_bind_param($stmtPacientes, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmtPacientes);
    $resultPacientes = mysqli_stmt_get_result($stmtPacientes);
    $totalPacientes = mysqli_fetch_assoc($resultPacientes)['totalPacientes'];

    // sumamos los ingresos totales
    $queryIngresos = "SELECT COALESCE(SUM(Monto), 0) as ingresos 
                      FROM gestorpagos 
                      WHERE DATE(FechaPago) BETWEEN ? AND ?
                      AND EstatusPago = 'Pagado'";
    $stmtIngresos = mysqli_prepare($conexion, $queryIngresos);
    mysqli_stmt_bind_param($stmtIngresos, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmtIngresos);
    $resultIngresos = mysqli_stmt_get_result($stmtIngresos);
    $ingresos = mysqli_fetch_assoc($resultIngresos)['ingresos'];

    // calculamos la tasa de ocupacion (citas atendidas vs programadas)
    $queryTasaOcupacion = "SELECT 
                           COUNT(CASE WHEN EstadoCita = 'Atendida' THEN 1 END) as citasAtendidas,
                           COUNT(*) as citasTotales
                           FROM controlagenda 
                           WHERE DATE(FechaCita) BETWEEN ? AND ?
                           AND EstadoCita != 'Cancelada'";
    $stmtTasa = mysqli_prepare($conexion, $queryTasaOcupacion);
    mysqli_stmt_bind_param($stmtTasa, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmtTasa);
    $resultTasa = mysqli_stmt_get_result($stmtTasa);
    $dataTasa = mysqli_fetch_assoc($resultTasa);

    $tasaOcupacion = 0;
    if ($dataTasa['citasTotales'] > 0) {
        $tasaOcupacion = round(($dataTasa['citasAtendidas'] / $dataTasa['citasTotales']) * 100, 1);
    }

    // formateamos los ingresos
    $ingresosFormateado = '$' . number_format($ingresos, 0, '.', ',');

    // enviamos la respuesta
    echo json_encode([
        'success' => true,
        'data' => [
            'totalCitas' => $totalCitas,
            'totalPacientes' => $totalPacientes,
            'ingresos' => $ingresosFormateado,
            'ingresosNumerico' => $ingresos,
            'tasaOcupacion' => $tasaOcupacion . '%'
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener estadisticas: ' . $e->getMessage()
    ]);
}
