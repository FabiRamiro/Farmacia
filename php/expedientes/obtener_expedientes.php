<?php
/* Obtener Expedientes - lista todos los expedientes clinicos con filtros opcionales */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // array para guardar las condiciones de filtrado
    $whereConditions = ["1=1"];

    // si es medico, solo ve sus expedientes
    session_start();
    if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Medico' && isset($_SESSION['usuario_id'])) {
        // obtenemos el IdMedico del usuario
        $stmtMedico = $conexion->prepare("SELECT IdMedico FROM usuariossistema WHERE IdUsuario = ?");
        $stmtMedico->bind_param("i", $_SESSION['usuario_id']);
        $stmtMedico->execute();
        $resultMedico = $stmtMedico->get_result();
        if ($row = $resultMedico->fetch_assoc()) {
            $idMedico = $row['IdMedico'];
            if ($idMedico) {
                // filtramos solo los expedientes del medico
                $whereConditions[] = "e.IdMedico = $idMedico";
            }
        }
        $stmtMedico->close();
    }

    // filtramos por paciente si se especifica
    if (isset($_GET['idPaciente']) && intval($_GET['idPaciente']) > 0) {
        $idPaciente = intval($_GET['idPaciente']);
        $whereConditions[] = "e.IdPaciente = $idPaciente";
    }

    // filtramos por medico si se especifica
    if (isset($_GET['idMedico']) && intval($_GET['idMedico']) > 0) {
        $idMedico = intval($_GET['idMedico']);
        $whereConditions[] = "e.IdMedico = $idMedico";
    }

    // filtramos por estado
    if (isset($_GET['estado']) && trim($_GET['estado']) !== '') {
        $estado = mysqli_real_escape_string($conexion, trim($_GET['estado']));
        $whereConditions[] = "e.EstadoExpediente = '$estado'";
    }

    // filtramos por rango de fechas
    if (isset($_GET['fechaInicio']) && trim($_GET['fechaInicio']) !== '') {
        $fechaInicio = mysqli_real_escape_string($conexion, trim($_GET['fechaInicio']));
        $whereConditions[] = "DATE(e.FechaConsulta) >= '$fechaInicio'";
    }

    if (isset($_GET['fechaFin']) && trim($_GET['fechaFin']) !== '') {
        $fechaFin = mysqli_real_escape_string($conexion, trim($_GET['fechaFin']));
        $whereConditions[] = "DATE(e.FechaConsulta) <= '$fechaFin'";
    }

    // unimos todas las condiciones
    $whereClause = implode(' AND ', $whereConditions);

    // Consulta SQL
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
                pac.FechaNacimiento,
                pac.Sexo,
                med.NombreCompleto AS NombreMedico,
                esp.NombreEspecialidad,
                c.MotivoConsulta,
                c.EstadoCita
            FROM expedienteclinico e
            INNER JOIN controlpacientes pac ON pac.IdPaciente = e.IdPaciente
            INNER JOIN controlmedicos med ON med.IdMedico = e.IdMedico
            LEFT JOIN especialidades esp ON esp.IdEspecialidad = med.EspecialidadId
            LEFT JOIN controlagenda c ON c.IdCita = e.IdCita
            WHERE $whereClause
            ORDER BY e.FechaConsulta DESC";

    $resultado = mysqli_query($conexion, $sql);

    if (!$resultado) {
        throw new Exception("Error al obtener expedientes: " . mysqli_error($conexion));
    }

    $expedientes = [];

    while ($fila = mysqli_fetch_assoc($resultado)) {
        // Calcular edad del paciente
        $fechaNac = new DateTime($fila['FechaNacimiento']);
        $hoy = new DateTime();
        $edad = $hoy->diff($fechaNac)->y;

        $expedientes[] = [
            'idExpediente' => intval($fila['IdExpediente']),
            'idPaciente' => intval($fila['IdPaciente']),
            'idMedico' => intval($fila['IdMedico']),
            'idCita' => $fila['IdCita'] ? intval($fila['IdCita']) : null,
            'fechaConsulta' => $fila['FechaConsulta'],
            'sintomas' => $fila['Sintomas'],
            'diagnostico' => $fila['Diagnostico'],
            'tratamiento' => $fila['Tratamiento'],
            'recetaMedica' => $fila['RecetaMedica'],
            'notasAdicionales' => $fila['NotasAdicionales'],
            'proximaCita' => $fila['ProximaCita'],
            'estadoExpediente' => $fila['EstadoExpediente'],
            'nombrePaciente' => $fila['NombrePaciente'],
            'edadPaciente' => $edad,
            'sexoPaciente' => $fila['Sexo'],
            'nombreMedico' => $fila['NombreMedico'],
            'especialidad' => $fila['NombreEspecialidad'],
            'motivoConsulta' => $fila['MotivoConsulta'],
            'estadoCita' => $fila['EstadoCita']
        ];
    }

    echo json_encode([
        "success" => true,
        "expedientes" => $expedientes,
        "total" => count($expedientes)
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
