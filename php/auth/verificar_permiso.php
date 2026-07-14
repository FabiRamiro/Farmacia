<?php
/* Verificar Permiso - comprueba si el usuario tiene acceso a un modulo especifico */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';

// debe haber sesion activa
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'Sesion no activa']);
    exit;
}

// obtenemos el modulo que queremos verificar
$modulo = $_GET['modulo'] ?? $_POST['modulo'] ?? null;

if (!$modulo) {
    echo json_encode(['success' => false, 'mensaje' => 'Modulo requerido']);
    exit;
}

// buscamos permisos y rol del usuario
$stmt = $conexion->prepare("SELECT Permisos, Rol, IdMedico FROM usuariossistema WHERE IdUsuario = ?");
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    echo json_encode(['success' => false, 'mensaje' => 'Usuario no encontrado']);
    exit;
}

$usuario = $resultado->fetch_assoc();
$tienePermiso = false;
$esSoloLectura = false;
$filtroAplicado = null;
$idMedico = $usuario['IdMedico'];

// los admins tienen acceso total siempre
if ($usuario['Rol'] === 'Administrador') {
    echo json_encode([
        'success' => true,
        'tiene_permiso' => true,
        'es_solo_lectura' => false,
        'filtro_aplicado' => null
    ]);
    exit;
}

// decodificamos permisos del JSON
$permisos = [];
if (!empty($usuario['Permisos'])) {
    $permisos = json_decode($usuario['Permisos'], true);
    if (!is_array($permisos)) {
        $permisos = [];
    }
}

// verificamos si tiene el permiso para este modulo
$tienePermiso = in_array($modulo, $permisos);

// reglas especiales para medicos: solo ven sus propios datos
if ($usuario['Rol'] === 'Medico' && $tienePermiso) {
    if ($modulo === 'pagos') {
        // en pagos solo pueden ver, no editar
        $esSoloLectura = true;
        $filtroAplicado = 'medico';
    } elseif ($modulo === 'expedientes') {
        // en expedientes ven solo los suyos
        $filtroAplicado = 'medico';
    }
}

echo json_encode([
    'success' => true,
    'tiene_permiso' => $tienePermiso,
    'es_solo_lectura' => $esSoloLectura,
    'filtro_aplicado' => $filtroAplicado,
    'id_medico' => $idMedico
]);

$stmt->close();
$conexion->close();
