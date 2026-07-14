<?php
/* Asignar Medico a Secretario - crea o reactiva la relacion entre secretario y medico */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    // verificamos que lleguen datos por POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Metodo no permitido");
    }

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // recibimos y validamos los datos
    $idSecretario = isset($_POST['idSecretario']) ? intval($_POST['idSecretario']) : 0;
    $idMedico = isset($_POST['idMedico']) ? intval($_POST['idMedico']) : 0;

    if ($idSecretario <= 0 || $idMedico <= 0) {
        throw new Exception("IDs no validos");
    }

    // verificamos que el secretario exista
    $sqlCheckSecretario = "SELECT IdSecretario FROM controlsecretarios WHERE IdSecretario = $idSecretario";
    $resultCheck = mysqli_query($conexion, $sqlCheckSecretario);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El secretario no existe");
    }

    // verificamos que el medico exista
    $sqlCheckMedico = "SELECT IdMedico FROM controlmedicos WHERE IdMedico = $idMedico";
    $resultCheck = mysqli_query($conexion, $sqlCheckMedico);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El medico no existe");
    }

    // verificamos si ya existe la asignacion
    $sqlCheckAsignacion = "SELECT IdRelacion, Estatus
                           FROM secretariosmedicos
                           WHERE IdSecretario = $idSecretario
                           AND IdMedico = $idMedico";
    $resultCheck = mysqli_query($conexion, $sqlCheckAsignacion);

    if (mysqli_num_rows($resultCheck) > 0) {
        // Si existe pero esta inactiva, la reactivamos
        $row = mysqli_fetch_assoc($resultCheck);
        if ($row['Estatus'] == 0) {
            $sqlUpdate = "UPDATE secretariosmedicos
                         SET Estatus = 1, FechaAsignacion = NOW()
                         WHERE IdRelacion = " . $row['IdRelacion'];

            if (!mysqli_query($conexion, $sqlUpdate)) {
                throw new Exception("Error al reactivar la asignacion: " . mysqli_error($conexion));
            }

            // Registrar en bitacora
            session_start();
            $idUsuario = $_SESSION['usuario_id'] ?? 0;
            if ($idUsuario > 0) {
                $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                                VALUES ($idUsuario, 'Asignar Medico', 'Secretarios', NOW())";
                mysqli_query($conexion, $sqlBitacora);
            }

            echo json_encode([
                "success" => true,
                "mensaje" => "Medico reasignado exitosamente"
            ]);
        } else {
            throw new Exception("Este medico ya esta asignado a este secretario");
        }
    } else {
        // Insertamos la nueva asignacion
        $sqlInsert = "INSERT INTO secretariosmedicos
                     (IdSecretario, IdMedico, FechaAsignacion, Estatus)
                     VALUES
                     ($idSecretario, $idMedico, NOW(), 1)";

        if (!mysqli_query($conexion, $sqlInsert)) {
            throw new Exception("Error al asignar medico: " . mysqli_error($conexion));
        }

        // Registrar en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Asignar Medico', 'Secretarios', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Medico asignado exitosamente",
            "relacionId" => mysqli_insert_id($conexion)
        ]);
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
