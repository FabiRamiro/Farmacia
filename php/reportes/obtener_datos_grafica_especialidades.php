<?php
/* Obtener Datos Grafica Especialidades - distribucion de citas por especialidad */

session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';

try {
    // obtenemos los parametros de fecha
    $fechaInicio = isset($_GET['fechaInicio']) ? $_GET['fechaInicio'] : date('Y-m-d', strtotime('-30 days'));
    $fechaFin = isset($_GET['fechaFin']) ? $_GET['fechaFin'] : date('Y-m-d');

    // primero calculamos el total de citas para el porcentaje
    $queryTotal = "SELECT COUNT(*) as total 
                   FROM controlagenda 
                   WHERE DATE(FechaCita) BETWEEN ? AND ?
                   AND EstadoCita != 'Cancelada'";
    $stmtTotal = mysqli_prepare($conexion, $queryTotal);
    mysqli_stmt_bind_param($stmtTotal, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmtTotal);
    $resultTotal = mysqli_stmt_get_result($stmtTotal);
    $totalCitas = mysqli_fetch_assoc($resultTotal)['total'];

    // consultamos la distribucion por especialidad
    $query = "SELECT 
                e.NombreEspecialidad,
                COUNT(ca.IdCita) as totalCitas
              FROM controlagenda ca
              INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
              INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
              WHERE DATE(ca.FechaCita) BETWEEN ? AND ?
              AND ca.EstadoCita != 'Cancelada'
              GROUP BY e.IdEspecialidad, e.NombreEspecialidad
              ORDER BY totalCitas DESC";

    $stmt = mysqli_prepare($conexion, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $especialidades = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['porcentaje'] = $totalCitas > 0 ? round(($row['totalCitas'] * 100.0 / $totalCitas), 1) : 0;
        $especialidades[] = $row;
    }

    // preparamos los arrays para ApexCharts
    $labels = [];
    $series = [];

    foreach ($especialidades as $esp) {
        $labels[] = $esp['NombreEspecialidad'];
        $series[] = (float)$esp['porcentaje'];
    }

    // si no hay datos ponemos un mensaje
    if (empty($labels)) {
        $labels = ['Sin datos'];
        $series = [100];
    }

    // enviamos la respuesta
    echo json_encode([
        'success' => true,
        'data' => [
            'labels' => $labels,
            'series' => $series
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener datos de especialidades: ' . $e->getMessage()
    ]);
}
