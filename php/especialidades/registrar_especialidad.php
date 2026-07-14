<?php
/* Registrar Especialidad - crea una nueva especialidad medica */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    // incluimos la conexion a la base de datos
    require_once '../../config/database.php';

    // verificamos que venga por POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Metodo no permitido");
    }

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // recibimos los datos del formulario
    $nombre = isset($_POST['nombreEspecialidad']) ? trim($_POST['nombreEspecialidad']) : '';
    $descripcion = isset($_POST['descripcionEspecialidad']) ? trim($_POST['descripcionEspecialidad']) : '';
    $activa = isset($_POST['especialidadActiva']) ? 1 : 0;

    // validamos que los campos obligatorios no esten vacios
    if (empty($nombre) || empty($descripcion)) {
        throw new Exception("Todos los campos obligatorios deben ser completados");
    }

    // escapamos los datos para prevenir SQL injection
    $nombre = mysqli_real_escape_string($conexion, $nombre);
    $descripcion = mysqli_real_escape_string($conexion, $descripcion);

    // verificamos que no exista ya una especialidad con ese nombre
    $sqlCheck = "SELECT IdEspecialidad FROM especialidades WHERE NombreEspecialidad = '$nombre'";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) > 0) {
        throw new Exception("Ya existe una especialidad registrada con ese nombre");
    }

    // insertamos la nueva especialidad
    $sql = "INSERT INTO especialidades
            (NombreEspecialidad, Descripcion, Estatus)
            VALUES
            ('$nombre', '$descripcion', $activa)";

    if (mysqli_query($conexion, $sql)) {
        $especialidadId = mysqli_insert_id($conexion);

        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Crear Especialidad', 'Especialidades', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Especialidad registrada exitosamente",
            "especialidadId" => $especialidadId
        ]);
    } else {
        // Si hubo error en el INSERT
        throw new Exception("Error al registrar: " . mysqli_error($conexion));
    }
} catch (Exception $e) {
    // Si ocurrio cualquier error, lo enviamos como JSON
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    // Cerramos la conexion
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
