<?php
/* Actualizar Paciente - modifica los datos de un paciente existente */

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
    $idPaciente = isset($_POST['idPaciente']) ? intval($_POST['idPaciente']) : 0;
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $apellidos = isset($_POST['apellidos']) ? trim($_POST['apellidos']) : '';
    $fechaNacimiento = isset($_POST['fechaNacimiento']) ? trim($_POST['fechaNacimiento']) : '';
    $genero = isset($_POST['genero']) ? trim($_POST['genero']) : '';
    $curp = isset($_POST['curp']) ? trim($_POST['curp']) : '';
    $telefono = isset($_POST['telefono']) ? trim($_POST['telefono']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $direccion = isset($_POST['direccion']) ? trim($_POST['direccion']) : '';
    $contactoEmergencia = isset($_POST['contactoEmergencia']) ? trim($_POST['contactoEmergencia']) : '';
    $telefonoEmergencia = isset($_POST['telefonoEmergencia']) ? trim($_POST['telefonoEmergencia']) : '';
    $alergias = isset($_POST['alergias']) ? trim($_POST['alergias']) : '';
    $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';

    if ($idPaciente <= 0) {
        throw new Exception("ID de paciente no valido");
    }

    // validamos campos obligatorios
    if (
        empty($nombre) || empty($apellidos) || empty($fechaNacimiento) ||
        empty($genero) || empty($telefono) || empty($curp)
    ) {
        throw new Exception("Todos los campos obligatorios deben ser completados");
    }

    // escapamos los datos para prevenir SQL injection
    $nombre = mysqli_real_escape_string($conexion, $nombre);
    $apellidos = mysqli_real_escape_string($conexion, $apellidos);
    $fechaNacimiento = mysqli_real_escape_string($conexion, $fechaNacimiento);
    $genero = mysqli_real_escape_string($conexion, $genero);
    $curp = mysqli_real_escape_string($conexion, $curp);
    $telefono = mysqli_real_escape_string($conexion, $telefono);
    $email = mysqli_real_escape_string($conexion, $email);
    $direccion = mysqli_real_escape_string($conexion, $direccion);
    $contactoEmergencia = mysqli_real_escape_string($conexion, $contactoEmergencia);
    $telefonoEmergencia = mysqli_real_escape_string($conexion, $telefonoEmergencia);
    $alergias = mysqli_real_escape_string($conexion, $alergias);
    $observaciones = mysqli_real_escape_string($conexion, $observaciones);

    $nombreCompleto = $nombre . " " . $apellidos;

    // verificamos que el paciente exista
    $sqlCheck = "SELECT IdPaciente FROM controlpacientes WHERE IdPaciente = $idPaciente";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El paciente no existe");
    }

    // verificamos que no exista otro paciente con el mismo CURP
    if (!empty($curp)) {
        $sqlDuplicate = "SELECT IdPaciente FROM controlpacientes
                         WHERE CURP = '$curp'
                         AND IdPaciente != $idPaciente";
        $resultDuplicate = mysqli_query($conexion, $sqlDuplicate);

        if (mysqli_num_rows($resultDuplicate) > 0) {
            throw new Exception("Ya existe otro paciente con ese CURP");
        }
    }

    // actualizamos los datos del paciente
    $sql = "UPDATE controlpacientes
            SET NombreCompleto = '$nombreCompleto',
                CURP = '$curp',
                FechaNacimiento = '$fechaNacimiento',
                Sexo = '$genero',
                Telefono = '$telefono',
                CorreoElectronico = '$email',
                Direccion = '$direccion',
                ContactoEmergencia = '$contactoEmergencia',
                TelefonoEmergencia = '$telefonoEmergencia',
                Alergias = '$alergias',
                AntecedentesMedicos = '$observaciones'
            WHERE IdPaciente = $idPaciente";

    if (mysqli_query($conexion, $sql)) {
        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Editar Paciente', 'Pacientes', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Paciente actualizado exitosamente"
        ]);
    } else {
        throw new Exception("Error al actualizar paciente: " . mysqli_error($conexion));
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
