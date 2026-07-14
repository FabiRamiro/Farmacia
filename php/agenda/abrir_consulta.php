<?php
/* Abrir Consulta - crea un expediente clinico a partir de una cita programada */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

// iniciamos sesion para verificar el rol del usuario
session_start();

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // validamos que el metodo sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Metodo no permitido");
    }

    // solo los medicos pueden abrir consultas
    if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Medico') {
        throw new Exception("Solo los medicos pueden abrir consultas");
    }

    $idCita = isset($_POST['idCita']) ? intval($_POST['idCita']) : 0;
    $idMedico = isset($_SESSION['id_medico']) ? intval($_SESSION['id_medico']) : 0;

    if ($idCita <= 0) {
        throw new Exception("ID de cita invalido");
    }

    if ($idMedico <= 0) {
        throw new Exception("No se pudo identificar al medico. Sesion: " . ($_SESSION['id_medico'] ?? 'no definido'));
    }

    // Verificar que la cita exista y este programada
    $sqlCita = "SELECT c.IdCita, c.IdPaciente, c.IdMedico, c.MotivoConsulta, c.EstadoCita
                FROM controlagenda c
                WHERE c.IdCita = $idCita";

    $resultadoCita = mysqli_query($conexion, $sqlCita);

    if (mysqli_num_rows($resultadoCita) === 0) {
        throw new Exception("La cita no existe");
    }

    $cita = mysqli_fetch_assoc($resultadoCita);

    // Verificar que la cita este en estado programada
    if ($cita['EstadoCita'] !== 'Programada') {
        throw new Exception("La cita no esta en estado 'Programada'. Estado actual: " . $cita['EstadoCita']);
    }

    // Verificar que el medico de la sesion coincida con el medico de la cita
    if (intval($cita['IdMedico']) !== $idMedico) {
        throw new Exception("Esta cita no esta asignada a usted");
    }

    // Verificar que no exista ya un expediente para esta cita
    $sqlExpedienteExistente = "SELECT IdExpediente FROM expedienteclinico WHERE IdCita = $idCita";
    $resultadoExpediente = mysqli_query($conexion, $sqlExpedienteExistente);

    if (mysqli_num_rows($resultadoExpediente) > 0) {
        $expedienteExistente = mysqli_fetch_assoc($resultadoExpediente);
        throw new Exception("Ya existe un expediente para esta cita. ID: " . $expedienteExistente['IdExpediente']);
    }

    // Iniciar transaccion
    mysqli_begin_transaction($conexion);

    try {
        // Crear el expediente clinico
        $sqlInsertExpediente = "INSERT INTO expedienteclinico 
                                (IdPaciente, IdMedico, IdCita, FechaConsulta, EstadoExpediente)
                                VALUES 
                                ({$cita['IdPaciente']}, $idMedico, $idCita, NOW(), 'Abierto')";

        if (!mysqli_query($conexion, $sqlInsertExpediente)) {
            throw new Exception("Error al crear expediente: " . mysqli_error($conexion));
        }

        $idExpedienteNuevo = mysqli_insert_id($conexion);

        // Actualizar estado de la cita a "En Proceso"
        $sqlUpdateCita = "UPDATE controlagenda 
                          SET EstadoCita = 'En Proceso'
                          WHERE IdCita = $idCita";

        if (!mysqli_query($conexion, $sqlUpdateCita)) {
            throw new Exception("Error al actualizar estado de cita: " . mysqli_error($conexion));
        }

        // Confirmar transaccion
        mysqli_commit($conexion);

        // Obtener datos completos del expediente recien creado
        $sqlExpediente = "SELECT 
                            e.IdExpediente,
                            e.IdPaciente,
                            e.IdMedico,
                            e.IdCita,
                            DATE_FORMAT(e.FechaConsulta, '%Y-%m-%d %H:%i') AS FechaConsulta,
                            e.EstadoExpediente,
                            pac.NombreCompleto AS NombrePaciente,
                            med.NombreCompleto AS NombreMedico,
                            c.MotivoConsulta
                          FROM expedienteclinico e
                          INNER JOIN controlpacientes pac ON pac.IdPaciente = e.IdPaciente
                          INNER JOIN controlmedicos med ON med.IdMedico = e.IdMedico
                          LEFT JOIN controlagenda c ON c.IdCita = e.IdCita
                          WHERE e.IdExpediente = $idExpedienteNuevo";

        $resultadoExp = mysqli_query($conexion, $sqlExpediente);
        $expediente = mysqli_fetch_assoc($resultadoExp);

        // Registrar en bitacora
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Abrir Consulta', 'Expedientes', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Consulta abierta correctamente",
            "expediente" => [
                'idExpediente' => intval($expediente['IdExpediente']),
                'idPaciente' => intval($expediente['IdPaciente']),
                'idMedico' => intval($expediente['IdMedico']),
                'idCita' => intval($expediente['IdCita']),
                'fechaConsulta' => $expediente['FechaConsulta'],
                'estadoExpediente' => $expediente['EstadoExpediente'],
                'nombrePaciente' => $expediente['NombrePaciente'],
                'nombreMedico' => $expediente['NombreMedico'],
                'motivoConsulta' => $expediente['MotivoConsulta']
            ]
        ]);
    } catch (Exception $e) {
        // Revertir transaccion en caso de error
        mysqli_rollback($conexion);
        throw $e;
    }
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
