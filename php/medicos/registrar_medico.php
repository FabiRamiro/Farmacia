<?php
/* Registrar Medico - crea un nuevo medico con su usuario de acceso */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    // verificamos que lleguen datos por POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Metodo no permitido");
    }

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // recibimos y validamos los datos del formulario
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

    // validamos los campos requeridos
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
    $horarioAtencion = $horaInicio . ' - ' . $horaFin;
    $horarioAtencion = mysqli_real_escape_string($conexion, $horarioAtencion);
    $tarifa = number_format((float)$tarifa, 2, '.', '');

    $nombreCompleto = $nombre . " " . $apellidos;

    // verificamos si ya existe un medico con esa cedula
    $sqlCheck = "SELECT IdMedico FROM controlmedicos WHERE CedulaProfesional = '$cedula'";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) > 0) {
        throw new Exception("Ya existe un medico registrado con esa cedula profesional");
    }

    // iniciamos transaccion para que si falla algo se revierta todo
    mysqli_begin_transaction($conexion);

    // insertamos el medico en la base de datos
    $sql = "INSERT INTO controlmedicos 
            (NombreCompleto, CedulaProfesional, EspecialidadId, Telefono, 
             CorreoElectronico, HorarioAtencion, TarifaConsulta, FechaIngreso, Estatus) 
            VALUES 
            ('$nombreCompleto', '$cedula', '$especialidad', '$telefono', 
             '$email', '$horarioAtencion', '$tarifa', '$fechaIngreso', 1)";

    if (!mysqli_query($conexion, $sql)) {
        throw new Exception("Error al registrar medico: " . mysqli_error($conexion));
    }

    $medicoId = mysqli_insert_id($conexion);

    // creamos el usuario para el medico (primer nombre.primer apellido en minusculas)
    $nombreUsuario = strtolower(explode(' ', $nombre)[0] . '.' . explode(' ', $apellidos)[0]);
    $contrasenaDefault = 'medico123';
    $contrasenaHash = password_hash($contrasenaDefault, PASSWORD_DEFAULT);

    $sqlUsuario = "INSERT INTO usuariossistema 
                   (Usuario, ContrasenaHash, Rol, IdMedico, Activo, FechaCreacion) 
                   VALUES 
                   ('$nombreUsuario', '$contrasenaHash', 'Medico', $medicoId, 1, NOW())";

    if (!mysqli_query($conexion, $sqlUsuario)) {
        mysqli_rollback($conexion);
        throw new Exception("Error al crear usuario del medico: " . mysqli_error($conexion));
    }

    // confirmamos la transaccion
    mysqli_commit($conexion);

    // registramos en bitacora
    session_start();
    $idUsuario = $_SESSION['usuario_id'] ?? 0;
    if ($idUsuario > 0) {
        $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                        VALUES ($idUsuario, 'Crear Medico', 'Medicos', NOW())";
        mysqli_query($conexion, $sqlBitacora);
    }

    echo json_encode([
        "success" => true,
        "mensaje" => "Medico registrado exitosamente. Usuario: $nombreUsuario, Contrasena: $contrasenaDefault",
        "medicoId" => $medicoId,
        "usuario" => $nombreUsuario
    ]);
} catch (Exception $e) {
    // Si hay error revertimos la transaccion
    if (isset($conexion)) {
        mysqli_rollback($conexion);
    }
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
