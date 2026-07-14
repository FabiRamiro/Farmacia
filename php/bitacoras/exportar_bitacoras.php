<?php
/* Exportar Bitacoras - genera un archivo CSV con los registros de bitacora */

error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // recibimos los filtros por GET
    $usuario = isset($_GET['usuario']) ? mysqli_real_escape_string($conexion, trim($_GET['usuario'])) : '';
    $accion = isset($_GET['accion']) ? mysqli_real_escape_string($conexion, trim($_GET['accion'])) : '';
    $modulo = isset($_GET['modulo']) ? mysqli_real_escape_string($conexion, trim($_GET['modulo'])) : '';
    $fechaInicio = isset($_GET['fechaInicio']) ? mysqli_real_escape_string($conexion, trim($_GET['fechaInicio'])) : '';
    $fechaFin = isset($_GET['fechaFin']) ? mysqli_real_escape_string($conexion, trim($_GET['fechaFin'])) : '';

    // construimos la consulta SQL con los filtros
    $sql = "SELECT 
                b.IdBitacora,
                u.Usuario,
                b.FechaAcceso,
                b.AccionRealizada,
                b.Modulo
            FROM bitacoraacceso b
            INNER JOIN usuariossistema u ON b.IdUsuario = u.IdUsuario
            WHERE 1=1";

    if (!empty($usuario)) {
        $sql .= " AND u.Usuario LIKE '%$usuario%'";
    }

    if (!empty($accion)) {
        $sql .= " AND b.AccionRealizada LIKE '%$accion%'";
    }

    if (!empty($modulo)) {
        $sql .= " AND b.Modulo LIKE '%$modulo%'";
    }

    if (!empty($fechaInicio)) {
        $sql .= " AND DATE(b.FechaAcceso) >= '$fechaInicio'";
    }

    if (!empty($fechaFin)) {
        $sql .= " AND DATE(b.FechaAcceso) <= '$fechaFin'";
    }

    $sql .= " ORDER BY b.FechaAcceso DESC";

    $resultado = mysqli_query($conexion, $sql);

    if (!$resultado) {
        throw new Exception("Error al consultar bitacoras: " . mysqli_error($conexion));
    }

    // Nombre del archivo
    $filename = "Bitacoras_" . date('Y-m-d_His') . ".csv";

    // Headers para descarga
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Crear output
    $output = fopen('php://output', 'w');

    // BOM para UTF-8 (para que Excel lo lea correctamente)
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // Headers del CSV
    fputcsv($output, ['ID', 'Usuario', 'Fecha y Hora', 'Accion Realizada', 'Modulo']);

    // Datos
    while ($row = mysqli_fetch_assoc($resultado)) {
        fputcsv($output, [
            $row['IdBitacora'],
            $row['Usuario'],
            $row['FechaAcceso'],
            $row['AccionRealizada'],
            $row['Modulo']
        ]);
    }

    fclose($output);
} catch (Exception $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
