<?php
/* guardar_usuario.php - crea o actualiza un usuario del sistema */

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

// extraemos los campos del usuario
$idUsuario = isset($data['idUsuario']) ? intval($data['idUsuario']) : 0;
$usuario = isset($data['usuario']) ? trim($data['usuario']) : '';
$password = isset($data['password']) ? $data['password'] : '';
$rol = isset($data['rol']) ? $data['rol'] : '';
$activo = isset($data['activo']) ? intval($data['activo']) : 1;

// validamos campos requeridos
if (empty($usuario) || empty($rol)) {
    echo json_encode(['success' => false, 'message' => 'Usuario y rol son requeridos']);
    exit;
}

// validamos que el rol sea permitido
$rolesPermitidos = ['Administrador', 'Medico', 'Secretario', 'Secretaria', 'Paciente', 'Secretario'];
if (!in_array($rol, $rolesPermitidos)) {
    echo json_encode(['success' => false, 'message' => 'Rol no valido']);
    exit;
}

// obtenemos y procesamos los permisos
$permisos = isset($data['permisos']) && is_array($data['permisos']) ? $data['permisos'] : [];
$permisosJson = json_encode($permisos);

try {
    // verificamos si el nombre de usuario ya existe (excepto el actual al editar)
    $checkSql = "SELECT IdUsuario FROM usuariossistema WHERE Usuario = ? AND IdUsuario != ?";
    $checkStmt = $conexion->prepare($checkSql);
    $checkStmt->bind_param("si", $usuario, $idUsuario);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'El nombre de usuario ya existe']);
        exit;
    }

    if ($idUsuario > 0) {
        // actualizamos usuario existente
        if (!empty($password)) {
            // si viene contraseña, la actualizamos tambien
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $sql = "UPDATE usuariossistema SET Usuario = ?, ContrasenaHash = ?, Rol = ?, Activo = ?, Permisos = ? WHERE IdUsuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("sssisi", $usuario, $passwordHash, $rol, $activo, $permisosJson, $idUsuario);
        } else {
            // sin contraseña, solo actualizamos los demas campos
            $sql = "UPDATE usuariossistema SET Usuario = ?, Rol = ?, Activo = ?, Permisos = ? WHERE IdUsuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("ssisi", $usuario, $rol, $activo, $permisosJson, $idUsuario);
        }
        $stmt->execute();

        // registramos la accion en bitacora
        $idUsuarioSesion = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuarioSesion > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuarioSesion, 'Editar Usuario', 'Usuarios', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode(['success' => true, 'message' => 'Usuario actualizado correctamente']);
    } else {
        // creamos nuevo usuario
        if (empty($password)) {
            echo json_encode(['success' => false, 'message' => 'La contrasena es requerida para nuevos usuarios']);
            exit;
        }
        // hasheamos la contraseña
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $sql = "INSERT INTO usuariossistema (Usuario, ContrasenaHash, Rol, Activo, Permisos, FechaCreacion) VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("sssis", $usuario, $passwordHash, $rol, $activo, $permisosJson);
        $stmt->execute();

        // registramos la accion en bitacora
        $idUsuarioSesion = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuarioSesion > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuarioSesion, 'Crear Usuario', 'Usuarios', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode(['success' => true, 'message' => 'Usuario creado correctamente', 'id' => $conexion->insert_id]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// cerramos conexion
$conexion->close();
