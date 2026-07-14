<?php
/* Eliminar Especialidad - borra una especialidad del sistema */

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

    $id = isset($_POST['idEspecialidad']) ? intval($_POST['idEspecialidad']) : 0;

    if ($id <= 0) {
        throw new Exception("ID no valido");
    }

    // verificamos que la especialidad exista
    $sqlCheck = "SELECT IdEspecialidad FROM especialidades WHERE IdEspecialidad = $id";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("La especialidad no existe");
    }

    // verificamos que no tenga medicos asignados
    $sqlMedicos = "SELECT COUNT(*) as Total FROM controlmedicos
                   WHERE EspecialidadId = $id AND Estatus = 1";
    $resultMedicos = mysqli_query($conexion, $sqlMedicos);
    $rowMedicos = mysqli_fetch_assoc($resultMedicos);

    if ($rowMedicos['Total'] > 0) {
        throw new Exception("No se puede eliminar la especialidad porque tiene " .
            $rowMedicos['Total'] . " medico(s) asignado(s)");
    }

    // eliminamos la especialidad
    $sql = "DELETE FROM especialidades WHERE IdEspecialidad = $id";

    if (mysqli_query($conexion, $sql)) {
        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Eliminar Especialidad', 'Especialidades', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Especialidad eliminada exitosamente"
        ]);
    } else {
        throw new Exception("Error al eliminar: " . mysqli_error($conexion));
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
