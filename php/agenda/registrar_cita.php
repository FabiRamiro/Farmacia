<?php
/* Registrar Cita - crea una nueva cita medica en la agenda */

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
    $idPaciente = isset($_POST['idPaciente']) ? intval($_POST['idPaciente']) : 0;
    $idMedico = isset($_POST['idMedico']) ? intval($_POST['idMedico']) : 0;
    $fecha = isset($_POST['fecha']) ? trim($_POST['fecha']) : '';
    $hora = isset($_POST['hora']) ? trim($_POST['hora']) : '';
    $motivoConsulta = isset($_POST['motivo']) ? trim($_POST['motivo']) : '';
    $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';

    // Validamos que los datos sean correctos
    if ($idPaciente <= 0) {
        throw new Exception("Debe seleccionar un paciente valido");
    }

    if ($idMedico <= 0) {
        throw new Exception("Debe seleccionar un medico valido");
    }

    if (empty($fecha)) {
        throw new Exception("La fecha es obligatoria");
    }

    if (empty($hora)) {
        throw new Exception("La hora es obligatoria");
    }

    if (empty($motivoConsulta)) {
        throw new Exception("El motivo de consulta es obligatorio");
    }

    // Combinamos la fecha y la hora
    $fechaCita = $fecha . ' ' . $hora;

    // validaremos que la fecha y hora sean futuras
    $fechaCitaObj = new DateTime($fechaCita);
    $ahora = new DateTime();
    $hoy = new DateTime();
    $hoy->setTime(0, 0, 0);
    $fechaSoloCita = new DateTime($fecha);
    $fechaSoloCita->setTime(0, 0, 0);

    if ($fechaCitaObj < $ahora) {
        // verificaremos si es el mismo dia o es un dia pasado
        if ($fechaSoloCita->format('Y-m-d') === $hoy->format('Y-m-d')) {
            throw new Exception("No se pueden agendar citas el mismo dia. Por favor agenda tu cita para un dia siguiente");
        } else {
            throw new Exception("No se pueden agendar citas en fechas pasadas");
        }
    }

    // Verificamos que el paciente exista
    $sqlPaciente = "SELECT IdPaciente FROM controlpacientes WHERE IdPaciente = $idPaciente AND Estatus = 1";
    $resultadoPaciente = mysqli_query($conexion, $sqlPaciente);
    if (mysqli_num_rows($resultadoPaciente) === 0) {
        throw new Exception("El paciente seleccionado no existe o esta inactivo");
    }

    // Verificamos que el medico exista y obtenemos sus horarios
    $sqlMedico = "SELECT IdMedico, HorarioAtencion FROM controlmedicos WHERE IdMedico = $idMedico AND Estatus = 1";
    $resultadoMedico = mysqli_query($conexion, $sqlMedico);
    if (mysqli_num_rows($resultadoMedico) === 0) {
        throw new Exception("El medico seleccionado no existe o esta inactivo");
    }

    $medico = mysqli_fetch_assoc($resultadoMedico);

    // Validamos el horario de atencion del medico
    if (!empty($medico['HorarioAtencion'])) {
        $horarioPartes = explode(' - ', $medico['HorarioAtencion']);
        if (count($horarioPartes) === 2) {
            $horaInicio = trim($horarioPartes[0]);
            $horaFin = trim($horarioPartes[1]);

            // Obtenemos solo la hora de la cita
            $horaCita = date('H:i', strtotime($fechaCita));

            // Validamos que la hora de la cita este dentro del horario de atencion del medico
            if ($horaCita < $horaInicio || $horaCita > $horaFin) {
                throw new Exception("La hora seleccionada ($horaCita) esta fuera del horario de atencion del medico ($horaInicio - $horaFin)");
            }
        }
    }

    // Verificamos que no haya conflicto de horario con el medico
    // Consideramos conflicto si hay una cita en un rango de 30 minutos
    $sqlConflicto = "SELECT IdCita, FechaCita FROM controlagenda 
                     WHERE IdMedico = $idMedico 
                     AND EstadoCita IN ('Programada', 'En Proceso')
                     AND FechaCita BETWEEN 
                         DATE_SUB('$fechaCita', INTERVAL 30 MINUTE) 
                         AND DATE_ADD('$fechaCita', INTERVAL 30 MINUTE)";
    $resultadoConflicto = mysqli_query($conexion, $sqlConflicto);
    if (mysqli_num_rows($resultadoConflicto) > 0) {
        $citaConflicto = mysqli_fetch_assoc($resultadoConflicto);
        throw new Exception("El medico ya tiene una cita programada cerca de ese horario: " . $citaConflicto['FechaCita']);
    }

    // Hacemos un escape para evitar SQL injection
    $motivoConsulta = mysqli_real_escape_string($conexion, $motivoConsulta);
    $observaciones = mysqli_real_escape_string($conexion, $observaciones);

    // Insertamos la cita
    $sqlInsert = "INSERT INTO controlagenda 
                  (IdPaciente, IdMedico, FechaCita, MotivoConsulta, Observaciones, EstadoCita) 
                  VALUES 
                  ($idPaciente, $idMedico, '$fechaCita', '$motivoConsulta', '$observaciones', 'Programada')";

    if (!mysqli_query($conexion, $sqlInsert)) {
        throw new Exception("Error al guardar la cita: " . mysqli_error($conexion));
    }

    $idCitaNueva = mysqli_insert_id($conexion);

    // Obtenemos los datos completos de la cita recien creada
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
                WHERE c.IdCita = $idCitaNueva";

    $resultadoCita = mysqli_query($conexion, $sqlCita);
    $cita = mysqli_fetch_assoc($resultadoCita);

    // Registramos en bitacora
    session_start();
    $idUsuario = $_SESSION['usuario_id'] ?? 0;
    if ($idUsuario > 0) {
        $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso)
                        VALUES ($idUsuario, 'Crear Cita', 'Citas', NOW())";
        mysqli_query($conexion, $sqlBitacora);
    }

    echo json_encode([
        "success" => true,
        "mensaje" => "Cita registrada correctamente",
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
