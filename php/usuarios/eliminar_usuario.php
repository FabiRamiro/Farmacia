<?php
/* eliminar_usuario.php - desactiva un usuario del sistema (soft delete) */

session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// verificamos que sea administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// obtenemos los datos del post
$data = json_decode(file_get_contents('php://input'), true);
$idUsuario = isset($data['idUsuario']) ? intval($data['idUsuario']) : 0;

// validamos que el id sea valido
if ($idUsuario <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario invalido']);
    exit;
}

// no permitimos que el admin se desactive a si mismo
if ($idUsuario == $_SESSION['usuario_id']) {
    echo json_encode(['success' => false, 'message' => 'No puedes desactivarte a ti mismo']);
    exit;
}

try {
    // hacemos soft delete: desactivamos en lugar de eliminar
    $stmt = $conexion->prepare("UPDATE usuariossistema SET Activo = 0 WHERE IdUsuario = ?");
    $stmt->bind_param("i", $idUsuario);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        // registramos la accion en bitacora
        $idUsuarioSesion = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuarioSesion > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuarioSesion, 'Eliminar Usuario', 'Usuarios', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode(['success' => true, 'message' => 'Usuario desactivado correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado o ya estaba desactivado']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// cerramos conexion
$conexion->close();
