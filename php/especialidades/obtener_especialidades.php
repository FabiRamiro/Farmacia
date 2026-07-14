<?php
/* Obtener Especialidades - lista las especialidades medicas del sistema */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // si viene un ID, obtenemos solo esa especialidad
    if (isset($_GET['id']) && $_GET['id'] > 0) {
        $id = intval($_GET['id']);

        $sql = "SELECT
                    e.IdEspecialidad,
                    e.NombreEspecialidad,
                    e.Descripcion,
                    e.Estatus,
                    COUNT(DISTINCT m.IdMedico) as TotalMedicos,
                    COUNT(DISTINCT p.IdPaciente) as TotalPacientes
                FROM especialidades e
                LEFT JOIN controlmedicos m ON e.IdEspecialidad = m.EspecialidadId AND m.Estatus = 1
                LEFT JOIN controlagenda a ON m.IdMedico = a.IdMedico
                LEFT JOIN controlpacientes p ON a.IdPaciente = p.IdPaciente
                WHERE e.IdEspecialidad = $id
                GROUP BY e.IdEspecialidad";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error al obtener especialidad: " . mysqli_error($conexion));
        }

        if (mysqli_num_rows($resultado) == 0) {
            throw new Exception("Especialidad no encontrada");
        }

        $especialidad = mysqli_fetch_assoc($resultado);

        echo json_encode([
            "success" => true,
            "especialidad" => [
                'id' => $especialidad['IdEspecialidad'],
                'nombre' => $especialidad['NombreEspecialidad'],
                'descripcion' => $especialidad['Descripcion'],
                'activa' => $especialidad['Estatus'] == 1,
                'totalMedicos' => $especialidad['TotalMedicos'],
                'totalPacientes' => $especialidad['TotalPacientes']
            ]
        ]);
    } else {
        // si no viene ID, obtenemos todas las especialidades
        $whereEstado = "";
        if (isset($_GET['estado']) && $_GET['estado'] !== '') {
            $estado = strtolower($_GET['estado']);
            if ($estado === 'activa') {
                $whereEstado = "WHERE e.Estatus = 1";
            } elseif ($estado === 'inactiva') {
                $whereEstado = "WHERE e.Estatus = 0";
            }
        }

        $sql = "SELECT
                    e.IdEspecialidad,
                    e.NombreEspecialidad,
                    e.Descripcion,
                    e.Estatus,
                    COUNT(DISTINCT m.IdMedico) as TotalMedicos,
                    COUNT(DISTINCT p.IdPaciente) as TotalPacientes
                FROM especialidades e
                LEFT JOIN controlmedicos m ON e.IdEspecialidad = m.EspecialidadId AND m.Estatus = 1
                LEFT JOIN controlagenda a ON m.IdMedico = a.IdMedico
                LEFT JOIN controlpacientes p ON a.IdPaciente = p.IdPaciente
                $whereEstado
                GROUP BY e.IdEspecialidad
                ORDER BY e.NombreEspecialidad ASC";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error al obtener especialidades: " . mysqli_error($conexion));
        }

        $especialidades = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $especialidades[] = [
                'id' => $fila['IdEspecialidad'],
                'nombre' => $fila['NombreEspecialidad'],
                'descripcion' => $fila['Descripcion'],
                'activa' => $fila['Estatus'] == 1,
                'totalMedicos' => $fila['TotalMedicos'],
                'totalPacientes' => $fila['TotalPacientes']
            ];
        }

        echo json_encode([
            "success" => true,
            "especialidades" => $especialidades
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
