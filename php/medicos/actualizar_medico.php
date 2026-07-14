<?php
/* Actualizar Medico - modifica los datos de un medico existente */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Metodo no permitido");
    }

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // recibimos los datos del formulario
    $idMedico = isset($_POST['idMedico']) ? intval($_POST['idMedico']) : 0;
    $nombre = isset($_POST['nombreMedico']) ? trim($_POST['nombreMedico']) : '';
    $apellidos = isset($_POST['apellidosMedico']) ? trim($_POST['apellidosMedico']) : '';
    $cedula = isset($_POST['cedulaMedico']) ? trim($_POST['cedulaMedico']) : '';
    $especialidad = isset($_POST['especialidadMedico']) ? trim($_POST['especialidadMedico']) : '';
    $telefono = isset($_POST['telefonoMedico']) ? trim($_POST['telefonoMedico']) : '';
    $email = isset($_POST['emailMedico']) ? trim($_POST['emailMedico']) : '';
    $fechaIngreso = isset($_POST['fechaIngresoMedico']) ? trim($_POST['fechaIngresoMedico']) : '';
    $horaInicio = isset($_POST['horaInicioMedico']) ? trim($_POST['horaInicioMedico']) : '';
    $horaFin = isset($_POST['horaFinMedico']) ? trim($_POST['horaFinMedico']) : '';
    $tarifa = isset($_POST['tarifaMedico']) ? trim($_POST['tarifaMedico']) : '';

    if ($idMedico <= 0) {
        throw new Exception("ID de medico no valido");
    }

    // validamos campos obligatorios
    if (
        empty($nombre) || empty($apellidos) || empty($cedula) || empty($especialidad) ||
        empty($telefono) || empty($email) || empty($fechaIngreso) ||
        empty($horaInicio) || empty($horaFin) || $tarifa === ''
    ) {
        throw new Exception("Todos los campos obligatorios deben ser completados");
    }

    // validamos el horario
    if (strtotime($horaInicio) === false || strtotime($horaFin) === false) {
        throw new Exception("El horario de atencion no es valido");
    }

    if (strtotime($horaInicio) >= strtotime($horaFin)) {
        throw new Exception("La hora de inicio debe ser menor que la hora de fin");
    }

    if (!is_numeric($tarifa) || floatval($tarifa) < 0) {
        throw new Exception("La tarifa debe ser un monto positivo");
    }

    // escapamos los datos para prevenir SQL injection
    $nombre = mysqli_real_escape_string($conexion, $nombre);
    $apellidos = mysqli_real_escape_string($conexion, $apellidos);
    $cedula = mysqli_real_escape_string($conexion, $cedula);
    $especialidad = mysqli_real_escape_string($conexion, $especialidad);
    $telefono = mysqli_real_escape_string($conexion, $telefono);
    $email = mysqli_real_escape_string($conexion, $email);
    $fechaIngreso = mysqli_real_escape_string($conexion, $fechaIngreso);
    $horaInicio = mysqli_real_escape_string($conexion, $horaInicio);
    $horaFin = mysqli_real_escape_string($conexion, $horaFin);
    $horarioAtencion = mysqli_real_escape_string($conexion, $horaInicio . ' - ' . $horaFin);
    $tarifa = number_format((float)$tarifa, 2, '.', '');

    $nombreCompleto = $nombre . " " . $apellidos;

    // verificamos que el medico exista
    $sqlCheck = "SELECT IdMedico FROM controlmedicos WHERE IdMedico = $idMedico";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El medico no existe");
    }

    // verificamos que no exista otro medico con la misma cedula
    $sqlDuplicate = "SELECT IdMedico FROM controlmedicos
                     WHERE CedulaProfesional = '$cedula'
                     AND IdMedico != $idMedico";
    $resultDuplicate = mysqli_query($conexion, $sqlDuplicate);

    if (mysqli_num_rows($resultDuplicate) > 0) {
        throw new Exception("Ya existe otro medico con esa cedula profesional");
    }

    // actualizamos el medico
    $sql = "UPDATE controlmedicos
            SET NombreCompleto = '$nombreCompleto',
                CedulaProfesional = '$cedula',
                EspecialidadId = '$especialidad',
                Telefono = '$telefono',
                CorreoElectronico = '$email',
                HorarioAtencion = '$horarioAtencion',
                TarifaConsulta = '$tarifa',
                FechaIngreso = '$fechaIngreso'
            WHERE IdMedico = $idMedico";

    if (mysqli_query($conexion, $sql)) {
        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Editar Medico', 'Medicos', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Medico actualizado exitosamente"
        ]);
    } else {
        throw new Exception("Error al actualizar medico: " . mysqli_error($conexion));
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
