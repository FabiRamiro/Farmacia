<?php
/* Actualizar Expediente - modifica los datos clinicos de un expediente existente */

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
    $sintomas = isset($_POST['sintomas']) ? trim($_POST['sintomas']) : '';
    $diagnostico = isset($_POST['diagnostico']) ? trim($_POST['diagnostico']) : '';
    $tratamiento = isset($_POST['tratamiento']) ? trim($_POST['tratamiento']) : '';
    $recetaMedica = isset($_POST['recetaMedica']) ? trim($_POST['recetaMedica']) : '';
    $notasAdicionales = isset($_POST['notasAdicionales']) ? trim($_POST['notasAdicionales']) : '';
    $proximaCita = isset($_POST['proximaCita']) ? trim($_POST['proximaCita']) : null;
    $estadoExpediente = isset($_POST['estadoExpediente']) ? trim($_POST['estadoExpediente']) : '';

    if ($idExpediente <= 0) {
        throw new Exception("ID de expediente invalido");
    }

    // verificamos que el expediente exista
    $sqlVerificar = "SELECT IdExpediente, EstadoExpediente FROM expedienteclinico WHERE IdExpediente = $idExpediente";
    $resultadoVerificar = mysqli_query($conexion, $sqlVerificar);

    if (mysqli_num_rows($resultadoVerificar) === 0) {
        throw new Exception("El expediente no existe");
    }

    $expediente = mysqli_fetch_assoc($resultadoVerificar);

    // No permitir editar expedientes cerrados
    if ($expediente['EstadoExpediente'] === 'Cerrado') {
        throw new Exception("No se pueden modificar expedientes cerrados");
    }

    // Construir actualizacion dinamica
    $updateFields = [];

    if (isset($_POST['sintomas'])) {
        $sintomas = mysqli_real_escape_string($conexion, $sintomas);
        $updateFields[] = "Sintomas = '$sintomas'";
    }

    if (isset($_POST['diagnostico'])) {
        $diagnostico = mysqli_real_escape_string($conexion, $diagnostico);
        $updateFields[] = "Diagnostico = '$diagnostico'";
    }

    if (isset($_POST['tratamiento'])) {
        $tratamiento = mysqli_real_escape_string($conexion, $tratamiento);
        $updateFields[] = "Tratamiento = '$tratamiento'";
    }

    if (isset($_POST['recetaMedica'])) {
        $recetaMedica = mysqli_real_escape_string($conexion, $recetaMedica);
        $updateFields[] = "RecetaMedica = '$recetaMedica'";
    }

    if (isset($_POST['notasAdicionales'])) {
        $notasAdicionales = mysqli_real_escape_string($conexion, $notasAdicionales);
        $updateFields[] = "NotasAdicionales = '$notasAdicionales'";
    }

    if (isset($_POST['proximaCita'])) {
        if (!empty($proximaCita)) {
            $proximaCita = mysqli_real_escape_string($conexion, $proximaCita);
            $updateFields[] = "ProximaCita = '$proximaCita'";
        } else {
            $updateFields[] = "ProximaCita = NULL";
        }
    }

    if (!empty($estadoExpediente)) {
        $estadosPermitidos = ['Abierto', 'En Proceso', 'Cerrado'];
        if (!in_array($estadoExpediente, $estadosPermitidos)) {
            throw new Exception("Estado de expediente no valido");
        }
        $updateFields[] = "EstadoExpediente = '$estadoExpediente'";
    }

    if (empty($updateFields)) {
        throw new Exception("No hay datos para actualizar");
    }

    // Ejecutar actualizacion
    $sqlUpdate = "UPDATE expedienteclinico SET " . implode(', ', $updateFields) . " WHERE IdExpediente = $idExpediente";

    if (!mysqli_query($conexion, $sqlUpdate)) {
        throw new Exception("Error al actualizar expediente: " . mysqli_error($conexion));
    }

    // Registrar en bitacora
    session_start();
    $idUsuario = $_SESSION['usuario_id'] ?? 0;
    if ($idUsuario > 0) {
        $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                        VALUES ($idUsuario, 'Actualizar Expediente', 'Expedientes', NOW())";
        mysqli_query($conexion, $sqlBitacora);
    }

    echo json_encode([
        "success" => true,
        "mensaje" => "Expediente actualizado correctamente"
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
