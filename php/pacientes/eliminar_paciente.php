<?php
/* Eliminar Paciente - desactiva un paciente del sistema */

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

    $idPaciente = isset($_POST['idPaciente']) ? intval($_POST['idPaciente']) : 0;

    if ($idPaciente <= 0) {
        throw new Exception("ID no valido");
    }

    // verificamos que el paciente exista
    $sqlCheck = "SELECT IdPaciente FROM controlpacientes WHERE IdPaciente = $idPaciente";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El paciente no existe");
    }

    // verificamos que no tenga citas pendientes
    $sqlCitas = "SELECT COUNT(*) as Total FROM controlagenda
                 WHERE IdPaciente = $idPaciente
                 AND EstadoCita IN ('Programada', 'En Proceso')";
    $resultCitas = mysqli_query($conexion, $sqlCitas);
    $rowCitas = mysqli_fetch_assoc($resultCitas);

    if ($rowCitas['Total'] > 0) {
        throw new Exception("No se puede eliminar el paciente porque tiene " .
            $rowCitas['Total'] . " cita(s) pendiente(s)");
    }

    // desactivamos el paciente (eliminacion logica)
    $sql = "UPDATE controlpacientes
            SET Estatus = 0
            WHERE IdPaciente = $idPaciente";

    if (mysqli_query($conexion, $sql)) {
        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Eliminar Paciente', 'Pacientes', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Paciente eliminado exitosamente"
        ]);
    } else {
        throw new Exception("Error al eliminar paciente: " . mysqli_error($conexion));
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
