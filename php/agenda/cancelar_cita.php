<?php
/* Cancelar Cita - cambia el estado de una cita a cancelada */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // Validamos que el metodo sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Metodo no permitido");
    }

    // Obtenemos los datos
    $idCita = isset($_POST['idCita']) ? intval($_POST['idCita']) : 0;
    $motivo = isset($_POST['motivo']) ? trim($_POST['motivo']) : 'Cancelada por el usuario';

    // Validamos que el ID de la cita sea valido
    if ($idCita <= 0) {
        throw new Exception("ID de cita invalido");
    }

    // Verificamos que la cita exista
    $sqlVerificar = "SELECT IdCita, EstadoCita FROM controlagenda WHERE IdCita = $idCita";
    $resultadoVerificar = mysqli_query($conexion, $sqlVerificar);

    if (mysqli_num_rows($resultadoVerificar) === 0) {
        throw new Exception("La cita no existe");
    }

    $cita = mysqli_fetch_assoc($resultadoVerificar);

    // Verificamos que la cita no este ya cancelada o atendida
    if ($cita['EstadoCita'] === 'Cancelada') {
        throw new Exception("La cita ya esta cancelada");
    }

    if ($cita['EstadoCita'] === 'Atendida') {
        throw new Exception("No se puede cancelar una cita que ya fue atendida");
    }

    // Escapamos el motivo
    $motivo = mysqli_real_escape_string($conexion, $motivo);

    // Actualizamos el estado de la cita
    $sqlUpdate = "UPDATE controlagenda
                  SET EstadoCita = 'Cancelada',
                      Observaciones = CONCAT(COALESCE(Observaciones, ''), ' | Cancelada: $motivo')
                  WHERE IdCita = $idCita";

    if (!mysqli_query($conexion, $sqlUpdate)) {
        throw new Exception("Error al cancelar la cita: " . mysqli_error($conexion));
    }

    // Registramos en la bitacora
    session_start();
    $idUsuario = $_SESSION['usuario_id'] ?? 0;
    if ($idUsuario > 0) {
        $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso)
                        VALUES ($idUsuario, 'Cancelar Cita', 'Citas', NOW())";
        mysqli_query($conexion, $sqlBitacora);
    }

    echo json_encode([
        "success" => true,
        "mensaje" => "Cita cancelada correctamente"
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
