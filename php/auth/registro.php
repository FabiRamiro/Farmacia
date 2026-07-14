<?php
/* Registro - crea nuevos usuarios en el sistema */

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

// leemos los datos del formulario
$data = json_decode(file_get_contents('php://input'), true);

$nombre = isset($data['nombre']) ? trim($data['nombre']) : '';
$apellidos = isset($data['apellidos']) ? trim($data['apellidos']) : '';
$email = isset($data['email']) ? trim($data['email']) : '';
$usuario = isset($data['usuario']) ? trim($data['usuario']) : '';
$password = isset($data['password']) ? $data['password'] : '';
$confirmarPassword = isset($data['confirmarPassword']) ? $data['confirmarPassword'] : '';
$fechaNacimiento = isset($data['fechaNacimiento']) ? trim($data['fechaNacimiento']) : '';
$rol = isset($data['rol']) ? $data['rol'] : 'Paciente';

// validamos campos requeridos
$missing = [];
if (empty($nombre)) $missing[] = 'Nombre';
if (empty($apellidos)) $missing[] = 'Apellidos';
if (empty($usuario)) $missing[] = 'Usuario';
if (empty($password)) $missing[] = 'Contrasena';
if (empty($fechaNacimiento)) $missing[] = 'Fecha de Nacimiento';

if (!empty($missing)) {
    echo json_encode(['success' => false, 'message' => 'Faltan campos requeridos: ' . implode(', ', $missing)]);
    exit;
}

// validamos que las contrasenas coincidan
if ($password !== $confirmarPassword) {
    echo json_encode(['success' => false, 'message' => 'Las contrasenas no coinciden']);
    exit;
}

// minimo 6 caracteres para contrasena
if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'La contrasena debe tener al menos 6 caracteres']);
    exit;
}

// solo estos roles estan permitidos
$rolesPermitidos = ['Administrador', 'Medico', 'Enfermero', 'Enfermera', 'Paciente'];
if (!in_array($rol, $rolesPermitidos)) {
    echo json_encode(['success' => false, 'message' => 'Rol no valido']);
    exit;
}

try {
    // verificamos que el usuario no exista
    $checkStmt = $conexion->prepare("SELECT IdUsuario FROM usuariossistema WHERE Usuario = ?");
    $checkStmt->bind_param("s", $usuario);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'El nombre de usuario ya existe']);
        exit;
    }

    // hasheamos la contrasena con bcrypt
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $idPaciente = null;
    $idMedico = null;
    $idSecretario = null;

    // si es paciente, tambien lo registramos en controlpacientes
    if ($rol === 'Paciente') {
        $nombreCompleto = $nombre . ' ' . $apellidos;
        $pacienteStmt = $conexion->prepare("INSERT INTO controlpacientes (NombreCompleto, CorreoElectronico, FechaNacimiento, FechaRegistro) VALUES (?, ?, ?, NOW())");
        $pacienteStmt->bind_param("sss", $nombreCompleto, $email, $fechaNacimiento);
        $pacienteStmt->execute();
        $idPaciente = $conexion->insert_id;
    }

    // insertamos el usuario
    $stmt = $conexion->prepare("INSERT INTO usuariossistema (Usuario, ContrasenaHash, Rol, IdMedico, IdSecretario, IdPaciente, Activo, FechaCreacion) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
    $stmt->bind_param("sssiii", $usuario, $passwordHash, $rol, $idMedico, $idSecretario, $idPaciente);
    $stmt->execute();

    $nuevoIdUsuario = $conexion->insert_id;

    // registramos en bitacora
    $bitacoraStmt = $conexion->prepare("INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) VALUES (?, 'Registro', 'Autenticacion', NOW())");
    $bitacoraStmt->bind_param("i", $nuevoIdUsuario);
    $bitacoraStmt->execute();

    echo json_encode([
        'success' => true,
        'message' => 'Usuario registrado exitosamente',
        'data' => [
            'idUsuario' => $nuevoIdUsuario,
            'usuario' => $usuario,
            'rol' => $rol
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}

$conexion->close();
