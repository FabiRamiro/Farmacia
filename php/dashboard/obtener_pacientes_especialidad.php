<?php
/* Obtener Pacientes por Especialidad - devuelve el conteo de pacientes por cada especialidad */

header('Content-Type: application/json; charset=utf-8');
require_once '../../config/database.php';

try {
    // obtenemos el conteo de pacientes unicos por especialidad basado en sus citas
    $query = "SELECT 
                e.NombreEspecialidad,
                COUNT(DISTINCT ca.IdPaciente) as total
              FROM controlagenda ca
              INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
              INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
              WHERE e.Estatus = 1
              GROUP BY e.IdEspecialidad, e.NombreEspecialidad
              ORDER BY total DESC";

    $result = mysqli_query($conexion, $query);

    $labels = [];
    $valores = [];

    // recorremos los resultados y llenamos los arrays
    while ($row = mysqli_fetch_assoc($result)) {
        $labels[] = $row['NombreEspecialidad'];
        $valores[] = (int)$row['total'];
    }

    // si no hay datos mostramos un mensaje indicativo
    if (empty($labels)) {
        $labels = ['Sin datos'];
        $valores = [0];
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'labels' => $labels,
            'valores' => $valores
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener pacientes por especialidad: ' . $e->getMessage()
    ]);
}

mysqli_close($conexion);
