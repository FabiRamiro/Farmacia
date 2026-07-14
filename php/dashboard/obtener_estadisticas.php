<?php
/* Obtener Estadisticas - devuelve las estadisticas generales para el dashboard */

header('Content-Type: application/json; charset=utf-8');
require_once '../../config/database.php';

try {
    // contamos el total de pacientes activos
    $queryPacientes = "SELECT COUNT(*) as total FROM controlpacientes WHERE Estatus = 1";
    $resultPacientes = mysqli_query($conexion, $queryPacientes);
    $totalPacientes = mysqli_fetch_assoc($resultPacientes)['total'];

    // contamos las citas de hoy
    $hoy = date('Y-m-d');
    $queryCitasHoy = "SELECT COUNT(*) as total FROM controlagenda 
                      WHERE DATE(FechaCita) = '$hoy' 
                      AND EstadoCita IN ('Programada', 'En Proceso')";
    $resultCitasHoy = mysqli_query($conexion, $queryCitasHoy);
    $citasHoy = mysqli_fetch_assoc($resultCitasHoy)['total'];

    // contamos el total de medicos activos
    $queryMedicos = "SELECT COUNT(*) as total FROM controlmedicos WHERE Estatus = 1";
    $resultMedicos = mysqli_query($conexion, $queryMedicos);
    $totalMedicos = mysqli_fetch_assoc($resultMedicos)['total'];

    // sumamos los ingresos del mes actual
    $mesActual = date('Y-m');
    $queryIngresos = "SELECT COALESCE(SUM(Monto), 0) as total 
                      FROM gestorpagos 
                      WHERE DATE_FORMAT(FechaPago, '%Y-%m') = '$mesActual' 
                      AND EstatusPago = 'Pagado'";
    $resultIngresos = mysqli_query($conexion, $queryIngresos);
    $ingresosMes = mysqli_fetch_assoc($resultIngresos)['total'];

    echo json_encode([
        'success' => true,
        'data' => [
            'totalPacientes' => (int)$totalPacientes,
            'citasHoy' => (int)$citasHoy,
            'totalMedicos' => (int)$totalMedicos,
            'ingresosMes' => number_format($ingresosMes, 2, '.', '')
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener estadisticas: ' . $e->getMessage()
    ]);
}

mysqli_close($conexion);
