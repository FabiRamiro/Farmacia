<?php
/* Permisos Helper - funciones para validar permisos del usuario en el servidor */

// iniciamos sesion si no esta iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// obtiene los permisos del usuario actual desde la sesion
function obtenerPermisosUsuario()
{
    // si no hay sesion activa, retornamos array vacio
    if (!isset($_SESSION['usuario_id'])) {
        return [];
    }

    // si ya estan en sesion, los retornamos
    if (isset($_SESSION['permisos']) && is_array($_SESSION['permisos'])) {
        return $_SESSION['permisos'];
    }

    // si no estan en sesion, los obtenemos de la base de datos
    require_once __DIR__ . '/../../config/database.php';

    $permisos = [];
    $stmt = $conexion->prepare("SELECT Permisos, Rol FROM usuariossistema WHERE IdUsuario = ?");
    $stmt->bind_param("i", $_SESSION['usuario_id']);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();

        // si es administrador, tiene todos los permisos
        if ($usuario['Rol'] === 'Administrador') {
            $permisos = ['dashboard', 'pacientes', 'medicos', 'secretarios', 'agenda', 'expedientes', 'pagos', 'servicios', 'reportes', 'bitacoras', 'especialidades', 'usuarios'];
        } else {
            // decodificamos permisos del JSON
            if (!empty($usuario['Permisos'])) {
                $permisos = json_decode($usuario['Permisos'], true);
                if (!is_array($permisos)) {
                    $permisos = [];
                }
            }
        }

        // guardamos en sesion para futuras consultas
        $_SESSION['permisos'] = $permisos;
    }

    $stmt->close();
    $conexion->close();

    return $permisos;
}

// obtiene el rol del usuario actual
function obtenerRolUsuario()
{
    return $_SESSION['rol'] ?? '';
}

// verifica si el usuario tiene permiso para acceder a un modulo
function tienePermiso($modulo)
{
    $rol = obtenerRolUsuario();

    // los administradores siempre tienen acceso
    if ($rol === 'Administrador') {
        return true;
    }

    // el dashboard siempre es accesible
    if ($modulo === 'dashboard') {
        return true;
    }

    $permisos = obtenerPermisosUsuario();
    return in_array($modulo, $permisos);
}

// verifica si el usuario tiene un rol especifico
function esRol($rol)
{
    return obtenerRolUsuario() === $rol;
}

// determina si un elemento debe ocultarse basandose en clases de rol
function debeOcultarsePorRol($clases)
{
    if (!is_array($clases)) {
        $clases = [$clases];
    }

    $rol = obtenerRolUsuario();

    // verificamos clases especiales de rol
    if (in_array('medico-only', $clases) && $rol !== 'Medico') {
        return true;
    }

    if (in_array('admin-only', $clases) && $rol !== 'Administrador') {
        return true;
    }

    if (in_array('secretaria-only', $clases) && $rol !== 'Secretario') {
        return true;
    }

    if (in_array('paciente-only', $clases) && $rol !== 'Paciente') {
        return true;
    }

    return false;
}

// verifica si el usuario puede ver un item del menu
function puedeVerItemMenu($modulo, $clasesRol = [])
{
    // verificamos restricciones de rol primero
    if (debeOcultarsePorRol($clasesRol)) {
        return false;
    }

    // verificamos permisos del modulo
    return tienePermiso($modulo);
}

// renderiza un item del menu si el usuario tiene permiso
function renderizarItemMenu($href, $icono, $texto, $clasesAdicionales = [], $tipoMenu = 'lateral')
{
    // extraemos el modulo del href
    $modulo = str_replace('.php', '', $href);

    // verificamos si puede ver el item
    if (!puedeVerItemMenu($modulo, $clasesAdicionales)) {
        return;
    }

    // determinamos las clases segun el tipo de menu
    $claseItem = $tipoMenu === 'lateral' ? 'item-menu-lateral' : 'item-menu';
    $claseEnlace = $tipoMenu === 'lateral' ? 'enlace-menu-lateral' : 'enlace-menu';

    // agregamos clases adicionales
    $clasesStr = implode(' ', $clasesAdicionales);
    if (!empty($clasesStr)) {
        $claseItem .= ' ' . $clasesStr;
    }

    // renderizamos el HTML
    echo '<li class="' . htmlspecialchars($claseItem) . '">';
    echo '<a href="' . htmlspecialchars($href) . '" class="' . htmlspecialchars($claseEnlace) . '">';
    echo '<i class="' . htmlspecialchars($icono) . '"></i>';
    echo '<span>' . htmlspecialchars($texto) . '</span>';
    echo '</a>';
    echo '</li>';
}
