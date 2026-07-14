<?php
/* Agregar Servicio a Expediente - asocia un servicio medico a un expediente clinico */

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

    // recibimos los datos del formulario
    $idExpediente = isset($_POST['idExpediente']) ? intval($_POST['idExpediente']) : 0;
    $idServicio = isset($_POST['idServicio']) ? intval($_POST['idServicio']) : 0;
    $cantidad = isset($_POST['cantidad']) ? intval($_POST['cantidad']) : 1;
    $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';

    if ($idExpediente <= 0) {
        throw new Exception("ID de expediente invalido");
    }

    if ($idServicio <= 0) {
        throw new Exception("ID de servicio invalido");
    }

    if ($cantidad <= 0) {
        throw new Exception("La cantidad debe ser mayor a 0");
    }

    // Verificar que el expediente exista y no este cerrado
    $sqlExpediente = "SELECT IdExpediente, EstadoExpediente FROM expedienteclinico WHERE IdExpediente = $idExpediente";
    $resultadoExpediente = mysqli_query($conexion, $sqlExpediente);

    if (mysqli_num_rows($resultadoExpediente) === 0) {
        throw new Exception("El expediente no existe");
    }

    $expediente = mysqli_fetch_assoc($resultadoExpediente);

    if ($expediente['EstadoExpediente'] === 'Cerrado') {
        throw new Exception("No se pueden agregar servicios a expedientes cerrados");
    }

    // Verificar que el servicio exista y este activo
    $sqlServicio = "SELECT IdServicio, DescripcionServicio, CostoBase FROM gestorservicios WHERE IdServicio = $idServicio AND Estatus = 1";
    $resultadoServicio = mysqli_query($conexion, $sqlServicio);

    if (mysqli_num_rows($resultadoServicio) === 0) {
        throw new Exception("El servicio no existe o esta inactivo");
    }

    $servicio = mysqli_fetch_assoc($resultadoServicio);
    $precioUnitario = floatval($servicio['CostoBase']);
    $subtotal = $precioUnitario * $cantidad;

    // Escapar observaciones
    $observaciones = mysqli_real_escape_string($conexion, $observaciones);

    // Insertar el servicio en el expediente
    $sqlInsert = "INSERT INTO expedienteservicios 
                  (IdExpediente, IdServicio, Cantidad, PrecioUnitario, Subtotal, Observaciones)
                  VALUES 
                  ($idExpediente, $idServicio, $cantidad, $precioUnitario, $subtotal, '$observaciones')";

    if (!mysqli_query($conexion, $sqlInsert)) {
        throw new Exception("Error al agregar servicio: " . mysqli_error($conexion));
    }

    $idExpedienteServicio = mysqli_insert_id($conexion);

    // Registrar en bitacora
    session_start();
    $idUsuario = $_SESSION['usuario_id'] ?? 0;
    if ($idUsuario > 0) {
        $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                        VALUES ($idUsuario, 'Agregar Servicio', 'Expedientes', NOW())";
        mysqli_query($conexion, $sqlBitacora);
    }

    echo json_encode([
        "success" => true,
        "mensaje" => "Servicio agregado correctamente",
        "servicio" => [
            'idExpedienteServicio' => $idExpedienteServicio,
            'idServicio' => $idServicio,
            'descripcionServicio' => $servicio['DescripcionServicio'],
            'cantidad' => $cantidad,
            'precioUnitario' => $precioUnitario,
            'subtotal' => $subtotal,
            'observaciones' => $observaciones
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
