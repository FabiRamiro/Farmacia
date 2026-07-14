<?php
/* Eliminar Servicio de Expediente - quita un servicio asociado a un expediente */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // validamos que el metodo sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Metodo no permitido");
    }

    $idExpedienteServicio = isset($_POST['idExpedienteServicio']) ? intval($_POST['idExpedienteServicio']) : 0;

    if ($idExpedienteServicio <= 0) {
        throw new Exception("ID de servicio invalido");
    }

    // verificamos que el servicio exista y obtenemos el expediente relacionado
    $sqlVerificar = "SELECT es.IdExpedienteServicio, es.IdExpediente, e.EstadoExpediente
                     FROM expedienteservicios es
                     INNER JOIN expedienteclinico e ON e.IdExpediente = es.IdExpediente
                     WHERE es.IdExpedienteServicio = $idExpedienteServicio";

    $resultado = mysqli_query($conexion, $sqlVerificar);

    if (mysqli_num_rows($resultado) === 0) {
        throw new Exception("El servicio no existe");
    }

    $datos = mysqli_fetch_assoc($resultado);

    // no permitimos eliminar servicios de expedientes cerrados
    if ($datos['EstadoExpediente'] === 'Cerrado') {
        throw new Exception("No se pueden eliminar servicios de expedientes cerrados");
    }

    // eliminamos el servicio
    $sqlDelete = "DELETE FROM expedienteservicios WHERE IdExpedienteServicio = $idExpedienteServicio";

    if (!mysqli_query($conexion, $sqlDelete)) {
        throw new Exception("Error al eliminar servicio: " . mysqli_error($conexion));
    }

    echo json_encode([
        "success" => true,
        "mensaje" => "Servicio eliminado correctamente"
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
