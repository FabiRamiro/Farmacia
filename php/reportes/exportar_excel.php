<?php
/* Exportar Excel - genera un archivo CSV con los datos del reporte */

session_start();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="reporte_' . date('Y-m-d_His') . '.csv"');

require_once '../../config/database.php';

try {
    // obtenemos los parametros
    $fechaInicio = isset($_GET['fechaInicio']) ? $_GET['fechaInicio'] : date('Y-m-d', strtotime('-30 days'));
    $fechaFin = isset($_GET['fechaFin']) ? $_GET['fechaFin'] : date('Y-m-d');
    $tipoReporte = isset($_GET['tipo']) ? $_GET['tipo'] : 'citas';

    // creamos el manejador de salida
    $output = fopen('php://output', 'w');

    // escribimos el BOM para UTF-8
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // dependiendo del tipo hacemos diferentes consultas
    switch ($tipoReporte) {
        case 'citas':
            // encabezados para reporte de citas
            fputcsv($output, ['Fecha', 'Paciente', 'Medico', 'Especialidad', 'Monto', 'Estado']);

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
            // encabezados para reporte de pacientes
            fputcsv($output, ['Fecha', 'Paciente', 'Medico', 'Especialidad', 'Monto', 'Estado']);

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
            // encabezados para reporte de ingresos
            fputcsv($output, ['Fecha', 'Paciente', 'Concepto', 'Monto', 'Metodo Pago', 'Estado', 'Referencia']);

            $query = "SELECT 
                        DATE_FORMAT(gp.FechaPago, '%d/%m/%Y') as fecha,
                        cp.NombreCompleto as paciente,
                        gp.Concepto as concepto,
                        gp.Monto as monto,
                        gp.MetodoPago as metodoPago,
                        gp.EstatusPago as estado,
                        gp.Referencia as referencia
                      FROM gestorpagos gp
                      INNER JOIN controlpacientes cp ON gp.IdPaciente = cp.IdPaciente
                      WHERE DATE(gp.FechaPago) BETWEEN ? AND ?
                      ORDER BY gp.FechaPago DESC";
            break;

        case 'medicos':
            // encabezados para reporte de medicos
            fputcsv($output, ['Fecha', 'Medico', 'Especialidad', 'Paciente', 'Monto', 'Estado']);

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
            fputcsv($output, ['Fecha', 'Paciente', 'Medico', 'Especialidad', 'Monto', 'Estado']);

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

    // escribiremos cada fila en el CSV
    while ($fila = mysqli_fetch_assoc($result)) {
        fputcsv($output, $fila);
    }

    fclose($output);
} catch (Exception $e) {
    // si hay error lo mostraremos en formato texto
    echo "Error al exportar: " . $e->getMessage();
}
