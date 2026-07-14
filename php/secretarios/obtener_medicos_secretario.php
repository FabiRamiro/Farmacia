<?php
/* Obtener Medicos de Secretario - lista los medicos asignados a un secretario */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if ($_SERVER["REQUEST_METHOD"] != "GET") {
        throw new Exception("Metodo no permitido");
    }

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    $idSecretario = isset($_GET['idSecretario']) ? intval($_GET['idSecretario']) : 0;

    if ($idSecretario <= 0) {
        throw new Exception("ID de secretario no valido");
    }

    // obtenemos los medicos asignados al secretario
    $sql = "SELECT
                cm.IdMedico,
                cm.NombreCompleto,
                cm.CedulaProfesional,
                e.NombreEspecialidad,
                cm.Telefono,
                cm.CorreoElectronico,
                sm.FechaAsignacion,
                cm.Estatus
            FROM secretariosmedicos sm
            INNER JOIN controlmedicos cm ON sm.IdMedico = cm.IdMedico
            INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
            WHERE sm.IdSecretario = $idSecretario
            AND sm.Estatus = 1
            ORDER BY cm.NombreCompleto ASC";

    $resultado = mysqli_query($conexion, $sql);

    if (!$resultado) {
        throw new Exception("Error en la consulta: " . mysqli_error($conexion));
    }

    $medicos = array();

    // recorremos los resultados
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $medicos[] = array(
            'idMedico' => $fila['IdMedico'],
            'nombreCompleto' => $fila['NombreCompleto'],
            'cedulaProfesional' => $fila['CedulaProfesional'],
            'especialidad' => $fila['NombreEspecialidad'],
            'telefono' => $fila['Telefono'],
            'correoElectronico' => $fila['CorreoElectronico'],
            'fechaAsignacion' => $fila['FechaAsignacion'],
            'estatus' => $fila['Estatus'] == 1 ? 'Activo' : 'Inactivo'
        );
    }

    echo json_encode([
        "success" => true,
        "medicos" => $medicos,
        "total" => count($medicos)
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
