<?php
/* Obtener Citas por Mes - devuelve el conteo de citas por cada mes del anio actual */

header('Content-Type: application/json; charset=utf-8');
require_once '../../config/database.php';

try {
    $anioActual = date('Y');

    // obtenemos el conteo de citas agrupado por mes
    $query = "SELECT 
                MONTH(FechaCita) as mes,
                COUNT(*) as total
              FROM controlagenda
              WHERE YEAR(FechaCita) = '$anioActual'
              GROUP BY MONTH(FechaCita)
              ORDER BY mes";

    $result = mysqli_query($conexion, $query);

    // Inicializar array con 12 meses en 0
    $citasPorMes = array_fill(0, 12, 0);

    // Llenar con los datos reales
    while ($row = mysqli_fetch_assoc($result)) {
        $citasPorMes[$row['mes'] - 1] = (int)$row['total'];
    }

    echo json_encode([
        'success' => true,
        'data' => $citasPorMes
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener citas por mes: ' . $e->getMessage()
    ]);
}

mysqli_close($conexion);
