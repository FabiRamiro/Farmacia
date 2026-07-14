<?php
/* Obtener Bitacoras - devuelve los registros de bitacora con filtros y paginacion */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Metodo no permitido");
    }

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // recibimos los parametros de filtro del body
    $data = json_decode(file_get_contents('php://input'), true);

    $filtroUsuario = isset($data['usuario']) ? trim($data['usuario']) : '';
    $filtroAccion = isset($data['accion']) ? trim($data['accion']) : '';
    $filtroModulo = isset($data['modulo']) ? trim($data['modulo']) : '';
    $fechaInicio = isset($data['fechaInicio']) ? trim($data['fechaInicio']) : '';
    $fechaFin = isset($data['fechaFin']) ? trim($data['fechaFin']) : '';
    $pagina = isset($data['pagina']) ? intval($data['pagina']) : 1;
    $registrosPorPagina = 10;
    $offset = ($pagina - 1) * $registrosPorPagina;

    // Construir query base
    $sql = "SELECT b.IdBitacora, b.IdUsuario, u.Usuario, b.FechaAcceso, b.AccionRealizada, b.Modulo
            FROM bitacoraacceso b
            INNER JOIN usuariossistema u ON b.IdUsuario = u.IdUsuario
            WHERE 1=1";

    // Agregar filtros dinamicamente
    if (!empty($filtroUsuario)) {
        $filtroUsuario = mysqli_real_escape_string($conexion, $filtroUsuario);
        $sql .= " AND u.Usuario LIKE '%$filtroUsuario%'";
    }

    if (!empty($filtroAccion)) {
        $filtroAccion = mysqli_real_escape_string($conexion, $filtroAccion);
        $sql .= " AND b.AccionRealizada LIKE '%$filtroAccion%'";
    }

    if (!empty($filtroModulo)) {
        $filtroModulo = mysqli_real_escape_string($conexion, $filtroModulo);
        $sql .= " AND b.Modulo = '$filtroModulo'";
    }

    if (!empty($fechaInicio)) {
        $fechaInicio = mysqli_real_escape_string($conexion, $fechaInicio);
        $sql .= " AND DATE(b.FechaAcceso) >= '$fechaInicio'";
    }

    if (!empty($fechaFin)) {
        $fechaFin = mysqli_real_escape_string($conexion, $fechaFin);
        $sql .= " AND DATE(b.FechaAcceso) <= '$fechaFin'";
    }

    // Contar total de registros
    $sqlCount = str_replace("SELECT b.IdBitacora, b.IdUsuario, u.Usuario, b.FechaAcceso, b.AccionRealizada, b.Modulo", "SELECT COUNT(*) as Total", $sql);
    $resultCount = mysqli_query($conexion, $sqlCount);
    $rowCount = mysqli_fetch_assoc($resultCount);
    $totalRegistros = $rowCount['Total'];
    $totalPaginas = ceil($totalRegistros / $registrosPorPagina);

    // Agregar orden y paginacion
    $sql .= " ORDER BY b.FechaAcceso DESC LIMIT $offset, $registrosPorPagina";

    $result = mysqli_query($conexion, $sql);

    if (!$result) {
        throw new Exception("Error al consultar bitacoras: " . mysqli_error($conexion));
    }

    $bitacoras = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $bitacoras[] = array(
            'id' => $row['IdBitacora'],
            'idUsuario' => $row['IdUsuario'],
            'usuario' => $row['Usuario'],
            'fecha' => $row['FechaAcceso'],
            'accion' => $row['AccionRealizada'],
            'modulo' => $row['Modulo']
        );
    }

    echo json_encode([
        "success" => true,
        "data" => $bitacoras,
        "paginacion" => [
            "paginaActual" => $pagina,
            "totalPaginas" => $totalPaginas,
            "totalRegistros" => $totalRegistros,
            "registrosPorPagina" => $registrosPorPagina
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
