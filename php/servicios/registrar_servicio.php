<?php
/* registrar_servicio.php - registramos un nuevo servicio en la base de datos */

// configuramos el reporte de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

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

    // recibimos los datos del formulario
    $nombreServicio = isset($_POST['nombreServicio']) ? trim($_POST['nombreServicio']) : '';
    $precio = isset($_POST['precio']) ? trim($_POST['precio']) : '';
    $categoria = isset($_POST['categoria']) ? trim($_POST['categoria']) : '';
    $especialidadId = isset($_POST['especialidadId']) ? trim($_POST['especialidadId']) : NULL;
    $duracion = isset($_POST['duracion']) ? trim($_POST['duracion']) : NULL;
    $activo = isset($_POST['activo']) ? 1 : 0;

    // validamos los campos requeridos
    if (empty($nombreServicio) || empty($precio) || empty($categoria)) {
        throw new Exception("Los campos nombre, precio y categoria son obligatorios");
    }

    // validamos que el precio sea un numero positivo
    if (!is_numeric($precio) || $precio < 0) {
        throw new Exception("El precio debe ser un valor numerico positivo");
    }

    // escapamos los datos para prevenir inyeccion sql
    $nombreServicio = mysqli_real_escape_string($conexion, $nombreServicio);
    $precio = floatval($precio);
    $categoria = mysqli_real_escape_string($conexion, $categoria);

    // preparamos el id de especialidad
    if (empty($especialidadId)) {
        $especialidadId = NULL;
    } else {
        $especialidadId = intval($especialidadId);
    }

    // preparamos la duracion del servicio
    if (empty($duracion)) {
        $duracion = NULL;
    } else {
        $duracion = intval($duracion);
    }

    // insertamos el nuevo servicio en la base de datos
    $sql = "INSERT INTO gestorservicios
            (DescripcionServicio, CostoBase, Categoria, EspecialidadId, Duracion, Estatus)
            VALUES
            ('$nombreServicio', $precio, '$categoria', " .
        ($especialidadId === NULL ? "NULL" : $especialidadId) . ", " .
        ($duracion === NULL ? "NULL" : $duracion) . ", $activo)";

    if (mysqli_query($conexion, $sql)) {
        // obtenemos el id del servicio insertado
        $servicioId = mysqli_insert_id($conexion);

        // registramos la accion en la bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Crear Servicio', 'Servicios', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        // respondemos con exito
        echo json_encode([
            "success" => true,
            "mensaje" => "Servicio registrado exitosamente",
            "servicioId" => $servicioId
        ]);
    } else {
        throw new Exception("Error al registrar: " . mysqli_error($conexion));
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
