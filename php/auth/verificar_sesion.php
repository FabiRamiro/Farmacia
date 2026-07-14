<?php
/* Verificar Sesion - comprueba si la sesion sigue activa y devuelve permisos */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// si no hay sesion, devolvemos false
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['activa' => false, 'message' => 'No hay sesion activa']);
    exit;
}

// calculamos tiempos de sesion
$tiempoActual = time();
$ultimoAcceso = $_SESSION['ultimo_acceso'] ?? $tiempoActual;
$tiempoExpiracion = $_SESSION['tiempo_expiracion'] ?? 1800;
$mantenerSesion = $_SESSION['mantener_sesion'] ?? false;

$tiempoTranscurrido = $tiempoActual - $ultimoAcceso;

// si la sesion expiro, la destruimos y registramos en bitacora
if (!$mantenerSesion && $tiempoTranscurrido > $tiempoExpiracion) {
    require_once '../../config/database.php';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $bitacoraStmt = $conexion->prepare("INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, DireccionIP, FechaAcceso) VALUES (?, 'Sesion expirada', ?, NOW())");
    $bitacoraStmt->bind_param("is", $_SESSION['usuario_id'], $ip);
    $bitacoraStmt->execute();
    $conexion->close();

    session_destroy();
    echo json_encode([
        'activa' => false,
        'expirada' => true,
        'message' => 'La sesion ha expirado por inactividad'
    ]);
    exit;
}

// actualizamos el ultimo acceso
$_SESSION['ultimo_acceso'] = $tiempoActual;

// calculamos tiempo restante
$tiempoRestante = $tiempoExpiracion - $tiempoTranscurrido;
if ($tiempoRestante < 0) $tiempoRestante = $tiempoExpiracion;

// obtenemos permisos del usuario
require_once '../../config/database.php';
$permisos = [];

$stmt = $conexion->prepare("SELECT Permisos, Rol FROM usuariossistema WHERE IdUsuario = ?");
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    $usuario = $resultado->fetch_assoc();

    // los admins tienen todos los permisos
    if ($usuario['Rol'] === 'Administrador') {
        $permisos = ['dashboard', 'pacientes', 'medicos', 'secretarios', 'agenda', 'expedientes', 'pagos', 'servicios', 'reportes', 'bitacoras', 'especialidades', 'usuarios'];
    } else {
        // otros roles: decodificamos sus permisos del JSON
        if (!empty($usuario['Permisos'])) {
            $permisos = json_decode($usuario['Permisos'], true);
            if (!is_array($permisos)) {
                $permisos = [];
            }
        }
    }
}

$stmt->close();
$conexion->close();

// devolvemos estado de sesion y permisos
echo json_encode([
    'activa' => true,
    'usuario' => $_SESSION['usuario'],
    'rol' => $_SESSION['rol'],
    'idUsuario' => $_SESSION['usuario_id'],
    'mantenerSesion' => $mantenerSesion,
    'tiempoRestante' => $tiempoRestante,
    'tiempoExpiracion' => $tiempoExpiracion,
    'permisos' => $permisos
]);
