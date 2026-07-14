<?php
/* actualizar_permisos_usuario.php - actualiza los permisos de acceso a modulos de un usuario */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';

// verificamos que haya sesion activa
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'Sesion no activa']);
    exit;
}

// validamos que sea administrador
if ($_SESSION['rol'] !== 'Administrador') {
    echo json_encode(['success' => false, 'mensaje' => 'Solo administradores pueden modificar permisos']);
    exit;
}

// obtenemos los datos del post
$input = json_decode(file_get_contents('php://input'), true);
$idUsuario = $input['idUsuario'] ?? null;
$permisos = $input['permisos'] ?? [];

// validamos que venga el id de usuario
if (!$idUsuario) {
    echo json_encode(['success' => false, 'mensaje' => 'ID de usuario requerido']);
    exit;
}

// validamos que los permisos sean un array
if (!is_array($permisos)) {
    echo json_encode(['success' => false, 'mensaje' => 'Permisos deben ser un array']);
    exit;
}

// convertimos los permisos a formato json
$permisosJson = json_encode($permisos);

// actualizamos los permisos en la base de datos
$stmt = $conexion->prepare("UPDATE usuariossistema SET Permisos = ? WHERE IdUsuario = ?");
$stmt->bind_param("si", $permisosJson, $idUsuario);

if ($stmt->execute()) {
    // registramos la accion en bitacora
    $bitacoraStmt = $conexion->prepare("INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo) VALUES (?, 'Actualizacion de permisos', 'Usuarios')");
    $bitacoraStmt->bind_param("i", $_SESSION['usuario_id']);
    $bitacoraStmt->execute();
    $bitacoraStmt->close();

    echo json_encode([
        'success' => true,
        'mensaje' => 'Permisos actualizados correctamente'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al actualizar permisos: ' . $stmt->error
    ]);
}

// cerramos conexiones
$stmt->close();
$conexion->close();
