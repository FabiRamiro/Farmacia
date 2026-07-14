<?php
/* Logout - cierra la sesion del usuario y registra en bitacora */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/database.php';

// si hay sesion, registramos el logout en bitacora
if (isset($_SESSION['usuario_id'])) {
    $bitacoraStmt = $conexion->prepare("INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) VALUES (?, 'Logout', 'Autenticacion', NOW())");
    $bitacoraStmt->bind_param("i", $_SESSION['usuario_id']);
    $bitacoraStmt->execute();
    $conexion->close();
}

// destruimos la sesion
session_destroy();

echo json_encode(['success' => true, 'message' => 'Sesion cerrada correctamente']);
