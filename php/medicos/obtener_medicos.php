<?php
/* Obtener Medicos - lista los medicos registrados en el sistema */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // si viene un ID, obtenemos solo ese medico
    if (isset($_GET['id']) && $_GET['id'] > 0) {
        $id = intval($_GET['id']);

        // obtenemos el medico con su especialidad
        $sql = "SELECT
                    cm.IdMedico,
                    cm.NombreCompleto,
                    cm.CedulaProfesional,
                    cm.EspecialidadId,
                    e.NombreEspecialidad,
                    cm.Telefono,
                    cm.CorreoElectronico,
                    cm.HorarioAtencion,
                    cm.TarifaConsulta,
                    cm.FechaIngreso,
                    cm.Estatus
                FROM controlmedicos cm
                INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
                WHERE cm.IdMedico = $id";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error al obtener medico: " . mysqli_error($conexion));
        }

        if (mysqli_num_rows($resultado) == 0) {
            throw new Exception("Medico no encontrado");
        }

        $medico = mysqli_fetch_assoc($resultado);

        echo json_encode([
            "success" => true,
            "medico" => [
                'idMedico' => $medico['IdMedico'],
                'nombreCompleto' => $medico['NombreCompleto'],
                'cedulaProfesional' => $medico['CedulaProfesional'],
                'especialidadId' => $medico['EspecialidadId'],
                'especialidad' => $medico['NombreEspecialidad'],
                'telefono' => $medico['Telefono'],
                'correoElectronico' => $medico['CorreoElectronico'],
                'horarioAtencion' => $medico['HorarioAtencion'],
                'tarifaConsulta' => $medico['TarifaConsulta'],
                'fechaIngreso' => $medico['FechaIngreso'],
                'estatus' => $medico['Estatus']
            ]
        ]);
    } else {
        // si no viene ID, obtenemos todos los medicos activos
        $sql = "SELECT
                    cm.IdMedico,
                    cm.NombreCompleto,
                    cm.CedulaProfesional,
                    cm.EspecialidadId,
                    e.NombreEspecialidad,
                    cm.Telefono,
                    cm.CorreoElectronico,
                    cm.HorarioAtencion,
                    cm.TarifaConsulta,
                    cm.Estatus
                FROM controlmedicos cm
                INNER JOIN especialidades e ON cm.EspecialidadId = e.IdEspecialidad
                WHERE cm.Estatus = 1
                ORDER BY cm.NombreCompleto ASC";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error en la consulta: " . mysqli_error($conexion));
        }

        $medicos = array();

        // recorremos cada fila del resultado
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $medicos[] = array(
                'idMedico' => $fila['IdMedico'],
                'nombreCompleto' => $fila['NombreCompleto'],
                'cedulaProfesional' => $fila['CedulaProfesional'],
                'especialidadId' => $fila['EspecialidadId'],
                'especialidad' => $fila['NombreEspecialidad'],
                'telefono' => $fila['Telefono'],
                'correoElectronico' => $fila['CorreoElectronico'],
                'horarioAtencion' => $fila['HorarioAtencion'],
                'tarifaConsulta' => $fila['TarifaConsulta'],
                'estatus' => $fila['Estatus'] == 1 ? 'Activo' : 'Inactivo'
            );
        }

        echo json_encode([
            "success" => true,
            "medicos" => $medicos,
            "total" => count($medicos)
        ]);
    }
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
