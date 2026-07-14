<?php
/* Obtener Datos Grafica Tendencia - genera datos para la grafica de tendencia */

session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';

try {
    // obtenemos los parametros
    $fechaInicio = isset($_GET['fechaInicio']) ? $_GET['fechaInicio'] : date('Y-m-d', strtotime('-30 days'));
    $fechaFin = isset($_GET['fechaFin']) ? $_GET['fechaFin'] : date('Y-m-d');
    $tipoReporte = isset($_GET['tipo']) ? $_GET['tipo'] : 'citas';

    // creamos el array de fechas entre inicio y fin
    $fechasArray = [];
    $valoresArray = [];

    $fechaActual = new DateTime($fechaInicio);
    $fechaFinal = new DateTime($fechaFin);

    while ($fechaActual <= $fechaFinal) {
        $fechaStr = $fechaActual->format('Y-m-d');

        // dependiendo del tipo de reporte hacemos diferentes consultas
        if ($tipoReporte === 'citas') {
            // contamos citas por dia
            $query = "SELECT COUNT(*) as valor 
                      FROM controlagenda 
                      WHERE DATE(FechaCita) = :fecha
                      AND EstadoCita != 'Cancelada'";
        } else if ($tipoReporte === 'pacientes') {
            // contamos pacientes atendidos por dia
            $query = "SELECT COUNT(DISTINCT IdPaciente) as valor 
                      FROM controlagenda 
                      WHERE DATE(FechaCita) = :fecha
                      AND EstadoCita = 'Atendida'";
        } else if ($tipoReporte === 'ingresos') {
            // sumamos ingresos por dia
            $query = "SELECT COALESCE(SUM(Monto), 0) as valor 
                      FROM gestorpagos 
                      WHERE DATE(FechaPago) = :fecha
                      AND EstatusPago = 'Pagado'";
        } else if ($tipoReporte === 'medicos') {
            // contamos citas por medico por dia
            $query = "SELECT COUNT(*) as valor 
                      FROM controlagenda 
                      WHERE DATE(FechaCita) = :fecha
                      AND EstadoCita = 'Atendida'";
        } else {
            $query = "SELECT COUNT(*) as valor 
                      FROM controlagenda 
                      WHERE DATE(FechaCita) = ?";
        }

        $stmt = mysqli_prepare($conexion, $query);
        mysqli_stmt_bind_param($stmt, 's', $fechaStr);
        mysqli_stmt_execute($stmt);
        $resultQuery = mysqli_stmt_get_result($stmt);
        $resultado = mysqli_fetch_assoc($resultQuery);

        // agregamos la fecha en formato timestamp para ApexCharts
        $timestamp = $fechaActual->getTimestamp() * 1000; // multiplicamos por 1000 para JS
        $fechasArray[] = $timestamp;
        $valoresArray[] = (int)$resultado['valor'];

        // avanzamos un dia
        $fechaActual->modify('+1 day');
    }

    // enviamos la respuesta
    echo json_encode([
        'success' => true,
        'data' => [
            'fechas' => $fechasArray,
            'valores' => $valoresArray,
            'tipo' => $tipoReporte
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener datos de grafica: ' . $e->getMessage()
    ]);
}
