<?php
/* Obtener Expediente - retorna los datos completos de un expediente clinico */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    $idExpediente = isset($_GET['idExpediente']) ? intval($_GET['idExpediente']) : 0;

    if ($idExpediente <= 0) {
        throw new Exception("ID de expediente invalido");
    }

    // obtenemos los datos del expediente con informacion del paciente, medico y cita
    $sql = "SELECT 
                e.IdExpediente,
                e.IdPaciente,
                e.IdMedico,
                e.IdCita,
                DATE_FORMAT(e.FechaConsulta, '%Y-%m-%d %H:%i') AS FechaConsulta,
                e.Sintomas,
                e.Diagnostico,
                e.Tratamiento,
                e.RecetaMedica,
                e.NotasAdicionales,
                DATE_FORMAT(e.ProximaCita, '%Y-%m-%d %H:%i') AS ProximaCita,
                e.EstadoExpediente,
                pac.NombreCompleto AS NombrePaciente,
                pac.CURP,
                pac.FechaNacimiento,
                pac.Sexo,
                pac.Telefono AS TelefonoPaciente,
                pac.CorreoElectronico AS CorreoPaciente,
                pac.Direccion,
                pac.Alergias,
                pac.AntecedentesMedicos,
                med.NombreCompleto AS NombreMedico,
                med.CedulaProfesional,
                med.TarifaConsulta,
                esp.NombreEspecialidad,
                c.MotivoConsulta,
                c.EstadoCita,
                DATE_FORMAT(c.FechaCita, '%Y-%m-%d %H:%i') AS FechaCita
            FROM expedienteclinico e
            INNER JOIN controlpacientes pac ON pac.IdPaciente = e.IdPaciente
            INNER JOIN controlmedicos med ON med.IdMedico = e.IdMedico
            LEFT JOIN especialidades esp ON esp.IdEspecialidad = med.EspecialidadId
            LEFT JOIN controlagenda c ON c.IdCita = e.IdCita
            WHERE e.IdExpediente = $idExpediente";

    $resultado = mysqli_query($conexion, $sql);

    if (!$resultado) {
        throw new Exception("Error al obtener expediente: " . mysqli_error($conexion));
    }

    if (mysqli_num_rows($resultado) === 0) {
        throw new Exception("Expediente no encontrado");
    }

    $expediente = mysqli_fetch_assoc($resultado);

    // Calcular edad del paciente
    $fechaNac = new DateTime($expediente['FechaNacimiento']);
    $hoy = new DateTime();
    $edad = $hoy->diff($fechaNac)->y;

    // Obtener servicios asociados al expediente
    $sqlServicios = "SELECT 
                        es.IdExpedienteServicio,
                        es.IdServicio,
                        es.Cantidad,
                        es.PrecioUnitario,
                        es.Subtotal,
                        es.Observaciones,
                        s.DescripcionServicio,
                        s.CostoBase
                     FROM expedienteservicios es
                     INNER JOIN gestorservicios s ON s.IdServicio = es.IdServicio
                     WHERE es.IdExpediente = $idExpediente
                     ORDER BY es.FechaRegistro ASC";

    $resultadoServicios = mysqli_query($conexion, $sqlServicios);
    $servicios = [];

    if ($resultadoServicios) {
        while ($servicio = mysqli_fetch_assoc($resultadoServicios)) {
            $servicios[] = [
                'idExpedienteServicio' => intval($servicio['IdExpedienteServicio']),
                'idServicio' => intval($servicio['IdServicio']),
                'cantidad' => intval($servicio['Cantidad']),
                'precioUnitario' => floatval($servicio['PrecioUnitario']),
                'subtotal' => floatval($servicio['Subtotal']),
                'observaciones' => $servicio['Observaciones'],
                'descripcionServicio' => $servicio['DescripcionServicio'],
                'costoBase' => floatval($servicio['CostoBase'])
            ];
        }
    }

    // Calcular total (servicios + tarifa consulta)
    $totalServicios = array_sum(array_column($servicios, 'subtotal'));
    $tarifaConsulta = floatval($expediente['TarifaConsulta']);
    $totalGeneral = $totalServicios + $tarifaConsulta;

    // Obtener historial de consultas previas del paciente
    $sqlHistorial = "SELECT 
                        IdExpediente,
                        DATE_FORMAT(FechaConsulta, '%Y-%m-%d') AS Fecha,
                        Diagnostico,
                        EstadoExpediente
                     FROM expedienteclinico
                     WHERE IdPaciente = {$expediente['IdPaciente']}
                     AND IdExpediente != $idExpediente
                     ORDER BY FechaConsulta DESC
                     LIMIT 5";

    $resultadoHistorial = mysqli_query($conexion, $sqlHistorial);
    $historial = [];

    if ($resultadoHistorial) {
        while ($consulta = mysqli_fetch_assoc($resultadoHistorial)) {
            $historial[] = [
                'idExpediente' => intval($consulta['IdExpediente']),
                'fecha' => $consulta['Fecha'],
                'diagnostico' => $consulta['Diagnostico'],
                'estado' => $consulta['EstadoExpediente']
            ];
        }
    }

    echo json_encode([
        "success" => true,
        "expediente" => [
            'idExpediente' => intval($expediente['IdExpediente']),
            'idPaciente' => intval($expediente['IdPaciente']),
            'idMedico' => intval($expediente['IdMedico']),
            'idCita' => $expediente['IdCita'] ? intval($expediente['IdCita']) : null,
            'fechaConsulta' => $expediente['FechaConsulta'],
            'sintomas' => $expediente['Sintomas'],
            'diagnostico' => $expediente['Diagnostico'],
            'tratamiento' => $expediente['Tratamiento'],
            'recetaMedica' => $expediente['RecetaMedica'],
            'notasAdicionales' => $expediente['NotasAdicionales'],
            'proximaCita' => $expediente['ProximaCita'],
            'estadoExpediente' => $expediente['EstadoExpediente'],
            'paciente' => [
                'nombre' => $expediente['NombrePaciente'],
                'curp' => $expediente['CURP'],
                'edad' => $edad,
                'sexo' => $expediente['Sexo'],
                'telefono' => $expediente['TelefonoPaciente'],
                'correo' => $expediente['CorreoPaciente'],
                'direccion' => $expediente['Direccion'],
                'alergias' => $expediente['Alergias'],
                'antecedentes' => $expediente['AntecedentesMedicos']
            ],
            'medico' => [
                'nombre' => $expediente['NombreMedico'],
                'cedula' => $expediente['CedulaProfesional'],
                'especialidad' => $expediente['NombreEspecialidad'],
                'tarifaConsulta' => $tarifaConsulta
            ],
            'cita' => [
                'motivo' => $expediente['MotivoConsulta'],
                'estado' => $expediente['EstadoCita'],
                'fechaCita' => $expediente['FechaCita']
            ],
            'servicios' => $servicios,
            'totales' => [
                'totalServicios' => $totalServicios,
                'tarifaConsulta' => $tarifaConsulta,
                'totalGeneral' => $totalGeneral
            ],
            'historial' => $historial
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
