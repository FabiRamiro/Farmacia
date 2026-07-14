<?php
/* Eliminar Expediente - elimina un expediente clinico (solo medicos) */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

// iniciamos sesion para verificar el rol del usuario
session_start();

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // validamos que el metodo sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Metodo no permitido");
    }

    // solo los medicos pueden eliminar expedientes
    if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Medico') {
        throw new Exception("Solo los medicos pueden eliminar expedientes");
    }

    $idExpediente = isset($_POST['idExpediente']) ? intval($_POST['idExpediente']) : 0;

    if ($idExpediente <= 0) {
        throw new Exception("ID de expediente invalido");
    }

    // verificamos que el expediente exista
    $sqlVerificar = "SELECT IdExpediente, EstadoExpediente, IdCita FROM expedienteclinico WHERE IdExpediente = $idExpediente";
    $resultado = mysqli_query($conexion, $sqlVerificar);

    if (mysqli_num_rows($resultado) === 0) {
        throw new Exception("El expediente no existe");
    }

    $expediente = mysqli_fetch_assoc($resultado);

    // No permitir eliminar expedientes cerrados (por seguridad e integridad)
    if ($expediente['EstadoExpediente'] === 'Cerrado') {
        throw new Exception("No se pueden eliminar expedientes cerrados. Contienen informacion de facturacion.");
    }

    // Iniciar transaccion
    mysqli_begin_transaction($conexion);

    try {
        // 1. Eliminar servicios asociados (se eliminan automaticamente por CASCADE, pero lo hacemos explicito)
        $sqlDeleteServicios = "DELETE FROM expedienteservicios WHERE IdExpediente = $idExpediente";
        mysqli_query($conexion, $sqlDeleteServicios);

        // 2. Si tiene una cita asociada, regresar la cita a estado "Programada"
        if ($expediente['IdCita']) {
            $sqlUpdateCita = "UPDATE controlagenda 
                             SET EstadoCita = 'Programada'
                             WHERE IdCita = {$expediente['IdCita']}";

            if (!mysqli_query($conexion, $sqlUpdateCita)) {
                throw new Exception("Error al actualizar cita: " . mysqli_error($conexion));
            }
        }

        // 3. Eliminar el expediente
        $sqlDelete = "DELETE FROM expedienteclinico WHERE IdExpediente = $idExpediente";

        if (!mysqli_query($conexion, $sqlDelete)) {
            throw new Exception("Error al eliminar expediente: " . mysqli_error($conexion));
        }

        // Confirmar transaccion
        mysqli_commit($conexion);

        // Registrar en bitacora
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Eliminar Expediente', 'Expedientes', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Expediente eliminado correctamente"
        ]);
    } catch (Exception $e) {
        // Revertir transaccion en caso de error
        mysqli_rollback($conexion);
        throw $e;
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
