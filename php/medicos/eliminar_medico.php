<?php
/* Eliminar Medico - desactiva un medico y su usuario asociado */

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

    $idMedico = isset($_POST['idMedico']) ? intval($_POST['idMedico']) : 0;

    if ($idMedico <= 0) {
        throw new Exception("ID no valido");
    }

    // verificamos que el medico exista
    $sqlCheck = "SELECT IdMedico FROM controlmedicos WHERE IdMedico = $idMedico";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El medico no existe");
    }

    // verificamos que no tenga citas pendientes
    $sqlCitas = "SELECT COUNT(*) as Total FROM controlagenda
                 WHERE IdMedico = $idMedico
                 AND EstadoCita IN ('Programada', 'En Proceso')";
    $resultCitas = mysqli_query($conexion, $sqlCitas);
    $rowCitas = mysqli_fetch_assoc($resultCitas);

    if ($rowCitas['Total'] > 0) {
        throw new Exception("No se puede eliminar el medico porque tiene " .
            $rowCitas['Total'] . " cita(s) pendiente(s)");
    }

    // iniciamos transaccion para que si falla algo se revierta todo
    mysqli_begin_transaction($conexion);

    try {
        // desactivamos el usuario asociado
        $sqlUsuario = "UPDATE usuariossistema
                       SET Activo = 0
                       WHERE IdMedico = $idMedico";
        mysqli_query($conexion, $sqlUsuario);

        // desactivamos el medico
        $sqlMedico = "UPDATE controlmedicos
                      SET Estatus = 0
                      WHERE IdMedico = $idMedico";

        if (!mysqli_query($conexion, $sqlMedico)) {
            throw new Exception("Error al eliminar medico: " . mysqli_error($conexion));
        }

        mysqli_commit($conexion);

        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Eliminar Medico', 'Medicos', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Medico eliminado exitosamente"
        ]);
    } catch (Exception $e) {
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
