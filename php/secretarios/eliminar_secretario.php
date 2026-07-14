<?php
/* Eliminar Secretario - desactiva un secretario y su usuario asociado */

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

    $idSecretario = isset($_POST['idSecretario']) ? intval($_POST['idSecretario']) : 0;

    if ($idSecretario <= 0) {
        throw new Exception("ID no valido");
    }

    // verificamos que el secretario exista
    $sqlCheck = "SELECT IdUsuario FROM controlsecretarios WHERE IdSecretario = $idSecretario";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El secretario no existe");
    }

    $row = mysqli_fetch_assoc($resultCheck);
    $idUsuario = $row['IdUsuario'];

    // iniciamos transaccion
    mysqli_begin_transaction($conexion);

    try {
        // desactivamos las asignaciones de medicos
        $sqlRelaciones = "UPDATE secretariosmedicos
                         SET Estatus = 0
                         WHERE IdSecretario = $idSecretario";
        mysqli_query($conexion, $sqlRelaciones);

        // desactivamos el usuario
        if ($idUsuario) {
            $sqlUsuario = "UPDATE usuariossistema
                          SET Activo = 0
                          WHERE IdUsuario = $idUsuario";
            mysqli_query($conexion, $sqlUsuario);
        }

        // desactivamos el secretario
        $sqlSecretario = "UPDATE controlsecretarios
                         SET Estatus = 0
                         WHERE IdSecretario = $idSecretario";

        if (!mysqli_query($conexion, $sqlSecretario)) {
            throw new Exception("Error al eliminar secretario: " . mysqli_error($conexion));
        }

        mysqli_commit($conexion);

        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Eliminar Secretario', 'Secretarios', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Secretario/a eliminado/a exitosamente"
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
