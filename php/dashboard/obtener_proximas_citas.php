<?php
/* Obtener Proximas Citas - devuelve las 10 proximas citas programadas */

header('Content-Type: application/json; charset=utf-8');
require_once '../../config/database.php';

try {
    // obtenemos las proximas 10 citas que aun no han pasado
    $query = "SELECT 
                ca.IdCita,
                cp.NombreCompleto as paciente,
                cm.NombreCompleto as medico,
                ca.FechaCita,
                ca.EstadoCita
              FROM controlagenda ca
              INNER JOIN controlpacientes cp ON ca.IdPaciente = cp.IdPaciente
              INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
              WHERE ca.FechaCita >= NOW()
              AND ca.EstadoCita IN ('Programada', 'En Proceso')
              ORDER BY ca.FechaCita ASC
              LIMIT 10";

    $result = mysqli_query($conexion, $query);

    $citas = [];

    // formateamos cada cita para el frontend
    while ($row = mysqli_fetch_assoc($result)) {
        $fechaHora = new DateTime($row['FechaCita']);

        $citas[] = [
            'id' => $row['IdCita'],
            'paciente' => $row['paciente'],
            'medico' => $row['medico'],
            'fecha' => $fechaHora->format('d/m/Y'),
            'hora' => $fechaHora->format('h:i A'),
            'estado' => $row['EstadoCita']
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $citas
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener proximas citas: ' . $e->getMessage()
    ]);
}

mysqli_close($conexion);
