<?php
/* obtener_permisos_usuario.php - obtiene los permisos asignados a un usuario especifico */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';

// verificamos que haya sesion activa
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'Sesion no activa']);
    exit;
}

// validamos que sea administrador
if ($_SESSION['rol'] !== 'Administrador') {
    echo json_encode(['success' => false, 'mensaje' => 'Solo administradores pueden ver permisos']);
    exit;
}

// obtenemos el id del usuario por get o post
$idUsuario = $_GET['idUsuario'] ?? $_POST['idUsuario'] ?? null;

// validamos que venga el id
if (!$idUsuario) {
    echo json_encode(['success' => false, 'mensaje' => 'ID de usuario requerido']);
    exit;
}

// consultamos los permisos del usuario en la base de datos
$stmt = $conexion->prepare("SELECT Permisos, Rol FROM usuariossistema WHERE IdUsuario = ?");
$stmt->bind_param("i", $idUsuario);
$stmt->execute();
$resultado = $stmt->get_result();

// verificamos que el usuario exista
if ($resultado->num_rows === 0) {
    echo json_encode(['success' => false, 'mensaje' => 'Usuario no encontrado']);
    exit;
}

$usuario = $resultado->fetch_assoc();
$permisos = [];

// decodificamos el json de permisos
if (!empty($usuario['Permisos'])) {
    $permisos = json_decode($usuario['Permisos'], true);
    if (!is_array($permisos)) {
        $permisos = [];
    }
}

// si es administrador, asignamos todos los permisos
if ($usuario['Rol'] === 'Administrador') {
    $permisos = ['dashboard', 'pacientes', 'medicos', 'secretarios', 'agenda', 'expedientes', 'pagos', 'servicios', 'reportes', 'bitacoras', 'especialidades', 'usuarios'];
}

// retornamos los permisos
echo json_encode([
    'success' => true,
    'permisos' => $permisos,
    'rol' => $usuario['Rol']
]);

// cerramos conexiones
$stmt->close();
$conexion->close();
