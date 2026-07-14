<?php
/* Login - autenticacion de usuarios en el sistema */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';

// solo aceptamos POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido']);
    exit;
}

// leemos los datos del body
$data = json_decode(file_get_contents('php://input'), true);

$usuario = isset($data['usuario']) ? trim($data['usuario']) : '';
$password = isset($data['password']) ? $data['password'] : '';
$mantenerSesion = isset($data['mantenerSesion']) ? $data['mantenerSesion'] : false;

// validamos que vengan los datos
if (empty($usuario) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Usuario y contrasena son requeridos']);
    exit;
}

try {
    // buscamos el usuario en la BD
    $stmt = $conexion->prepare("SELECT IdUsuario, Usuario, ContrasenaHash, Rol, IdMedico, IdSecretario, IdPaciente, Activo FROM usuariossistema WHERE Usuario = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Usuario o contrasena incorrectos']);
        exit;
    }

    $user = $result->fetch_assoc();

    // verificamos que este activo
    if (!$user['Activo']) {
        echo json_encode(['success' => false, 'message' => 'Usuario desactivado. Contacte al administrador']);
        exit;
    }

    // verificamos la contrasena con password_verify
    if (!password_verify($password, $user['ContrasenaHash'])) {
        echo json_encode(['success' => false, 'message' => 'Usuario o contrasena incorrectos']);
        exit;
    }

    // actualizamos ultimo acceso
    $updateStmt = $conexion->prepare("UPDATE usuariossistema SET UltimoAcceso = NOW() WHERE IdUsuario = ?");
    $updateStmt->bind_param("i", $user['IdUsuario']);
    $updateStmt->execute();

    // registramos en bitacora
    $bitacoraStmt = $conexion->prepare("INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) VALUES (?, 'Login', 'Autenticacion', NOW())");
    $bitacoraStmt->bind_param("i", $user['IdUsuario']);
    $bitacoraStmt->execute();

    // guardamos datos en sesion
    $_SESSION['usuario_id'] = $user['IdUsuario'];
    $_SESSION['usuario'] = $user['Usuario'];
    $_SESSION['rol'] = $user['Rol'];
    $_SESSION['id_medico'] = $user['IdMedico'];
    $_SESSION['id_secretario'] = $user['IdSecretario'];
    $_SESSION['id_paciente'] = $user['IdPaciente'];
    $_SESSION['ultimo_acceso'] = time();
    $_SESSION['mantener_sesion'] = $mantenerSesion;

    // obtenemos permisos del usuario
    $permisos = [];
    if ($user['Rol'] === 'Administrador') {
        // los admins tienen todos los permisos
        $permisos = ['dashboard', 'pacientes', 'medicos', 'secretarios', 'agenda', 'expedientes', 'pagos', 'servicios', 'reportes', 'bitacoras', 'especialidades', 'usuarios'];
    } else {
        // otros roles: obtenemos sus permisos
        $permisosStmt = $conexion->prepare("SELECT Permisos FROM usuariossistema WHERE IdUsuario = ?");
        $permisosStmt->bind_param("i", $user['IdUsuario']);
        $permisosStmt->execute();
        $permisosResult = $permisosStmt->get_result();

        if ($permisosResult->num_rows > 0) {
            $permisosData = $permisosResult->fetch_assoc();
            if (!empty($permisosData['Permisos'])) {
                $permisos = json_decode($permisosData['Permisos'], true);
                if (!is_array($permisos)) {
                    $permisos = [];
                }
            }
        }
        $permisosStmt->close();
    }
    $_SESSION['permisos'] = $permisos;

    // tiempo de expiracion: 7 dias si mantiene sesion, 30 min si no
    if ($mantenerSesion) {
        $_SESSION['tiempo_expiracion'] = 604800;
    } else {
        $_SESSION['tiempo_expiracion'] = 1800;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Login exitoso',
        'data' => [
            'usuario' => $user['Usuario'],
            'rol' => $user['Rol'],
            'idUsuario' => $user['IdUsuario'],
            'mantenerSesion' => $mantenerSesion,
            'tiempoExpiracion' => $_SESSION['tiempo_expiracion']
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}

$conexion->close();
