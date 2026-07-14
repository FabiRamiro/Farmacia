<?php
/* Obtener Datos Tabla Reporte - datos detallados para la tabla del reporte */

session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';

try {
    // obtenemos los parametros
    $fechaInicio = isset($_GET['fechaInicio']) ? $_GET['fechaInicio'] : date('Y-m-d', strtotime('-30 days'));
    $fechaFin = isset($_GET['fechaFin']) ? $_GET['fechaFin'] : date('Y-m-d');
    $tipoReporte = isset($_GET['tipo']) ? $_GET['tipo'] : 'citas';

    $datos = [];

    // dependiendo del tipo de reporte hacemos diferentes consultas
    switch ($tipoReporte) {
        case 'citas':
            // obtenemos las citas con todos sus detalles
            $query = "SELECT 
                        DATE_FORMAT(ca.FechaCita, '%d/%m/%Y') as fecha,
                        cp.NombreCompleto as paciente,
                        cm.NombreCompleto as medico,
                        e.NombreEspecialidad as especialidad,
                        CONCAT('$', FORMAT(cm.TarifaConsulta, 0)) as monto,
                        ca.EstadoCita as estado
                      FROM controlagenda ca
                      INNER JOIN controlpacientes cp ON ca.IdPaciente = cp.IdPaciente
                      INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
                      INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
                      WHERE DATE(ca.FechaCita) BETWEEN ? AND ?
                      ORDER BY ca.FechaCita DESC";
            break;

        case 'pacientes':
            // obtenemos los pacientes y sus consultas
            $query = "SELECT 
                        DATE_FORMAT(ca.FechaCita, '%d/%m/%Y') as fecha,
                        cp.NombreCompleto as paciente,
                        cm.NombreCompleto as medico,
                        e.NombreEspecialidad as especialidad,
                        CONCAT('$', FORMAT(cm.TarifaConsulta, 0)) as monto,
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
            // obtenemos los pagos registrados
            $query = "SELECT 
                        DATE_FORMAT(gp.FechaPago, '%d/%m/%Y') as fecha,
                        cp.NombreCompleto as paciente,
                        COALESCE(cm.NombreCompleto, 'N/A') as medico,
                        gp.Concepto as especialidad,
                        CONCAT('$', FORMAT(gp.Monto, 0)) as monto,
                        gp.EstatusPago as estado
                      FROM gestorpagos gp
                      INNER JOIN controlpacientes cp ON gp.IdPaciente = cp.IdPaciente
                      LEFT JOIN controlagenda ca ON gp.IdCita = ca.IdCita
                      LEFT JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
                      WHERE DATE(gp.FechaPago) BETWEEN ? AND ?
                      ORDER BY gp.FechaPago DESC";
            break;

        case 'medicos':
            // obtenemos las consultas por medico
            $query = "SELECT 
                        DATE_FORMAT(ca.FechaCita, '%d/%m/%Y') as fecha,
                        cp.NombreCompleto as paciente,
                        cm.NombreCompleto as medico,
                        e.NombreEspecialidad as especialidad,
                        CONCAT('$', FORMAT(cm.TarifaConsulta, 0)) as monto,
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
            $query = "SELECT 
                        DATE_FORMAT(ca.FechaCita, '%d/%m/%Y') as fecha,
                        cp.NombreCompleto as paciente,
                        cm.NombreCompleto as medico,
                        e.NombreEspecialidad as especialidad,
                        CONCAT('$', FORMAT(cm.TarifaConsulta, 0)) as monto,
                        ca.EstadoCita as estado
                      FROM controlagenda ca
                      INNER JOIN controlpacientes cp ON ca.IdPaciente = cp.IdPaciente
                      INNER JOIN controlmedicos cm ON ca.IdMedico = cm.IdMedico
                      INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
                      WHERE DATE(ca.FechaCita) BETWEEN ? AND ?
                      ORDER BY ca.FechaCita DESC";
    }

    $stmt = mysqli_prepare($conexion, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $fechaInicio, $fechaFin);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $datos = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $datos[] = $row;
    }

    // enviamos la respuesta
    echo json_encode([
        'success' => true,
        'data' => $datos,
        'total' => count($datos)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener datos de tabla: ' . $e->getMessage()
    ]);
}
