<?php
/* Actualizar Cita - modifica los datos de una cita existente */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // Validamos que el metodo sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Metodo no permitido");
    }

    // Obtenemos los datos del formulario
    $idCita = isset($_POST['idCita']) ? intval($_POST['idCita']) : 0;
    $idPaciente = isset($_POST['idPaciente']) ? intval($_POST['idPaciente']) : 0;
    $idMedico = isset($_POST['idMedico']) ? intval($_POST['idMedico']) : 0;
    $fecha = isset($_POST['fecha']) ? trim($_POST['fecha']) : '';
    $hora = isset($_POST['hora']) ? trim($_POST['hora']) : '';
    $motivoConsulta = isset($_POST['motivo']) ? trim($_POST['motivo']) : '';
    $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';
    $estadoCita = isset($_POST['estado']) ? trim($_POST['estado']) : '';

    // Validamos que el ID de la cita sea valido
    if ($idCita <= 0) {
        throw new Exception("ID de cita invalido");
    }

    // Verificamos que la cita exista
    $sqlVerificar = "SELECT IdCita, EstadoCita FROM controlagenda WHERE IdCita = $idCita";
    $resultadoVerificar = mysqli_query($conexion, $sqlVerificar);
    if (mysqli_num_rows($resultadoVerificar) === 0) {
        throw new Exception("La cita no existe");
    }

    $citaActual = mysqli_fetch_assoc($resultadoVerificar);

    // No permitimos editar citas canceladas o ya atendidas
    if (in_array($citaActual['EstadoCita'], ['Cancelada', 'Atendida']) && empty($estadoCita)) {
        throw new Exception("No se pueden modificar citas canceladas o atendidas");
    }

    // Construimos la consulta de actualizacion dinamicamente
    $updateFields = [];

    if ($idPaciente > 0) {
        // Verificamos que el paciente exista
        $sqlPaciente = "SELECT IdPaciente FROM controlpacientes WHERE IdPaciente = $idPaciente AND Estatus = 1";
        $resultadoPaciente = mysqli_query($conexion, $sqlPaciente);
        if (mysqli_num_rows($resultadoPaciente) === 0) {
            throw new Exception("El paciente seleccionado no existe o esta inactivo");
        }
        $updateFields[] = "IdPaciente = $idPaciente";
    }

    if ($idMedico > 0) {
        // Verificamos que el medico exista
        $sqlMedico = "SELECT IdMedico FROM controlmedicos WHERE IdMedico = $idMedico AND Estatus = 1";
        $resultadoMedico = mysqli_query($conexion, $sqlMedico);
        if (mysqli_num_rows($resultadoMedico) === 0) {
            throw new Exception("El medico seleccionado no existe o esta inactivo");
        }
        $updateFields[] = "IdMedico = $idMedico";
    }

    if (!empty($fecha) && !empty($hora)) {
        $fechaCita = $fecha . ' ' . $hora;

        // Validamos que la fecha no sea en el pasado
        if ($citaActual['EstadoCita'] === 'Programada') {
            $fechaCitaObj = new DateTime($fechaCita);
            $ahora = new DateTime();
            if ($fechaCitaObj < $ahora) {
                throw new Exception("No se pueden agendar citas en el pasado");
            }
        }

        // Obtenemos el ID del medico para validar sus horarios
        $medicoCheck = $idMedico > 0 ? $idMedico : $citaActual['IdMedico'];

        // Validamos el horario de atencion del medico
        $sqlMedicoHorario = "SELECT HorarioAtencion FROM controlmedicos WHERE IdMedico = $medicoCheck";
        $resultadoMedicoHorario = mysqli_query($conexion, $sqlMedicoHorario);
        if (mysqli_num_rows($resultadoMedicoHorario) > 0) {
            $medicoData = mysqli_fetch_assoc($resultadoMedicoHorario);
            if (!empty($medicoData['HorarioAtencion'])) {
                $horarioPartes = explode(' - ', $medicoData['HorarioAtencion']);
                if (count($horarioPartes) === 2) {
                    $horaInicio = trim($horarioPartes[0]);
                    $horaFin = trim($horarioPartes[1]);
                    $horaCita = date('H:i', strtotime($fechaCita));

                    if ($horaCita < $horaInicio || $horaCita > $horaFin) {
                        throw new Exception("La hora seleccionada ($horaCita) esta fuera del horario de atencion del medico ($horaInicio - $horaFin)");
                    }
                }
            }
        }

        // Verificamos conflictos de horario con rango de 30 minutos
        $sqlConflicto = "SELECT IdCita FROM controlagenda 
                        WHERE IdMedico = $medicoCheck
                        AND IdCita != $idCita 
                        AND EstadoCita IN ('Programada', 'En Proceso')
                        AND FechaCita BETWEEN 
                            DATE_SUB('$fechaCita', INTERVAL 30 MINUTE) 
                            AND DATE_ADD('$fechaCita', INTERVAL 30 MINUTE)";
        $resultadoConflicto = mysqli_query($conexion, $sqlConflicto);
        if (mysqli_num_rows($resultadoConflicto) > 0) {
            throw new Exception("El medico ya tiene una cita programada cerca de ese horario");
        }

        $updateFields[] = "FechaCita = '$fechaCita'";
    }

    if (!empty($motivoConsulta)) {
        $motivoConsulta = mysqli_real_escape_string($conexion, $motivoConsulta);
        $updateFields[] = "MotivoConsulta = '$motivoConsulta'";
    }

    if (!empty($estadoCita)) {
        $estadosPermitidos = ['Programada', 'Cancelada', 'Atendida', 'En Proceso', 'No Asistio'];
        if (!in_array($estadoCita, $estadosPermitidos)) {
            throw new Exception("Estado de cita no valido");
        }
        $updateFields[] = "EstadoCita = '$estadoCita'";
    }

    // Si no hay campos para actualizar
    if (empty($updateFields)) {
        throw new Exception("No hay datos para actualizar");
    }

    // Ejecutamos la actualizacion de la cita
    $sqlUpdate = "UPDATE controlagenda SET " . implode(', ', $updateFields) . " WHERE IdCita = $idCita";

    if (!mysqli_query($conexion, $sqlUpdate)) {
        throw new Exception("Error al actualizar la cita: " . mysqli_error($conexion));
    }

    // Obtenemos los datos actualizados de la cita
    $sqlCita = "SELECT 
                    c.IdCita,
                    c.IdPaciente,
                    c.IdMedico,
                    DATE_FORMAT(c.FechaCita, '%Y-%m-%d') AS Fecha,
                    DATE_FORMAT(c.FechaCita, '%H:%i') AS Hora,
                    c.EstadoCita,
                    c.MotivoConsulta,
                    c.Observaciones,
                    pac.NombreCompleto AS NombrePaciente,
                    med.NombreCompleto AS NombreMedico
                FROM controlagenda c
                INNER JOIN controlpacientes pac ON pac.IdPaciente = c.IdPaciente
                LEFT JOIN controlmedicos med ON med.IdMedico = c.IdMedico
                WHERE c.IdCita = $idCita";

    $resultadoCita = mysqli_query($conexion, $sqlCita);
    $cita = mysqli_fetch_assoc($resultadoCita);

    // Registramos en la bitacora
    session_start();
    $idUsuario = $_SESSION['usuario_id'] ?? 0;
    if ($idUsuario > 0) {
        $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso)
                        VALUES ($idUsuario, 'Editar Cita', 'Citas', NOW())";
        mysqli_query($conexion, $sqlBitacora);
    }

    echo json_encode([
        "success" => true,
        "mensaje" => "Cita actualizada correctamente",
        "cita" => [
            'idCita' => intval($cita['IdCita']),
            'idPaciente' => intval($cita['IdPaciente']),
            'idMedico' => intval($cita['IdMedico']),
            'fecha' => $cita['Fecha'],
            'hora' => $cita['Hora'],
            'estadoCita' => $cita['EstadoCita'],
            'motivo' => $cita['MotivoConsulta'],
            'observaciones' => $cita['Observaciones'],
            'nombrePaciente' => $cita['NombrePaciente'],
            'nombreMedico' => $cita['NombreMedico']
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
