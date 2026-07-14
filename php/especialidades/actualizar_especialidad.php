<?php
/* Actualizar Especialidad - modifica los datos de una especialidad existente */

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
    $id = isset($_POST['idEspecialidad']) ? intval($_POST['idEspecialidad']) : 0;
    $nombre = isset($_POST['nombreEspecialidad']) ? trim($_POST['nombreEspecialidad']) : '';
    $descripcion = isset($_POST['descripcionEspecialidad']) ? trim($_POST['descripcionEspecialidad']) : '';
    $activa = isset($_POST['especialidadActiva']) ? 1 : 0;

    if ($id <= 0) {
        throw new Exception("ID no valido");
    }

    if (empty($nombre) || empty($descripcion)) {
        throw new Exception("Todos los campos obligatorios deben ser completados");
    }

    // escapamos los datos para prevenir SQL injection
    $nombre = mysqli_real_escape_string($conexion, $nombre);
    $descripcion = mysqli_real_escape_string($conexion, $descripcion);

    // verificamos que la especialidad exista
    $sqlCheck = "SELECT IdEspecialidad FROM especialidades WHERE IdEspecialidad = $id";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("La especialidad no existe");
    }

    // verificamos que no exista otra especialidad con el mismo nombre
    $sqlDuplicate = "SELECT IdEspecialidad FROM especialidades
                     WHERE NombreEspecialidad = '$nombre'
                     AND IdEspecialidad != $id";
    $resultDuplicate = mysqli_query($conexion, $sqlDuplicate);

    if (mysqli_num_rows($resultDuplicate) > 0) {
        throw new Exception("Ya existe otra especialidad con ese nombre");
    }

    // actualizamos la especialidad
    $sql = "UPDATE especialidades
            SET NombreEspecialidad = '$nombre',
                Descripcion = '$descripcion',
                Estatus = $activa
            WHERE IdEspecialidad = $id";

    if (mysqli_query($conexion, $sql)) {
        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Editar Especialidad', 'Especialidades', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Especialidad actualizada exitosamente"
        ]);
    } else {
        throw new Exception("Error al actualizar: " . mysqli_error($conexion));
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
