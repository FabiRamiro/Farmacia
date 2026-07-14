<?php
/* obtener_permisos_disponibles.php - devuelve la lista de todos los modulos disponibles en el sistema */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// verificamos que haya sesion activa
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'mensaje' => 'Sesion no activa']);
    exit;
}

// definimos la lista de todos los modulos disponibles en el sistema
$modulos = [
    [
        'modulo' => 'dashboard',
        'nombre' => 'Dashboard',
        'descripcion' => 'Panel principal del sistema',
        'icono' => 'fas fa-home'
    ],
    [
        'modulo' => 'pacientes',
        'nombre' => 'Pacientes',
        'descripcion' => 'Gestion de pacientes',
        'icono' => 'fas fa-user-injured'
    ],
    [
        'modulo' => 'medicos',
        'nombre' => 'Medicos',
        'descripcion' => 'Gestion de medicos',
        'icono' => 'fas fa-user-md'
    ],
    [
        'modulo' => 'secretarios',
        'nombre' => 'Secretarios',
        'descripcion' => 'Gestion de secretarios',
        'icono' => 'fas fa-user-tie'
    ],
    [
        'modulo' => 'agenda',
        'nombre' => 'Agenda',
        'descripcion' => 'Calendario y citas',
        'icono' => 'fas fa-calendar-alt'
    ],
    [
        'modulo' => 'expedientes',
        'nombre' => 'Expedientes',
        'descripcion' => 'Expedientes clinicos',
        'icono' => 'fas fa-file-medical'
    ],
    [
        'modulo' => 'pagos',
        'nombre' => 'Pagos',
        'descripcion' => 'Gestion de pagos',
        'icono' => 'fas fa-credit-card'
    ],
    [
        'modulo' => 'servicios',
        'nombre' => 'Servicios',
        'descripcion' => 'Catalogo de servicios',
        'icono' => 'fas fa-dollar-sign'
    ],
    [
        'modulo' => 'reportes',
        'nombre' => 'Reportes',
        'descripcion' => 'Reportes del sistema',
        'icono' => 'fas fa-chart-bar'
    ],
    [
        'modulo' => 'bitacoras',
        'nombre' => 'Bitacoras',
        'descripcion' => 'Registro de actividades',
        'icono' => 'fas fa-history'
    ],
    [
        'modulo' => 'especialidades',
        'nombre' => 'Especialidades',
        'descripcion' => 'Catalogo de especialidades',
        'icono' => 'fas fa-stethoscope'
    ],
    [
        'modulo' => 'usuarios',
        'nombre' => 'Usuarios',
        'descripcion' => 'Gestion de usuarios (solo admin)',
        'icono' => 'fas fa-users-cog'
    ]
];

// retornamos la lista de modulos
echo json_encode([
    'success' => true,
    'data' => $modulos
]);
