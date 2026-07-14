<?php
/* obtener_usuarios.php - obtiene la lista de usuarios del sistema con filtros opcionales */

session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// verificamos que sea administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// obtenemos los filtros de busqueda
$busqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';
$rol = isset($_GET['rol']) ? trim($_GET['rol']) : '';

try {
    // armamos la consulta base
    $sql = "SELECT u.IdUsuario, u.Usuario, u.Rol, u.Activo, u.UltimoAcceso, u.FechaCreacion
            FROM usuariossistema u WHERE 1=1";
    $params = [];
    $types = "";

    // agregamos filtro por nombre de usuario si viene
    if (!empty($busqueda)) {
        $sql .= " AND u.Usuario LIKE ?";
        $params[] = "%$busqueda%";
        $types .= "s";
    }

    // agregamos filtro por rol si viene
    if (!empty($rol)) {
        $sql .= " AND u.Rol = ?";
        $params[] = $rol;
        $types .= "s";
    }

    // ordenamos por fecha de creacion descendente
    $sql .= " ORDER BY u.FechaCreacion DESC";

    // preparamos y ejecutamos la consulta
    $stmt = $conexion->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    // recorremos los resultados
    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }

    // retornamos la lista de usuarios
    echo json_encode(['success' => true, 'data' => $usuarios]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// cerramos conexion
$conexion->close();
