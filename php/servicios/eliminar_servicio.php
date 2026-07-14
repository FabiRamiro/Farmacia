<?php
/* eliminar_servicio.php - eliminamos un servicio cambiando su estatus a inactivo (borrado logico) */

// configuramos el reporte de errores
error_reporting(E_ALL);
ini_set('display_errors', 0); // no mostramos los errores al usuario
header('Content-Type: application/json; charset=utf-8'); // respondemos con json

try {
    // cargamos la conexion a la base de datos
    require_once '../../config/database.php';

    // verificamos que el metodo sea POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Metodo no permitido");
    }

    // verificamos la conexion a la base de datos
    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // recibimos el id del servicio a eliminar
    $idServicio = isset($_POST['idServicio']) ? intval($_POST['idServicio']) : 0;

    // validamos que el id sea valido
    if ($idServicio <= 0) {
        throw new Exception("ID de servicio invalido");
    }

    // verificamos que el servicio exista en la base de datos
    $sqlCheck = "SELECT IdServicio FROM gestorservicios WHERE IdServicio = $idServicio";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("La servicio no existe");
    }

    // cambiamos el estatus a 0 para marcarlo como inactivo (borrado logico)
    $sql = "UPDATE gestorservicios SET Estatus = 0 WHERE IdServicio = $idServicio";

    if (mysqli_query($conexion, $sql)) {
        // registramos la accion en la bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Eliminar Servicio', 'Servicios', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        // respondemos con exito
        echo json_encode([
            "success" => true,
            "mensaje" => "Servicio eliminado exitosamente"
        ]);
    } else {
        throw new Exception("Error al eliminar: " . mysqli_error($conexion));
    }
} catch (Exception $e) {
    // devolvemos el error en formato json
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    // cerramos la conexion a la base de datos
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
